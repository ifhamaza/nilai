<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT 
                ss.*,
                s.nis,
                s.name as student_name,
                s.class_id,
                c.class_name,
                sub.id as subject_id,
                sub.subject_name,
                sub.subject_code
              FROM score_summary ss
              JOIN students s ON ss.student_id = s.id
              JOIN classes c ON s.class_id = c.id
              JOIN subjects sub ON ss.subject_code = sub.subject_code";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $scores = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $scores
    ]);
    
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
