<?php
// Enable error reporting for development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Set JSON header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// JWT Secret Key (must match the one in admin-login.php)
define('JWT_SECRET', 'your-secret-key-change-this-in-production');

class TokenValidator {
    private $pdo;
    
    public function __construct() {
        $this->connectDatabase();
    }
    
    private function connectDatabase() {
        try {
            $dsn = 'mysql:host=' . 'localhost' . ';dbname=' . 'sekolah_db' . ';charset=utf8mb4';
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $this->pdo = new PDO($dsn, 'root', '', $options);
        } catch (PDOException $e) {
            $this->sendResponse(false, 'Database connection failed');
        }
    }
    
    public function validateToken() {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        
        if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            $this->sendResponse(false, 'No token provided');
        }
        
        $token = $matches[1];
        
        try {
            // Decode JWT token
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                throw new Exception('Invalid token format');
            }
            
            $header = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[0])), true);
            $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
            $signature = $parts[2];
            
            // Verify signature
            $expectedSignature = str_replace(['+', '/', '='], ['-', '_', ''], 
                base64_encode(hash_hmac('sha256', $parts[0] . "." . $parts[1], JWT_SECRET, true)));
            
            if (!hash_equals($expectedSignature, $signature)) {
                throw new Exception('Invalid token signature');
            }
            
            // Check expiration
            if (isset($payload['exp']) && $payload['exp'] < time()) {
                throw new Exception('Token expired');
            }
            
            // Check if admin still exists and is active
            $stmt = $this->pdo->prepare("
                SELECT id, username, name, email, role, is_active 
                FROM admins 
                WHERE id = :id AND is_active = 1
            ");
            $stmt->execute(['id' => $payload['id']]);
            $admin = $stmt->fetch();
            
            if (!$admin) {
                throw new Exception('Admin not found or inactive');
            }
            
            // Check if session exists in database
            $stmt = $this->pdo->prepare("
                SELECT id FROM admin_sessions 
                WHERE admin_id = :admin_id AND token = :token AND expires_at > NOW()
            ");
            $stmt->execute([
                'admin_id' => $admin['id'],
                'token' => $token
            ]);
            
            if (!$stmt->fetch()) {
                throw new Exception('Session expired or invalid');
            }
            
            // Update last activity
            $stmt = $this->pdo->prepare("
                UPDATE admin_sessions 
                SET expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR) 
                WHERE admin_id = :admin_id AND token = :token
            ");
            $stmt->execute([
                'admin_id' => $admin['id'],
                'token' => $token
            ]);
            
            $this->sendResponse(true, 'Token valid', [
                'admin' => [
                    'id' => $admin['id'],
                    'username' => $admin['username'],
                    'name' => $admin['name'],
                    'email' => $admin['email'],
                    'role' => $admin['role']
                ]
            ]);
            
        } catch (Exception $e) {
            $this->sendResponse(false, $e->getMessage());
        }
    }
    
    private function sendResponse($valid, $message, $data = []) {
        echo json_encode([
            'valid' => $valid,
            'message' => $message,
            'data' => $data
        ]);
        exit();
    }
}

// Handle the request
$validator = new TokenValidator();
$validator->validateToken();
?>
