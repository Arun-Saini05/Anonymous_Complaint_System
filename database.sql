-- =============================================
-- Anonymous Complaint & Feedback System Database
-- =============================================

-- Create database
CREATE DATABASE IF NOT EXISTS complaints_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE complaints_db;

-- =============================================
-- COMPLAINTS TABLE
-- Stores all complaints/feedback submissions
-- NOTE: No personal identifiers stored for anonymity
-- =============================================
CREATE TABLE IF NOT EXISTS complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_id VARCHAR(20) NOT NULL UNIQUE,
    category ENUM('Academic', 'Infrastructure', 'Harassment', 'General Feedback', 'Other') NOT NULL,
    description TEXT NOT NULL,
    
    -- Optional contact (user's choice)
    contact_email VARCHAR(255) DEFAULT NULL,
    contact_phone VARCHAR(20) DEFAULT NULL,
    
    -- File attachment
    attachment_path VARCHAR(255) DEFAULT NULL,
    attachment_name VARCHAR(255) DEFAULT NULL,
    
    -- Status tracking
    status ENUM('Submitted', 'In Review', 'Resolved', 'Closed') DEFAULT 'Submitted',
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_reference_id (reference_id),
    INDEX idx_status (status),
    INDEX idx_category (category),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- =============================================
-- ADMINS TABLE
-- Stores administrator credentials
-- =============================================
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,  -- Stored as bcrypt hash
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_username (username)
) ENGINE=InnoDB;

-- =============================================
-- COMPLAINT RESPONSES TABLE
-- Stores admin responses to complaints
-- =============================================
CREATE TABLE IF NOT EXISTS complaint_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id INT NOT NULL,
    admin_id INT NOT NULL,
    response_text TEXT NOT NULL,
    is_internal_note TINYINT(1) DEFAULT 0,  -- 1 = internal note (not visible to user)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_complaint_id (complaint_id)
) ENGINE=InnoDB;

-- =============================================
-- STATUS HISTORY TABLE
-- Tracks status changes for audit trail
-- =============================================
CREATE TABLE IF NOT EXISTS status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id INT NOT NULL,
    admin_id INT NOT NULL,
    old_status VARCHAR(20) NOT NULL,
    new_status VARCHAR(20) NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_complaint_id (complaint_id)
) ENGINE=InnoDB;

-- =============================================
-- INSERT DEFAULT ADMIN
-- Password: admin123 (hashed with bcrypt)
-- IMPORTANT: Change this password immediately after first login!
-- =============================================
INSERT INTO admins (username, password, full_name, email) VALUES 
('admin', '$2y$10$YourHashHere', 'System Administrator', 'admin@example.com');

-- NOTE: Run this PHP code once to generate the correct hash, then update the INSERT above:
-- <?php echo password_hash('admin123', PASSWORD_DEFAULT); ?>
