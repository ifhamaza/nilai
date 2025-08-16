-- Database: sekolah_db
-- Create database if not exists
CREATE DATABASE IF NOT EXISTS sekolah_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sekolah_db;

-- Table: admins
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('super_admin', 'admin', 'moderator') DEFAULT 'admin',
    is_active BOOLEAN DEFAULT TRUE,
    login_count INT DEFAULT 0,
    last_login DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: login_attempts (for rate limiting)
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    failed_attempts INT DEFAULT 0,
    last_failed_attempt DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_username (username),
    INDEX idx_username_time (username, last_failed_attempt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: login_logs (for security auditing)
CREATE TABLE IF NOT EXISTS login_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    success BOOLEAN NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_ip_address (ip_address),
    INDEX idx_success (success),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: admin_sessions (for session management)
CREATE TABLE IF NOT EXISTS admin_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    token VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_admin_id (admin_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin (username: admin, password: admin123)
-- WARNING: Change this password in production!
INSERT INTO admins (username, password, name, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@sekolah.id', 'super_admin')
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- Create a trigger to clean up expired sessions
DELIMITER $$
CREATE TRIGGER IF NOT EXISTS cleanup_expired_sessions
AFTER INSERT ON admin_sessions
FOR EACH ROW
BEGIN
    DELETE FROM admin_sessions WHERE expires_at < NOW();
END$$
DELIMITER ;

-- Create a view for admin statistics
CREATE OR REPLACE VIEW admin_stats AS
SELECT 
    a.id,
    a.username,
    a.name,
    a.email,
    a.role,
    a.is_active,
    a.login_count,
    a.last_login,
    a.created_at,
    COALESCE(la.failed_attempts, 0) as failed_attempts,
    COALESCE(ll.total_logins, 0) as total_logins,
    COALESCE(ll.last_login_date, a.last_login) as last_successful_login
FROM admins a
LEFT JOIN login_attempts la ON a.username = la.username
LEFT JOIN (
    SELECT 
        username,
        COUNT(*) as total_logins,
        MAX(created_at) as last_login_date
    FROM login_logs 
    WHERE success = 1 
    GROUP BY username
) ll ON a.username = ll.username;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_admins_created_at ON admins(created_at);
CREATE INDEX IF NOT EXISTS idx_login_logs_created_at ON login_logs(created_at);
CREATE INDEX IF NOT EXISTS idx_admin_sessions_created_at ON admin_sessions(created_at);

-- Create a stored procedure for password reset
DELIMITER $$
CREATE PROCEDURE IF NOT EXISTS reset_admin_password(
    IN p_username VARCHAR(50),
    IN p_new_password VARCHAR(255)
)
BEGIN
    UPDATE admins 
    SET password = p_new_password, updated_at = CURRENT_TIMESTAMP 
    WHERE username = p_username;
    
    -- Clear all sessions for this admin
    DELETE FROM admin_sessions WHERE admin_id IN (SELECT id FROM admins WHERE username = p_username);
    
    -- Clear login attempts
    DELETE FROM login_attempts WHERE username = p_username;
END$$
DELIMITER ;

-- Create a function to check if admin is locked out
DELIMITER $$
CREATE FUNCTION IF NOT EXISTS is_admin_locked_out(p_username VARCHAR(50))
RETURNS BOOLEAN
READS SQL DATA
DETERMINISTIC
BEGIN
    DECLARE locked BOOLEAN DEFAULT FALSE;
    DECLARE failed_count INT DEFAULT 0;
    DECLARE last_failed DATETIME;
    
    SELECT failed_attempts, last_failed_attempt 
    INTO failed_count, last_failed
    FROM login_attempts 
    WHERE username = p_username 
    AND last_failed_attempt > DATE_SUB(NOW(), INTERVAL 15 MINUTE);
    
    IF failed_count >= 5 THEN
        SET locked = TRUE;
    END IF;
    
    RETURN locked;
END$$
DELIMITER ;

-- Grant necessary permissions (adjust based on your database user)
-- GRANT SELECT, INSERT, UPDATE, DELETE ON sekolah_db.* TO 'your_db_user'@'localhost';
