-- Extended Database Schema for School Management System
-- This extends the existing admin schema with student, teacher, and class tables

USE sekolah_db;

-- Table: teachers
CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nip VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(15),
    address TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_nip (nip),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: classes
CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(10) NOT NULL,
    grade_level ENUM('1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12') NOT NULL,
    academic_year VARCHAR(9) NOT NULL,
    homeroom_teacher_id INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (homeroom_teacher_id) REFERENCES teachers(id) ON SET NULL,
    UNIQUE KEY unique_class (class_name, academic_year),
    INDEX idx_grade_level (grade_level),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: students
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nis VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(15),
    address TEXT,
    gender ENUM('L', 'P') NOT NULL,
    birth_date DATE,
    class_id INT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE RESTRICT,
    INDEX idx_nis (nis),
    INDEX idx_name (name),
    INDEX idx_class_id (class_id),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: subjects
CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(10) UNIQUE NOT NULL,
    subject_name VARCHAR(100) NOT NULL,
    subject_type ENUM('umum', 'kejuruan') DEFAULT 'umum',
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_subject_code (subject_code),
    INDEX idx_subject_type (subject_type),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: subject_teachers
CREATE TABLE IF NOT EXISTS subject_teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    subject_id INT NOT NULL,
    class_id INT NOT NULL,
    academic_year VARCHAR(9) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_assignment (teacher_id, subject_id, class_id, academic_year),
    INDEX idx_teacher_id (teacher_id),
    INDEX idx_subject_id (subject_id),
    INDEX idx_class_id (class_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample teachers
INSERT INTO teachers (nip, name, email, phone, address) VALUES
('T001', 'Budi Santoso', 'budi.santoso@sekolah.id', '081234567890', 'Jl. Merdeka No. 1'),
('T002', 'Siti Nurhaliza', 'siti.nurhaliza@sekolah.id', '081234567891', 'Jl. Sudirman No. 2'),
('T003', 'Ahmad Wijaya', 'ahmad.wijaya@sekolah.id', '081234567892', 'Jl. Gatot Subroto No. 3')
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- Insert sample classes
INSERT INTO classes (class_name, grade_level, academic_year, homeroom_teacher_id) VALUES
('X-A', '10', '2024/2025', 1),
('X-B', '10', '2024/2025', 2),
('XI-A', '11', '2024/2025', 3)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- Insert sample students
INSERT INTO students (nis, name, email, phone, address, gender, birth_date, class_id) VALUES
('S001', 'Andi Pratama', 'andi@email.com', '082345678901', 'Jl. Anggrek No. 1', 'L', '2008-01-15', 1),
('S002', 'Bella Permata', 'bella@email.com', '082345678902', 'Jl. Mawar No. 2', 'P', '2008-02-20', 1),
('S003', 'Citra Lestari', 'citra@email.com', '082345678903', 'Jl. Melati No. 3', 'P', '2008-03-10', 2),
('S004', 'Dedi Kurniawan', 'dedi@email.com', '082345678904', 'Jl. Kamboja No. 4', 'L', '2008-04-05', 2),
('S005', 'Eka Putri', 'eka@email.com', '082345678905', 'Jl. Teratai No. 5', 'P', '2008-05-12', 3)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- Insert sample subjects
INSERT INTO subjects (subject_code, subject_name, subject_type, description) VALUES
('MTK', 'Matematika', 'umum', 'Pelajaran matematika untuk semua tingkat'),
('IPA', 'Ilmu Pengetahuan Alam', 'umum', 'Pelajaran sains dan alam'),
('IPS', 'Ilmu Pengetahuan Sosial', 'umum', 'Pelajaran sosial dan humaniora'),
('BHS', 'Bahasa Indonesia', 'umum', 'Pelajaran bahasa dan sastra Indonesia'),
('ING', 'Bahasa Inggris', 'umum', 'Pelajaran bahasa Inggris'),
('AGM', 'Pendidikan Agama', 'umum', 'Pelajaran agama dan moral'),
('TIK', 'Teknologi Informasi dan Komunikasi', 'kejuruan', 'Pelajaran komputer dan teknologi'),
('AKT', 'Akuntansi', 'kejuruan', 'Pelajaran akuntansi dan keuangan'),
('ELK', 'Elektronika', 'kejuruan', 'Pelajaran elektronika dan listrik'),
('MES', 'Teknik Mesin', 'kejuruan', 'Pelajaran teknik mesin dan otomotif')
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- Insert sample subject assignments
INSERT INTO subject_teachers (teacher_id, subject_id, class_id, academic_year) VALUES
(1, 1, 1, '2024/2025'),
(1, 2, 1, '2024/2025'),
(2, 3, 1, '2024/2025'),
(2, 4, 2, '2024/2025'),
(3, 5, 2, '2024/2025'),
(3, 6, 3, '2024/2025')
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- Create a view for dashboard statistics
CREATE OR REPLACE VIEW dashboard_stats AS
SELECT 
    (SELECT COUNT(*) FROM students WHERE is_active = 1) as total_students,
    (SELECT COUNT(*) FROM subjects WHERE is_active = 1) as total_subjects,
    (SELECT COUNT(*) FROM teachers WHERE is_active = 1) as total_teachers,
    (SELECT COUNT(*) FROM classes WHERE academic_year = '2024/2025') as total_classes,
    (SELECT GROUP_CONCAT(CONCAT(t.name, ' - ', c.class_name) SEPARATOR ', ')
     FROM classes c
     JOIN teachers t ON c.homeroom_teacher_id = t.id
     WHERE c.academic_year = '2024/2025') as homeroom_teachers;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_students_class_id ON students(class_id);
CREATE INDEX IF NOT EXISTS idx_students_is_active ON students(is_active);
CREATE INDEX IF NOT EXISTS idx_subjects_is_active ON subjects(is_active);
CREATE INDEX IF NOT EXISTS idx_teachers_is_active ON teachers(is_active);
CREATE INDEX IF NOT EXISTS idx_classes_academic_year ON classes(academic_year);
