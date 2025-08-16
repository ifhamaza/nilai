-- Table: scores
CREATE TABLE IF NOT EXISTS scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    class_id INT NOT NULL,
    academic_year VARCHAR(9) NOT NULL,
    semester ENUM('1', '2') NOT NULL,
    score_type ENUM('UH1', 'UH2', 'UH3', 'UTS', 'UAS') NOT NULL,
    score DECIMAL(5,2) NOT NULL CHECK (score >= 0 AND score <= 100),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_score (student_id, subject_id, class_id, academic_year, semester, score_type),
    INDEX idx_student_id (student_id),
    INDEX idx_subject_id (subject_id),
    INDEX idx_class_id (class_id),
    INDEX idx_academic_year (academic_year),
    INDEX idx_semester (semester)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample scores
INSERT INTO scores (student_id, subject_id, class_id, academic_year, semester, score_type, score) VALUES
-- Andi Pratama - Matematika
(1, 1, 1, '2024/2025', '1', 'UH1', 85.00),
(1, 1, 1, '2024/2025', '1', 'UH2', 90.00),
(1, 1, 1, '2024/2025', '1', 'UTS', 88.00),
(1, 1, 1, '2024/2025', '1', 'UAS', 92.00),

-- Andi Pratama - IPA
(1, 2, 1, '2024/2025', '1', 'UH1', 78.00),
(1, 2, 1, '2024/2025', '1', 'UH2', 82.00),
(1, 2, 1, '2024/2025', '1', 'UTS', 80.00),
(1, 2, 1, '2024/2025', '1', 'UAS', 85.00),

-- Bella Permata - Matematika
(2, 1, 1, '2024/2025', '1', 'UH1', 90.00),
(2, 1, 1, '2024/2025', '1', 'UH2', 88.00),
(2, 1, 1, '2024/2025', '1', 'UTS', 92.00),
(2, 1, 1, '2024/2025', '1', 'UAS', 95.00),

-- Citra Lestari - IPS
(3, 3, 2, '2024/2025', '1', 'UH1', 85.00),
(3, 3, 2, '2024/2025', '1', 'UH2', 87.00),
(3, 3, 2, '2024/2025', '1', 'UTS', 90.00),
(3, 3, 2, '2024/2025', '1', 'UAS', 88.00),

-- Dedi Kurniawan - Bahasa Indonesia
(4, 4, 2, '2024/2025', '1', 'UH1', 75.00),
(4, 4, 2, '2024/2025', '1', 'UH2', 78.00),
(4, 4, 2, '2024/2025', '1', 'UTS', 80.00),
(4, 4, 2, '2024/2025', '1', 'UAS', 82.00),

-- Eka Putri - Bahasa Inggris
(5, 5, 3, '2024/2025', '1', 'UH1', 88.00),
(5, 5, 3, '2024/2025', '1', 'UH2', 90.00),
(5, 5, 3, '2024/2025', '1', 'UTS', 92.00),
(5, 5, 3, '2024/2025', '1', 'UAS', 95.00)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- Create view for score summaries
CREATE OR REPLACE VIEW score_summary AS
SELECT 
    s.id as student_id,
    s.nis,
    s.name as student_name,
    c.class_name,
    sub.subject_name,
    sub.subject_code,
    sc.academic_year,
    sc.semester,
    AVG(CASE WHEN sc.score_type IN ('UH1', 'UH2', 'UH3') THEN sc.score END) as avg_daily,
    MAX(CASE WHEN sc.score_type = 'UTS' THEN sc.score END) as uts_score,
    MAX(CASE WHEN sc.score_type = 'UAS' THEN sc.score END) as uas_score,
    ROUND(
        (AVG(CASE WHEN sc.score_type IN ('UH1', 'UH2', 'UH3') THEN sc.score END) * 0.3) +
        (MAX(CASE WHEN sc.score_type = 'UTS' THEN sc.score END) * 0.3) +
        (MAX(CASE WHEN sc.score_type = 'UAS' THEN sc.score END) * 0.4)
    , 2) as final_score,
    CASE 
        WHEN ROUND(
            (AVG(CASE WHEN sc.score_type IN ('UH1', 'UH2', 'UH3') THEN sc.score END) * 0.3) +
            (MAX(CASE WHEN sc.score_type = 'UTS' THEN sc.score END) * 0.3) +
            (MAX(CASE WHEN sc.score_type = 'UAS' THEN sc.score END) * 0.4)
        , 2) >= 85 THEN 'A'
        WHEN ROUND(
            (AVG(CASE WHEN sc.score_type IN ('UH1', 'UH2', 'UH3') THEN sc.score END) * 0.3) +
            (MAX(CASE WHEN sc.score_type = 'UTS' THEN sc.score END) * 0.3) +
            (MAX(CASE WHEN sc.score_type = 'UAS' THEN sc.score END) * 0.4)
        , 2) >= 75 THEN 'B'
        WHEN ROUND(
            (AVG(CASE WHEN sc.score_type IN ('UH1', 'UH2', 'UH3') THEN sc.score END) * 0.3) +
            (MAX(CASE WHEN sc.score_type = 'UTS' THEN sc.score END) * 0.3) +
            (MAX(CASE WHEN sc.score_type = 'UAS' THEN sc.score END) * 0.4)
        , 2) >= 65 THEN 'C'
        WHEN ROUND(
            (AVG(CASE WHEN sc.score_type IN ('UH1', 'UH2', 'UH3') THEN sc.score END) * 0.3) +
            (MAX(CASE WHEN sc.score_type = 'UTS' THEN sc.score END) * 0.3) +
            (MAX(CASE WHEN sc.score_type = 'UAS' THEN sc.score END) * 0.4)
        , 2) >= 55 THEN 'D'
        ELSE 'E'
    END as grade
FROM students s
JOIN classes c ON s.class_id = c.id
JOIN scores sc ON s.id = sc.student_id
JOIN subjects sub ON sc.subject_id = sub.id
GROUP BY s.id, s.nis, s.name, c.class_name, sub.subject_name, sub.subject_code, sc.academic_year, sc.semester;
