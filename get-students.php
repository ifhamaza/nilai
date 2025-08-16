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
    // Create database connection
    $database = new Database();
    $conn = $database->getConnection();
    
    // Query to get students with class information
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
                c.class_name,
                c.grade_level
              FROM students s
              LEFT JOIN classes c ON s.class_id = c.id
              WHERE 1=1";
    
    // Add filters if provided
    $params = [];
    
    if (isset($_GET['class_id']) && !empty($_GET['class_id'])) {
        $query .= " AND s.class_id = :class_id";
        $params['class_id'] = $_GET['class_id'];
    }
    
    if (isset($_GET['gender']) && !empty($_GET['gender'])) {
        $query .= " AND s.gender = :gender";
        $params['gender'] = $_GET['gender'];
    }
    
    if (isset($_GET['is_active']) && $_GET['is_active'] !== '') {
        $query .= " AND s.is_active = :is_active";
        $params['is_active'] = $_GET['is_active'];
    }
    
    $query .= " ORDER BY s.name ASC";
    
    // Prepare and execute statement
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    
    // Fetch all results
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Return JSON response
    echo json_encode([
        'success' => true,
        'data' => $students,
        'total' => count($students)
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
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
