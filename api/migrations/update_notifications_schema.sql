-- Migration to update notifications table schema and add user_notification_preferences table
-- Run this after the original create_notifications_table.sql

-- Add new columns to notifications table
ALTER TABLE notifications
ADD COLUMN sender_id INT NULL,
ADD COLUMN type VARCHAR(50) DEFAULT 'general',
ADD COLUMN priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
ADD COLUMN metadata JSON NULL,
ADD INDEX idx_user_type (user_id, type),
ADD INDEX idx_created_at (created_at),
ADD CONSTRAINT fk_notifications_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL;

-- Create user_notification_preferences table
CREATE TABLE IF NOT EXISTS user_notification_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    preferences JSON NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
);

-- Insert default preferences for existing users
INSERT INTO user_notification_preferences (user_id, preferences)
SELECT id, '{"transaction": true, "security": true, "fraud_alert": true, "system": true, "marketing": false}'
FROM users
WHERE id NOT IN (SELECT user_id FROM user_notification_preferences);
