-- Comprehensive database schema and sample data for AI-powered ecommerce simulation

-- ======== DATABASE SCHEMA ========

-- Users table
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email_hash VARCHAR(128) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  username VARCHAR(50) NOT NULL,
  first_name VARCHAR(50),
  last_name VARCHAR(50),
  phone_number VARCHAR(20),
  user_type ENUM('user', 'admin') DEFAULT 'user',
  is_active TINYINT(1) DEFAULT 1,
  last_login TIMESTAMP NULL,
  registration_ip VARCHAR(45),
  registration_score DECIMAL(5,3) DEFAULT 0.000,
  registration_risk_level ENUM('low', 'medium', 'high', 'critical') DEFAULT 'low',
  promotional_abuse_score DECIMAL(5,3) DEFAULT 0.000,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY (email_hash),
  UNIQUE KEY (username)
);

-- Devices table
CREATE TABLE IF NOT EXISTS devices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  fingerprint VARCHAR(128) NOT NULL,
  user_agent TEXT,
  first_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_trusted TINYINT(1) DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Sessions table
CREATE TABLE IF NOT EXISTS sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  device_id INT,
  session_token VARCHAR(255) NOT NULL,
  ip VARCHAR(64),
  country VARCHAR(8),
  user_agent TEXT,
  expires_at TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (device_id) REFERENCES devices(id),
  UNIQUE KEY (session_token)
);

-- Audit log table
CREATE TABLE IF NOT EXISTS audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(100) NOT NULL,
  description TEXT,
  ip_address VARCHAR(45),
  user_agent TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Virtual bank accounts table
CREATE TABLE IF NOT EXISTS virtual_bank_accounts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  account_number VARCHAR(20) UNIQUE,
  balance DECIMAL(15,2) DEFAULT 0.00,
  account_type ENUM('savings', 'checking') DEFAULT 'checking',
  status ENUM('active', 'suspended', 'closed') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description TEXT,
  parent_id INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (parent_id) REFERENCES categories(id)
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL,
  stock_quantity INT NOT NULL DEFAULT 0,
  image_url VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Shopping cart table
CREATE TABLE IF NOT EXISTS shopping_cart (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending',
  shipping_address TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  price_at_time DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Transactions table
CREATE TABLE IF NOT EXISTS transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  order_id INT,
  amount DECIMAL(10,2) NOT NULL,
  currency VARCHAR(8) DEFAULT 'USD',
  transaction_type ENUM('purchase', 'refund', 'deposit', 'withdrawal') NOT NULL,
  mcc INT,
  device_id INT,
  ip VARCHAR(64),
  country VARCHAR(8),
  cvv_match TINYINT(1) DEFAULT 1,
  avs_match TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (device_id) REFERENCES devices(id),
  FOREIGN KEY (order_id) REFERENCES orders(id)
);

-- Returns table
CREATE TABLE IF NOT EXISTS returns (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  transaction_id INT NOT NULL,
  reason_text TEXT,
  has_images TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (transaction_id) REFERENCES transactions(id)
);

-- Risk scores table
CREATE TABLE IF NOT EXISTS risk_scores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entity_type ENUM('transaction','login','return') NOT NULL,
  entity_id INT NOT NULL,
  risk_type ENUM('cc','ato','return') NOT NULL,
  score DECIMAL(5,3) NOT NULL,
  action ENUM('allow','step_up','block','mfa','lock','approve','review','reject') NOT NULL,
  top_factors JSON,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (entity_type, entity_id)
);

-- Alerts table
CREATE TABLE IF NOT EXISTS alerts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  risk_score_id INT NOT NULL,
  message VARCHAR(255),
  severity ENUM('low','med','high') DEFAULT 'low',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (risk_score_id) REFERENCES risk_scores(id)
);

-- Additional banking tables

-- Bank transactions table for detailed banking operations
CREATE TABLE IF NOT EXISTS bank_transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  account_id INT NOT NULL,
  transaction_type ENUM('deposit', 'withdrawal', 'transfer', 'payment', 'refund') NOT NULL,
  amount DECIMAL(15,2) NOT NULL,
  description TEXT,
  reference_number VARCHAR(50),
  status ENUM('pending', 'completed', 'failed', 'reversed') DEFAULT 'completed',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (account_id) REFERENCES virtual_bank_accounts(id)
);

