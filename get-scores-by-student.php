<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $student_id = isset($_GET['student_id']) ? $_GET['student_id'] : null;
    $class_id = isset($_GET['class_id']) ? $_GET['class_id'] : null;
    $subject_id = isset($_GET['subject_id']) ? $_GET['subject_id'] : null;
    
    $query = "SELECT 
                ss.*,
                s.nis,
                s.name as student_name,
                c.class_name,
                sub.subject_name,
                sub.subject_code
              FROM score_summary ss
              JOIN students s ON ss.student_id = s.id
              JOIN classes c ON s.class_id = c.id
              JOIN subjects sub ON ss.subject_code = sub.subject_code
              WHERE 1=1";
    
    $params = [];
    
    if ($student_id) {
        $query .= " AND ss.student_id = :student_id";
        $params[':student_id'] = $student_id;
    }
    
    if ($class_id) {
        $query .= " AND s.class_id = :class_id";
        $params[':class_id'] = $class_id;
    }
    
    if ($subject_id) {
        $query .= " AND sub.id = :subject_id";
        $params[':subject_id'] = $subject_id;
    }
    
    $query .= " ORDER BY s.name, sub.subject_name";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    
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
