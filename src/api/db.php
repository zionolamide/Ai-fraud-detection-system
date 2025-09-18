<?php

// Configure your DB here (XAMPP default: user=root, password="")
const DB_HOST = '127.0.0.1';
const DB_NAME = 'ai_fraud';
const DB_USER = 'root';
const DB_PASS = '';

function pdo(): PDO {
  static $pdo = null;
  if ($pdo) return $pdo;
  
  try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
  } catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    throw new Exception("Database connection failed: " . $e->getMessage());
  }
}

// User Management Functions
function createUser(string $email, string $password, string $firstName, string $lastName, string $phone): int {
  $emailHash = hash('sha256', $email);
  $passwordHash = password_hash($password, PASSWORD_DEFAULT);
  $ins = pdo()->prepare('INSERT INTO users (email_hash, password_hash, first_name, last_name, phone_number) VALUES (?,?,?,?,?)');
  $ins->execute([$emailHash, $passwordHash, $firstName, $lastName, $phone]);
  return (int)pdo()->lastInsertId();
}

function validateUser(string $email, string $password): ?array {
  $emailHash = hash('sha256', $email);
  $stmt = pdo()->prepare('SELECT id, password_hash, first_name, last_name FROM users WHERE email_hash = ? LIMIT 1');
  $stmt->execute([$emailHash]);
  $user = $stmt->fetch();
  if ($user && password_verify($password, $user['password_hash'])) {
    unset($user['password_hash']);
    return $user;
  }
  return null;
}

// Virtual Banking Functions
function createBankAccount(int $userId, string $accountType): string {
  $accountNumber = generateUniqueAccountNumber();
  $ins = pdo()->prepare('INSERT INTO virtual_bank_accounts (user_id, account_number, account_type) VALUES (?,?,?)');
  $ins->execute([$userId, $accountNumber, $accountType]);
  return $accountNumber;
}

function getAccountBalance(int $userId, string $accountNumber): float {
  $stmt = pdo()->prepare('SELECT balance FROM virtual_bank_accounts WHERE user_id = ? AND account_number = ? LIMIT 1');
  $stmt->execute([$userId, $accountNumber]);
  $result = $stmt->fetch();
  return $result ? (float)$result['balance'] : 0.0;
}

function updateBalance(string $accountNumber, float $amount): bool {
  $stmt = pdo()->prepare('UPDATE virtual_bank_accounts SET balance = balance + ? WHERE account_number = ?');
  return $stmt->execute([$amount, $accountNumber]);
}

// Product Management Functions
function createProduct(int $categoryId, string $name, string $description, float $price, int $stockQuantity, string $imageUrl): int {
  $ins = pdo()->prepare('INSERT INTO products (category_id, name, description, price, stock_quantity, image_url) VALUES (?,?,?,?,?,?)');
  $ins->execute([$categoryId, $name, $description, $price, $stockQuantity, $imageUrl]);
  return (int)pdo()->lastInsertId();
}

function getProducts(int $categoryId = null, int $limit = 10, int $offset = 0, ?string $sortField = null, ?string $sortDirection = 'DESC', bool $random = false): array {
  $sql = 'SELECT * FROM products';
  $params = [];
  if ($categoryId) {
    $sql .= ' WHERE category_id = ?';
    $params[] = $categoryId;
  }

  if ($random) {
    $sql .= ' ORDER BY RAND()';
  } else {
    $allowedSortFields = ['created_at', 'price', 'name', 'id'];
    $field = in_array($sortField, $allowedSortFields, true) ? $sortField : null;
    $dir = strtoupper((string)$sortDirection) === 'ASC' ? 'ASC' : 'DESC';
    if ($field) {
      $sql .= " ORDER BY $field $dir";
    } else {
      $sql .= ' ORDER BY id DESC';
    }
  }

  $sql .= ' LIMIT ? OFFSET ?';
  $params[] = $limit;
  $params[] = $offset;
  $stmt = pdo()->prepare($sql);
  $stmt->execute($params);
  return $stmt->fetchAll();
}

// Shopping Cart Functions
function addToCart(int $userId, int $productId, int $quantity): bool {
  $stmt = pdo()->prepare('INSERT INTO shopping_cart (user_id, product_id, quantity) VALUES (?,?,?)');
  return $stmt->execute([$userId, $productId, $quantity]);
}

