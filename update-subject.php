<?php
// api/update-subject.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get POST data
    $id = intval($_POST['id'] ?? 0);
    $subject_code = trim($_POST['subject_code'] ?? '');
    $subject_name = trim($_POST['subject_name'] ?? '');
    $subject_type = trim($_POST['subject_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $is_active = isset($_POST['is_active']) ? intval($_POST['is_active']) : 1;
    
    // Validation
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
        exit;
    }
    
    if (empty($subject_code) || empty($subject_name) || empty($subject_type)) {
        echo json_encode(['success' => false, 'message' => 'Kode, nama, dan jenis mata pelajaran wajib diisi']);
        exit;
    }
    
    if (strlen($subject_code) > 10) {
        echo json_encode(['success' => false, 'message' => 'Kode mata pelajaran maksimal 10 karakter']);
        exit;
    }
    
    // Check if subject code already exists (excluding current subject)
    $checkQuery = "SELECT COUNT(*) FROM subjects WHERE subject_code = :subject_code AND id != :id";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':subject_code', $subject_code);
    $checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
    $checkStmt->execute();
    
    if ($checkStmt->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Kode mata pelajaran sudah digunakan']);
        exit;
    }
    
    // Update subject
    $query = "UPDATE subjects 
              SET subject_code = :subject_code, 
                  subject_name = :subject_name, 
                  subject_type = :subject_type, 
                  description = :description, 
                  is_active = :is_active,
                  updated_at = CURRENT_TIMESTAMP
              WHERE id = :id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':subject_code', $subject_code);
    $stmt->bindParam(':subject_name', $subject_name);
    $stmt->bindParam(':subject_type', $subject_type);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':is_active', $is_active, PDO::PARAM_INT);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Mata pelajaran berhasil diperbarui']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Tidak ada perubahan data']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal memperbarui mata pelajaran']);
    }
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
