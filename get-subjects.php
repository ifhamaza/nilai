<?php
// api/get-subjects.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get query parameters
    $type = isset($_GET['type']) ? $_GET['type'] : '';
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    
    $query = "SELECT id, subject_code, subject_name, subject_type, description, is_active 
              FROM subjects 
              WHERE 1=1";
    
    $params = [];
    
    if (!empty($type)) {
        $query .= " AND subject_type = :type";
        $params[':type'] = $type;
    }
    
    if (!empty($status)) {
        $query .= " AND is_active = :status";
        $params[':status'] = intval($status);
    }
    
    $query .= " ORDER BY subject_type ASC, subject_name ASC";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($subjects);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
