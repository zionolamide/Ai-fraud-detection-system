-- Add status column to alerts table
ALTER TABLE alerts ADD COLUMN status ENUM('active', 'resolved', 'dismissed') DEFAULT 'active' AFTER severity;

-- Update existing alerts to have active status
UPDATE alerts SET status = 'active' WHERE status IS NULL;