-- Bank transfers table for transfers between accounts
CREATE TABLE IF NOT EXISTS bank_transfers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  from_account_id INT NOT NULL,
  to_account_id INT NOT NULL,
  amount DECIMAL(15,2) NOT NULL,
  description TEXT,
  status ENUM('pending', 'completed', 'failed', 'reversed') DEFAULT 'completed',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (from_account_id) REFERENCES virtual_bank_accounts(id),
  FOREIGN KEY (to_account_id) REFERENCES virtual_bank_accounts(id)
);

-- Payment methods table
CREATE TABLE IF NOT EXISTS payment_methods (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  payment_type ENUM('credit_card', 'debit_card', 'bank_account', 'digital_wallet') NOT NULL,
  card_last_four VARCHAR(4),
  card_type VARCHAR(20),
  expiry_date VARCHAR(7),
  is_default TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ======== SAMPLE DATA ========

-- Insert main categories
INSERT IGNORE INTO categories (id, name, description, parent_id) VALUES
(1, 'Electronics', 'Electronic devices and accessories', NULL),
(2, 'Clothing', 'Apparel and fashion items', NULL),
(3, 'Footwear', 'Shoes and boots', NULL),
(4, 'Watches', 'Wristwatches and accessories', NULL),
(5, 'Sports', 'Sports equipment and apparel', NULL),
(6, 'Bags', 'Bags, purses and backpacks', NULL),
(7, 'Accessories', 'Fashion accessories', NULL),
(8, 'Home & Kitchen', 'Home appliances and kitchen essentials', NULL),
(9, 'Books', 'Books, e-books, and publications', NULL);

-- Insert subcategories
INSERT INTO categories (name, description, parent_id) VALUES
-- Electronics subcategories
('Smartphones', 'Mobile phones and accessories', 1),
('Laptops', 'Notebook computers and accessories', 1),
('Audio', 'Headphones, speakers, and audio equipment', 1),
('Cameras', 'Digital cameras and photography equipment', 1),

-- Clothing subcategories
('Men\'s Clothing', 'Clothing items for men', 2),
('Women\'s Clothing', 'Clothing items for women', 2),
('Kids\'s Clothing', 'Clothing items for children', 2),

-- Footwear subcategories
('Men\'s Footwear', 'Shoes and boots for men', 3),
('Women\'s Footwear', 'Shoes and boots for women', 3),
('Sports Footwear', 'Athletic and sports shoes', 3),

-- Home & Kitchen subcategories
('Kitchen Appliances', 'Appliances for cooking and food preparation', 8),
('Furniture', 'Home and office furniture', 8),
('Bedding', 'Bed sheets, pillows, and bedding accessories', 8),
('Decor', 'Home decoration items', 8);

-- Insert products data
INSERT INTO products (category_id, name, description, price, stock_quantity, image_url) VALUES
-- Footwear
(3, 'Trekking & Running Shoes - Black', 'Comfortable trekking and running shoes for outdoor activities', 78.00, 50, './assets/images/products/sports-2.jpg'),
(3, 'Womens Party Wear Shoes', 'Elegant party wear shoes for women', 94.00, 35, './assets/images/products/party-wear-1.jpg'),
(3, 'Sports Claw Women\'s Shoes', 'High-performance sports shoes for women', 54.00, 42, './assets/images/products/sports-3.jpg'),
(3, 'Air Trekking Shoes - White', 'Lightweight trekking shoes with air cushioning', 52.00, 38, './assets/images/products/sports-6.jpg'),
(3, 'Boot With Suede Detail', 'Stylish boots with suede detailing', 20.00, 25, './assets/images/products/shoe-3.jpg'),
(3, 'Men\'s Leather Formal Wear Shoes', 'Classic leather formal shoes for men', 56.00, 30, './assets/images/products/shoe-1.jpg'),
(3, 'Casual Men\'s Brown Shoes', 'Comfortable casual brown shoes for men', 50.00, 45, './assets/images/products/shoe-2.jpg'),

-- Watches
(4, 'Pocket Watch Leather Pouch', 'Vintage-style pocket watch with leather pouch', 50.00, 20, './assets/images/products/watch-3.jpg'),
(4, 'Smart Watch with Ultra Wear', 'Advanced smartwatch with health monitoring features', 100.00, 15, './assets/images/products/watch-1.jpg'),
(4, 'Pocket Watch Gold Chain', 'Elegant gold chain pocket watch', 68.00, 18, './assets/images/products/watch-2.jpg'),

-- Clothing
(2, 'Pure Garment Dyed Cotton Shirt', 'Premium cotton shirt with garment dye', 45.00, 40, './assets/images/products/clothes-1.jpg'),
(2, 'Casual Men\'s Brown Shirt', 'Comfortable casual shirt for men', 55.00, 35, './assets/images/products/clothes-2.jpg'),
(2, 'Casual Men\'s Blue Shirt', 'Stylish blue casual shirt for men', 55.00, 30, './assets/images/products/clothes-3.jpg'),

-- Jewelry/Accessories
(7, 'Rose Gold Peacock Earrings', 'Elegant rose gold earrings with peacock design', 20.00, 25, './assets/images/products/jewellery-1.jpg'),
(7, 'Silver Deer Heart Necklace', 'Beautiful silver necklace with deer heart pendant', 84.00, 15, './assets/images/products/jewellery-2.jpg'),
(7, 'Platinum Zircon Classic Ring', 'Classic platinum ring with zircon stones', 62.00, 20, './assets/images/products/jewellery-3.jpg'),

-- Bags
(6, 'Shopping Bag', 'Durable shopping bag for everyday use', 62.00, 50, './assets/images/products/bag.svg'),
(6, 'Gym Backpack', 'Spacious backpack for gym and sports equipment', 35.00, 40, './assets/images/products/bag.svg'),
(6, 'Purse', 'Elegant purse for women', 80.00, 30, './assets/images/products/bag.svg'),

-- Electronics
(1, 'Smart Watch', 'Advanced smartwatch with health monitoring', 50.00, 25, './assets/images/products/watch.svg'),
(1, 'Smart TV', '4K Ultra HD Smart TV with voice control', 650.00, 15, './assets/images/icons/tv.svg'),
(1, 'Keyboard', 'Mechanical gaming keyboard with RGB lighting', 80.00, 30, './assets/images/icons/keyboard.svg'),
(1, 'Mouse', 'High-precision gaming mouse', 45.00, 35, './assets/images/icons/mouse.svg'),
(1, 'Microphone', 'Professional condenser microphone for streaming', 120.00, 20, './assets/images/icons/microphone.svg');

-- Additional products extracted from ecommerce UI
INSERT INTO products (category_id, name, description, price, stock_quantity, image_url) VALUES
  -- Small accessories and apparel
  (3, 'Baby Fabric Shoes', 'Soft and comfortable baby fabric shoes', 4.00, 100, './assets/images/products/1.jpg'),
  (2, 'Men\'s Hoodies T-Shirt', 'Casual men\'s hoodie-style t-shirt', 7.00, 80, './assets/images/products/2.jpg'),
  (2, 'Girls T-Shirt', 'Comfortable t-shirt for girls', 3.00, 120, './assets/images/products/3.jpg'),
  (2, 'Woolen Hat for Men', 'Warm woolen hat for men', 12.00, 60, './assets/images/products/4.jpg'),

  -- Clothing highlights
  (2, 'Relaxed Short Full Sleeve T-Shirt', 'Relaxed fit full sleeve t-shirt', 45.00, 50, './assets/images/products/clothes-1.jpg'),
  (2, 'Girls Pink Embro Design Top', 'Pink embroidered design top for girls', 61.00, 40, './assets/images/products/clothes-2.jpg'),
  (2, 'Black Floral Wrap Midi Skirt', 'Elegant black floral wrap midi skirt', 76.00, 35, './assets/images/products/clothes-3.jpg'),

  -- Jackets and shorts
  (2, 'Men Yarn Fleece Full-Zip Jacket', 'Warm fleece full-zip jacket for men', 61.00, 25, './assets/images/products/jacket-5.jpg'),
  (2, 'Mens Winter Leathers Jackets', 'Stylish winter leather jackets for men', 32.00, 20, './assets/images/products/jacket-1.jpg'),
  (2, 'Mens Winter Leathers Jackets (Variant)', 'Variant style of winter leather jacket', 50.00, 20, './assets/images/products/jacket-3.jpg'),
  (2, 'Better Basics French Terry Sweatshorts', 'Comfortable french terry sweatshorts', 20.00, 70, './assets/images/products/shorts-1.jpg'),

  -- Shoes (sports/party)
  (3, 'Running & Trekking Shoes - White', 'Lightweight running and trekking shoes in white', 49.00, 45, './assets/images/products/sports-1.jpg'),
  (3, 'Trekking & Running Shoes - Black', 'Durable trekking and running shoes in black', 78.00, 50, './assets/images/products/sports-2.jpg'),
  (3, 'Sports Claw Women\'s Shoes', 'High-traction sports shoes for women', 54.00, 42, './assets/images/products/sports-3.jpg'),
  (3, 'Air Trekking Shoes - White', 'Air cushioned trekking shoes in white', 52.00, 38, './assets/images/products/sports-6.jpg'),

  -- Accessories and others
  (7, 'Titan 100 ml Women\'s Perfume', 'Refreshing women\'s perfume by Titan (100 ml)', 42.00, 30, './assets/images/products/perfume.jpg'),
  (7, 'Men\'s Leather Reversible Belt', 'Premium reversible leather belt for men', 35.00, 50, './assets/images/products/belt.jpg');

-- ======== ONLINE BANKING AUXILIARY TABLES ========

-- Login attempts for anomaly detection and ATO risk
CREATE TABLE IF NOT EXISTS login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  device_id INT,
  ip VARCHAR(64),
  country VARCHAR(8),
  success TINYINT(1) DEFAULT 0,
  failure_reason VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (device_id) REFERENCES devices(id)
);

