<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include database configuration
require_once '../config/database.php';

try {
    // Check if request method is POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
    // Get POST data
    $nis = isset($_POST['nis']) ? $_POST['nis'] : null;
    $name = isset($_POST['name']) ? $_POST['name'] : null;
    $email = isset($_POST['email']) ? $_POST['email'] : null;
    $phone = isset($_POST['phone']) ? $_POST['phone'] : null;
    $address = isset($_POST['address']) ? $_POST['address'] : null;
    $gender = isset($_POST['gender']) ? $_POST['gender'] : null;
    $birth_date = isset($_POST['birth_date']) ? $_POST['birth_date'] : null;
    $class_id = isset($_POST['class_id']) ? $_POST['class_id'] : null;
    
    // Validate required fields
    if (!$nis || !$name || !$gender || !$class_id) {
        throw new Exception('NIS, Nama, Gender, dan Kelas wajib diisi');
    }
    
    // Create database connection
    $database = new Database();
    $conn = $database->getConnection();
    
    // Check if NIS already exists
    $checkQuery = "SELECT COUNT(*) FROM students WHERE nis = :nis";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bindParam(':nis', $nis);
    $checkStmt->execute();
    $count = $checkStmt->fetchColumn();
    
    if ($count > 0) {
        // Update existing student
        $query = "UPDATE students SET 
                    name = :name,
                    email = :email,
                    phone = :phone,
                    address = :address,
                    gender = :gender,
                    birth_date = :birth_date,
                    class_id = :class_id,
                    updated_at = CURRENT_TIMESTAMP
                  WHERE nis = :nis";
    } else {
        // Insert new student
        $query = "INSERT INTO students (nis, name, email, phone, address, gender, birth_date, class_id) 
                  VALUES (:nis, :name, :email, :phone, :address, :gender, :birth_date, :class_id)";
    }
    
    // Prepare and execute statement
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':nis', $nis);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':phone', $phone);
    $stmt->bindParam(':address', $address);
    $stmt->bindParam(':gender', $gender);
    $stmt->bindParam(':birth_date', $birth_date);
    $stmt->bindParam(':class_id', $class_id);
    $stmt->execute();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => $count > 0 ? 'Data siswa berhasil diperbarui' : 'Siswa baru berhasil ditambahkan'
    ]);
    
} catch(PDOException $e) {
    // Handle database errors
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch(Exception $e) {
    // Handle other errors
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
