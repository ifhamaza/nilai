<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Include database configuration
require_once '../config/database.php';

try {
    // Get NIS from query parameter
    $nis = isset($_GET['nis']) ? $_GET['nis'] : null;
    
    if (!$nis) {
        throw new Exception('NIS parameter is required');
    }
    
    // Create database connection
    $database = new Database();
    $conn = $database->getConnection();
    
    // Query to get student details
    $query = "SELECT 
                s.id,
                s.nis,
                s.name,
                s.email,
                s.phone,
                s.address,
                s.gender,
                s.birth_date,
                s.is_active,
                s.class_id,
                c.class_name
              FROM students s
              LEFT JOIN classes c ON s.class_id = c.id
              WHERE s.nis = :nis";
    
    // Prepare and execute statement
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':nis', $nis);
    $stmt->execute();
    
    // Fetch result
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        echo json_encode([
            'success' => true,
            'data' => $student
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Student not found'
        ]);
    }
    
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