-- MFA challenges for step-up actions
CREATE TABLE IF NOT EXISTS mfa_challenges (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  challenge_type ENUM('otp','email','security_question','webauthn') NOT NULL,
  status ENUM('issued','verified','failed','expired') DEFAULT 'issued',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  verified_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Beneficiaries for transfers
CREATE TABLE IF NOT EXISTS beneficiaries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  account_number VARCHAR(20) NOT NULL,
  bank_name VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Tokenized cards linked to users
CREATE TABLE IF NOT EXISTS bank_cards (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  brand VARCHAR(20),
  last4 VARCHAR(4),
  exp_month TINYINT,
  exp_year SMALLINT,
  tokenized_pan VARCHAR(64),
  status ENUM('active','inactive','blocked') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- AML/KYC flags for reviews
CREATE TABLE IF NOT EXISTS aml_flags (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  flag_type ENUM('sanctions_hit','pep_match','velocity','unusual_behavior','device_risk') NOT NULL,
  details TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ======== SAMPLE BANKING DATA ========

-- Demo user for banking walkthrough (email hashed by app at runtime)
INSERT IGNORE INTO users (email_hash, password_hash, first_name, last_name, phone_number)
VALUES
  ('demo_email_hash_placeholder', '$2y$10$demoHashForIllustrationOnly', 'Demo', 'User', '+10000000000');

-- Create a virtual bank account for the demo user (assumes last inserted user id)
INSERT IGNORE INTO virtual_bank_accounts (user_id, account_number, balance, account_type)
VALUES (LAST_INSERT_ID(), '1000000001', 1250.75, 'checking');

-- Seed a couple of beneficiary and card records
INSERT IGNORE INTO beneficiaries (user_id, name, account_number, bank_name)
SELECT id, 'John Beneficiary', '2000000001', 'Demo Bank' FROM users WHERE first_name = 'Demo' LIMIT 1;

INSERT IGNORE INTO bank_cards (user_id, brand, last4, exp_month, exp_year, tokenized_pan)
SELECT id, 'VISA', '4242', 12, 2029, 'tok_demo_visa_4242' FROM users WHERE first_name = 'Demo' LIMIT 1;