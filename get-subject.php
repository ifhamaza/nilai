<?php
// api/get-subject.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID parameter is required']);
        exit;
    }
    
    $subject_id = intval($_GET['id']);
    
    $query = "SELECT id, subject_code, subject_name, subject_type, description, is_active, created_at, updated_at 
              FROM subjects 
              WHERE id = :id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $subject_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $subject = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$subject) {
        http_response_code(404);
        echo json_encode(['error' => 'Subject not found']);
        exit;
    }
    
    echo json_encode($subject);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
