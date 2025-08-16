<?php
// api/save-subject.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get POST data
    $subject_code = trim($_POST['subject_code'] ?? '');
    $subject_name = trim($_POST['subject_name'] ?? '');
    $subject_type = trim($_POST['subject_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $is_active = isset($_POST['is_active']) ? intval($_POST['is_active']) : 1;
    
    // Validation
    if (empty($subject_code) || empty($subject_name) || empty($subject_type)) {
        echo json_encode(['success' => false, 'message' => 'Kode, nama, dan jenis mata pelajaran wajib diisi']);
        exit;
    }
    
    if (strlen($subject_code) > 10) {
        echo json_encode(['success' => false, 'message' => 'Kode mata pelajaran maksimal 10 karakter']);
        exit;
    }
    
    // Check if subject code already exists
    $checkQuery = "SELECT COUNT(*) FROM subjects WHERE subject_code = :subject_code";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':subject_code', $subject_code);
    $checkStmt->execute();
    
    if ($checkStmt->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Kode mata pelajaran sudah digunakan']);
        exit;
    }
    
    // Insert new subject
    $query = "INSERT INTO subjects (subject_code, subject_name, subject_type, description, is_active) 
              VALUES (:subject_code, :subject_name, :subject_type, :description, :is_active)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':subject_code', $subject_code);
    $stmt->bindParam(':subject_name', $subject_name);
    $stmt->bindParam(':subject_type', $subject_type);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':is_active', $is_active, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Mata pelajaran berhasil ditambahkan']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menambahkan mata pelajaran']);
    }
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
