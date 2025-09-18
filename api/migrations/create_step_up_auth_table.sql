-- Migration to create step_up_auth_requests table
-- Run this after the original migrations

CREATE TABLE IF NOT EXISTS step_up_auth_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    transaction_id VARCHAR(255) NOT NULL,
    auth_method ENUM('password', 'sms', 'email', 'biometric') NOT NULL,
    verification_code VARCHAR(255) NOT NULL,
    risk_level ENUM('low', 'medium', 'high', 'critical') NOT NULL,
    status ENUM('pending', 'completed', 'expired', 'failed') DEFAULT 'pending',
    attempts INT DEFAULT 0,
    expires_at TIMESTAMP NOT NULL,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_status (user_id, status),
    INDEX idx_expires_at (expires_at),
    INDEX idx_transaction (transaction_id)
);

-- Create behavioral_analysis table for storing analysis results
CREATE TABLE IF NOT EXISTS behavioral_analysis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    analysis_data JSON NOT NULL,
    risk_score DECIMAL(3,2) NOT NULL,
    risk_level ENUM('minimal', 'low', 'medium', 'high', 'critical') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_created (user_id, created_at),
    INDEX idx_risk_level (risk_level)
);

-- Add indexes to existing tables for better performance
ALTER TABLE notifications ADD INDEX idx_user_type_created (user_id, type, created_at);
ALTER TABLE notifications ADD INDEX idx_sender (sender_id);

-- Create user_sessions table if it doesn't exist (referenced in behavioral analysis)
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    device_info JSON,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    logout_time TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_active (user_id, is_active),
    INDEX idx_token (session_token)
);
