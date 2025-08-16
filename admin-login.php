<?php
// Enable error reporting for development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Set JSON header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Start session
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'sekolah_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// JWT Secret Key (change this to a secure random string)
define('JWT_SECRET', 'your-secret-key-change-this-in-production');

// Rate limiting configuration
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 900); // 15 minutes

class AdminLoginHandler {
    private $pdo;
    
    public function __construct() {
        $this->connectDatabase();
    }
    
    private function connectDatabase() {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            $this->sendResponse(false, 'Database connection failed');
        }
    }
    
    public function handleLogin() {
        // Get input data
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['username']) || !isset($input['password'])) {
            $this->sendResponse(false, 'Invalid request data');
        }
        
        $username = trim($input['username']);
        $password = $input['password'];
        $rememberMe = isset($input['rememberMe']) ? (bool)$input['rememberMe'] : false;
        
        // Validate input
        if (empty($username) || empty($password)) {
            $this->sendResponse(false, 'Username dan password wajib diisi');
        }
        
        // Check rate limiting
        if ($this->isRateLimited($username)) {
            $this->sendResponse(false, 'Terlalu banyak percobaan login. Coba lagi dalam 15 menit.');
        }
        
        // Verify credentials
        $admin = $this->verifyCredentials($username, $password);
        
        if ($admin) {
            // Reset failed attempts
            $this->resetFailedAttempts($username);
            
            // Generate JWT token
            $token = $this->generateJWT($admin);
            
            // Log successful login
            $this->logLoginAttempt($username, true);
            
            // Set session
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_name'] = $admin['name'];
            
            $this->sendResponse(true, 'Login berhasil', [
                'token' => $token,
                'admin' => [
                    'id' => $admin['id'],
                    'username' => $admin['username'],
                    'name' => $admin['name'],
                    'email' => $admin['email']
                ]
            ]);
        } else {
            // Increment failed attempts
            $this->incrementFailedAttempts($username);
            
            // Log failed login
            $this->logLoginAttempt($username, false);
            
            $this->sendResponse(false, 'Username atau password salah');
        }
    }
    
    private function verifyCredentials($username, $password) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, username, password, name, email, role, is_active 
                FROM admins 
                WHERE username = :username AND is_active = 1
                LIMIT 1
            ");
            $stmt->execute(['username' => $username]);
            $admin = $stmt->fetch();
            
            if ($admin && password_verify($password, $admin['password'])) {
                // Update last login
                $updateStmt = $this->pdo->prepare("
                    UPDATE admins 
                    SET last_login = NOW(), login_count = login_count + 1 
                    WHERE id = :id
                ");
                $updateStmt->execute(['id' => $admin['id']]);
                
                return $admin;
            }
            
            return false;
        } catch (PDOException $e) {
            error_log('Login verification error: ' . $e->getMessage());
            return false;
        }
    }
    
    private function generateJWT($admin) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode([
            'id' => $admin['id'],
            'username' => $admin['username'],
            'exp' => time() + (3600 * 24) // 24 hours
        ]);
        
        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        $signature = hash_hmac('sha256', $base64Header . "." . $base64Payload, JWT_SECRET, true);
        $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64Header . "." . $base64Payload . "." . $base64Signature;
    }
    
    private function isRateLimited($username) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT failed_attempts, last_failed_attempt 
                FROM login_attempts 
                WHERE username = :username AND last_failed_attempt > DATE_SUB(NOW(), INTERVAL :lockout_duration SECOND)
                ORDER BY last_failed_attempt DESC 
                LIMIT 1
            ");
            $stmt->execute([
                'username' => $username,
                'lockout_duration' => LOCKOUT_DURATION
            ]);
            $attempt = $stmt->fetch();
            
            if ($attempt && $attempt['failed_attempts'] >= MAX_LOGIN_ATTEMPTS) {
                return true;
            }
            
            return false;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    private function incrementFailedAttempts($username) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO login_attempts (username, failed_attempts, last_failed_attempt) 
                VALUES (:username, 1, NOW()) 
                ON DUPLICATE KEY UPDATE 
                failed_attempts = failed_attempts + 1, 
                last_failed_attempt = NOW()
            ");
            $stmt->execute(['username' => $username]);
        } catch (PDOException $e) {
            error_log('Failed to increment login attempts: ' . $e->getMessage());
        }
    }
    
    private function resetFailedAttempts($username) {
        try {
            $stmt = $this->pdo->prepare("
                DELETE FROM login_attempts 
                WHERE username = :username
            ");
            $stmt->execute(['username' => $username]);
        } catch (PDOException $e) {
            error_log('Failed to reset login attempts: ' . $e->getMessage());
        }
    }
    
    private function logLoginAttempt($username, $success) {
        try {
            $ip_address = $this->getClientIP();
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            $stmt = $this->pdo->prepare("
                INSERT INTO login_logs (username, ip_address, user_agent, success, created_at) 
                VALUES (:username, :ip_address, :user_agent, :success, NOW())
            ");
            $stmt->execute([
                'username' => $username,
                'ip_address' => $ip_address,
                'user_agent' => $user_agent,
                'success' => $success ? 1 : 0
            ]);
        } catch (PDOException $e) {
            error_log('Failed to log login attempt: ' . $e->getMessage());
        }
    }
    
    private function getClientIP() {
        $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, 
                        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    private function sendResponse($success, $message, $data = []) {
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data' => $data
        ]);
        exit();
    }
}

// Handle the request
$loginHandler = new AdminLoginHandler();
$loginHandler->handleLogin();
?>
