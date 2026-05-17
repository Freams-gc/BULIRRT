-- database_schema.sql
-- Run this SQL to create the database and tables

CREATE DATABASE IF NOT EXISTS lost_items_system;
USE lost_items_system;

-- Users table
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('student', 'chairperson_res', 'chairperson_nonres', 'dean', 'admin') DEFAULT 'student',
    residence_type ENUM('resident', 'non_resident') DEFAULT 'non_resident',
    status ENUM('active', 'suspended') DEFAULT 'active',
    profile_pic_url VARCHAR(500),
    theme VARCHAR(20) DEFAULT 'light',
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_role (role),
    INDEX idx_status (status)
);

-- Lost items table
CREATE TABLE lost_items (
    lost_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(50),
    date_lost DATE,
    location_lost VARCHAR(200),
    photo_url VARCHAR(500),
    -- Full proposal status flow: Reported→Pending Review→Under Investigation→Matched→Claim Verification Required→Approved for Release→Returned→Archived
    status ENUM('pending','pending_review','under_investigation','matched','claim_verification_required','approved_for_release','returned','archived') DEFAULT 'pending',
    is_high_value BOOLEAN DEFAULT FALSE,
    reported_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_category (category)
);

-- Found items table
CREATE TABLE found_items (
    found_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(50),
    date_found DATE,
    location_found VARCHAR(200),
    photo_url VARCHAR(500),
    -- Full proposal status flow
    status ENUM('pending_review','under_investigation','matched','claim_verification_required','approved_for_release','claimed','returned','archived') DEFAULT 'pending_review',
    is_high_value BOOLEAN DEFAULT FALSE,
    reported_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_category (category)
);

-- Claims table
CREATE TABLE claims (
    claim_id INT PRIMARY KEY AUTO_INCREMENT,
    lost_id INT,
    found_id INT NOT NULL,
    claimant_id INT NOT NULL,
    proof_description TEXT,
    proof_image_url VARCHAR(500),
    -- Claim status mirrors proposal verification stages
    status ENUM('pending','under_review','verified','claim_verification_required','approved','rejected','escalated') DEFAULT 'pending',
    submitted_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_by INT,
    review_date TIMESTAMP NULL,
    FOREIGN KEY (lost_id) REFERENCES lost_items(lost_id),
    FOREIGN KEY (found_id) REFERENCES found_items(found_id),
    FOREIGN KEY (claimant_id) REFERENCES users(user_id),
    FOREIGN KEY (reviewed_by) REFERENCES users(user_id),
    INDEX idx_status (status)
);

-- Escalations table
CREATE TABLE escalations (
    escalation_id INT PRIMARY KEY AUTO_INCREMENT,
    claim_id INT NOT NULL,
    escalated_by INT NOT NULL,
    escalated_to INT,
    reason TEXT,
    status ENUM('pending_dean', 'resolved') DEFAULT 'pending_dean',
    final_decision VARCHAR(50),
    escalation_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolution_date TIMESTAMP NULL,
    FOREIGN KEY (claim_id) REFERENCES claims(claim_id),
    FOREIGN KEY (escalated_by) REFERENCES users(user_id),
    FOREIGN KEY (escalated_to) REFERENCES users(user_id),
    INDEX idx_status (status)
);

-- Messages table
CREATE TABLE messages (
    message_id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    content TEXT NOT NULL,
    read_status BOOLEAN DEFAULT FALSE,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(user_id),
    FOREIGN KEY (receiver_id) REFERENCES users(user_id),
    INDEX idx_read_status (read_status)
);

-- Notifications table
CREATE TABLE notifications (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50),
    is_read BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read)
);

-- Audit logs table
CREATE TABLE audit_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    old_value TEXT,
    new_value TEXT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    INDEX idx_timestamp (timestamp)
);

-- Insert default admin user (password: password)
INSERT INTO users (name, email, password_hash, phone, role, status) 
VALUES ('System Administrator', 'admin@busitema.ac.ug', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0000000000', 'admin', 'active');