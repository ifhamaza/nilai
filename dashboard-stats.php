<?php
// api/dashboard-stats.php

require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Start session
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get dashboard statistics
    $query = "SELECT * FROM dashboard_stats";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get detailed class information with homeroom teachers
    $classQuery = "SELECT 
                    c.class_name,
                    c.grade_level,
                    c.academic_year,
                    t.name as homeroom_teacher,
                    t.email as teacher_email,
                    (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.is_active = 1) as student_count
                   FROM classes c
                   JOIN teachers t ON c.homeroom_teacher_id = t.id
                   WHERE c.academic_year = '2024/2025'
                   ORDER BY c.class_name";
    
    $classStmt = $conn->prepare($classQuery);
    $classStmt->execute();
    $classes = $classStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent students
    $studentQuery = "SELECT 
                        s.nis,
                        s.name as student_name,
                        s.email,
                        s.gender,
                        c.class_name,
                        s.created_at
                     FROM students s
                     JOIN classes c ON s.class_id = c.id
                     WHERE s.is_active = 1
                     ORDER BY s.created_at DESC
                     LIMIT 5";
    
    $studentStmt = $conn->prepare($studentQuery);
    $studentStmt->execute();
    $recentStudents = $studentStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Prepare response
    $response = [
        'success' => true,
        'data' => [
            'total_students' => (int)$stats['total_students'],
            'total_subjects' => (int)$stats['total_subjects'],
            'total_teachers' => (int)$stats['total_teachers'],
            'total_classes' => (int)$stats['total_classes'],
            'homeroom_teachers' => $stats['homeroom_teachers'],
            'classes' => $classes,
            'recent_students' => $recentStudents
        ]
    ];
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
