-- Create mock credit cards table for fraud detection simulations
CREATE TABLE IF NOT EXISTS mock_credit_cards (
    id INT PRIMARY KEY AUTO_INCREMENT,
    card_number VARCHAR(20) NOT NULL UNIQUE,
    cardholder_name VARCHAR(100) NOT NULL,
    expiry_month TINYINT NOT NULL CHECK (expiry_month BETWEEN 1 AND 12),
    expiry_year SMALLINT NOT NULL CHECK (expiry_year >= YEAR(CURDATE())),
    cvv VARCHAR(4) NOT NULL,
    card_type ENUM('visa', 'mastercard', 'amex', 'discover') NOT NULL,
    balance DECIMAL(10,2) DEFAULT 10000.00,
    credit_limit DECIMAL(10,2) DEFAULT 10000.00,
    is_active BOOLEAN DEFAULT TRUE,
    is_fraudulent BOOLEAN DEFAULT FALSE,
    fraud_type VARCHAR(50) DEFAULT NULL,
    risk_score DECIMAL(3,2) DEFAULT 0.00 CHECK (risk_score BETWEEN 0.00 AND 1.00),
    last_used TIMESTAMP NULL,
    usage_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_card_number (card_number),
    INDEX idx_card_type (card_type),
    INDEX idx_is_active (is_active),
    INDEX idx_is_fraudulent (is_fraudulent),
    INDEX idx_risk_score (risk_score)
);

-- Insert some sample mock credit cards for testing
INSERT INTO mock_credit_cards (card_number, cardholder_name, expiry_month, expiry_year, cvv, card_type, balance, credit_limit) VALUES
('4532015112830366', 'JOHN DOE', 12, 2026, '123', 'visa', 8500.00, 10000.00),
('5425233430109903', 'JANE SMITH', 8, 2025, '456', 'mastercard', 6200.00, 8000.00),
('378282246310005', 'BOB JOHNSON', 6, 2027, '789', 'amex', 1500.00, 5000.00),
('6011111111111117', 'ALICE BROWN', 3, 2024, '321', 'discover', 9800.00, 10000.00),
('4532015112830367', 'FRAUD TEST', 12, 2026, '999', 'visa', 100.00, 10000.00);

-- Update one card to be fraudulent for testing
UPDATE mock_credit_cards SET is_fraudulent = TRUE, fraud_type = 'stolen_card', risk_score = 0.95 WHERE card_number = '4532015112830367';