function getCart(int $userId): array {
  $sql = 'SELECT p.*, sc.quantity FROM shopping_cart sc '
       . 'JOIN products p ON sc.product_id = p.id '
       . 'WHERE sc.user_id = ?';
  $stmt = pdo()->prepare($sql);
  $stmt->execute([$userId]);
  return $stmt->fetchAll();
}

// Order Management Functions
function createOrder(int $userId, array $cartItems, string $shippingAddress): int {
  try {
    pdo()->beginTransaction();
    
    $totalAmount = calculateTotalAmount($cartItems);
    
    // Create order
    $orderStmt = pdo()->prepare('INSERT INTO orders (user_id, total_amount, shipping_address) VALUES (?,?,?)');
    $orderStmt->execute([$userId, $totalAmount, $shippingAddress]);
    $orderId = (int)pdo()->lastInsertId();
    
    // Add order items
    $itemStmt = pdo()->prepare('INSERT INTO order_items (order_id, product_id, quantity, price_at_time) VALUES (?,?,?,?)');
    foreach ($cartItems as $item) {
      $itemStmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
      
      // Update stock
      $stockStmt = pdo()->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?');
      $stockStmt->execute([$item['quantity'], $item['product_id']]);
    }
    
    // Clear cart
    $clearStmt = pdo()->prepare('DELETE FROM shopping_cart WHERE user_id = ?');
    $clearStmt->execute([$userId]);
    
    pdo()->commit();
    return $orderId;
  } catch (Exception $e) {
    pdo()->rollBack();
    throw $e;
  }
}

// Helper Functions
function generateUniqueAccountNumber(): string {
  do {
    $number = mt_rand(1000000000, 9999999999);
    $stmt = pdo()->prepare('SELECT 1 FROM virtual_bank_accounts WHERE account_number = ? LIMIT 1');
    $stmt->execute([$number]);
  } while ($stmt->fetch());
  return (string)$number;
}

function calculateTotalAmount(array $cartItems): float {
  return array_reduce($cartItems, function($total, $item) {
    return $total + ($item['price'] * $item['quantity']);
  }, 0.0);
}

// Existing Functions
function ensureDevice(int $userId, string $fingerprint, string $userAgent = ''): int {
  $stmt = pdo()->prepare('SELECT id FROM devices WHERE user_id = ? AND fingerprint = ? LIMIT 1');
  $stmt->execute([$userId, $fingerprint]);
  $row = $stmt->fetch();
  if ($row) return (int)$row['id'];
  $ins = pdo()->prepare('INSERT INTO devices (user_id, fingerprint, user_agent) VALUES (?,?,?)');
  $ins->execute([$userId, $fingerprint, $userAgent]);
  return (int)pdo()->lastInsertId();
}

function insertSession(int $userId, ?int $deviceId, string $ip, string $country): int {
  $ins = pdo()->prepare('INSERT INTO sessions (user_id, device_id, ip, country) VALUES (?,?,?,?)');
  $ins->execute([$userId, $deviceId, $ip, $country]);
  return (int)pdo()->lastInsertId();
}

function insertTransaction(int $userId, float $amount, string $currency, int $mcc, ?int $deviceId, string $ip, string $country, int $cvvMatch, int $avsMatch): int {
  $ins = pdo()->prepare('INSERT INTO transactions (user_id, amount, currency, mcc, device_id, ip, country, cvv_match, avs_match) VALUES (?,?,?,?,?,?,?,?,?)');
  $ins->execute([$userId, $amount, $currency, $mcc, $deviceId, $ip, $country, $cvvMatch, $avsMatch]);
  return (int)pdo()->lastInsertId();
}

function insertReturn(int $userId, int $transactionId, string $reasonText, int $hasImages = 0): int {
  $ins = pdo()->prepare('INSERT INTO returns (user_id, transaction_id, reason_text, has_images) VALUES (?,?,?,?)');
  $ins->execute([$userId, $transactionId, $reasonText, $hasImages]);
  return (int)pdo()->lastInsertId();
}

function insertRiskScore(string $entityType, int $entityId, string $riskType, float $score, string $action, array $topFactors): int {
  $ins = pdo()->prepare('INSERT INTO risk_scores (entity_type, entity_id, risk_type, score, action, top_factors) VALUES (?,?,?,?,?,?)');
  $ins->execute([$entityType, $entityId, $riskType, $score, $action, json_encode($topFactors)]);
  return (int)pdo()->lastInsertId();
}


