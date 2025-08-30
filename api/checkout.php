<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security_enhanced.php';

// Enable CORS for development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

// Set security headers
setSecurityHeaders();

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Secure session start
if (session_status() === PHP_SESSION_NONE) {
    secureSessionStart();
}

function respond($status, $data) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    respond(401, ["success" => false, "error" => "User not authenticated"]);
}

$userId = $_SESSION['user_id'];

// Rate limiting for checkout operations
if (!checkRateLimit('checkout_operations', 5, 60)) {
    respond(429, ["success" => false, "error" => "Too many checkout attempts. Please try again later."]);
}

try {
    $pdo = pdo();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            respond(400, ["success" => false, "error" => "Invalid JSON body"]);
        }
        
        // Validate CSRF token
        if (!validateCsrfToken($input['csrf_token'] ?? '')) {
            logSecurityEvent('csrf_failure', 'Invalid CSRF token in checkout operation', $userId);
            respond(403, ["success" => false, "error" => "Invalid CSRF token"]);
        }
        
        handleCheckout($pdo, $userId, $input);
    } else {
        respond(405, ["success" => false, "error" => "Method not allowed"]);
    }
} catch (Exception $e) {
    error_log("Checkout API Error: " . $e->getMessage());
    logSecurityEvent('checkout_error', 'Internal server error in checkout: ' . $e->getMessage(), $userId);
    respond(500, ["success" => false, "error" => "Internal server error"]);
}

function handleCheckout($pdo, $userId, $input) {
    // Get user's cart items
    $stmt = $pdo->prepare("SELECT sc.*, p.name, p.price, p.stock_quantity 
                          FROM shopping_cart sc 
                          JOIN products p ON sc.product_id = p.id 
                          WHERE sc.user_id = ?");
    $stmt->execute([$userId]);
    $cartItems = $stmt->fetchAll();
    
    if (empty($cartItems)) {
        respond(400, ["success" => false, "error" => "Cart is empty"]);
    }
    
    // Calculate total amount
    $totalAmount = 0;
    foreach ($cartItems as $item) {
        $totalAmount += $item['price'] * $item['quantity'];
    }
    
    // Get user's bank account
    $stmt = $pdo->prepare("SELECT * FROM virtual_bank_accounts WHERE user_id = ?");
    $stmt->execute([$userId]);
    $bankAccount = $stmt->fetch();
    
    if (!$bankAccount) {
        respond(400, ["success" => false, "error" => "Bank account not found"]);
    }
    
    // Check if user has sufficient balance
    if ($bankAccount['balance'] < $totalAmount) {
        respond(400, ["success" => false, "error" => "Insufficient balance"]);
    }
    
    // Prepare transaction data for AI fraud detection
    $transactionData = [
        'amount' => $totalAmount,
        'currency' => 'USD',
        'mcc' => 5999, // Miscellaneous retail
        'device_id' => $_SESSION['device_id'] ?? null,
        'ip' => $_SERVER['REMOTE_ADDR'],
        'country' => 'US', // Default
        'cvv_match' => 1, // Simulated CVV match
        'avs_match' => 1, // Simulated AVS match
        'userMedianAmount' => 50.0, // Default median
        'binCountry' => 'US', // Default
        'hourOfDay' => (int)date('G'),
        'velocity10m' => 0, // Default velocity
        'velocity30m' => 0, // Default velocity
        'isNewDevice' => 0 // Default
    ];
    
    // Call AI fraud detection service
    $fraudResult = callFraudDetectionService($transactionData);
    
    if (isset($fraudResult['error'])) {
        // AI service error - proceed with caution
        logSecurityEvent('ai_service_error', 'AI fraud detection service unavailable: ' . $fraudResult['error'], $userId);
        $fraudScore = 0.3; // Default low risk if service fails
        $fraudAction = 'allow';
    } else {
        $fraudScore = $fraudResult['score'];
        $fraudAction = $fraudResult['recommendedAction'];
    }
    
    // Handle fraud detection results
    if ($fraudAction === 'block') {
        logSecurityEvent('fraud_blocked', 'Transaction blocked by AI fraud detection. Score: ' . $fraudScore, $userId);
        respond(403, [
            "success" => false, 
            "error" => "Transaction blocked due to fraud risk",
            "fraud_score" => $fraudScore,
            "fraud_action" => $fraudAction
        ]);
    }
    
    // If step-up authentication is required
    if ($fraudAction === 'step_up') {
        logSecurityEvent('fraud_step_up', 'Transaction requires additional verification. Score: ' . $fraudScore, $userId);
        respond(202, [
            "success" => false,
            "error" => "Additional verification required",
            "fraud_score" => $fraudScore,
            "fraud_action" => $fraudAction,
            "verification_required" => true
        ]);
    }
    
    // Proceed with transaction (low risk)
    try {
        $pdo->beginTransaction();
        
        // Create order
        $shippingAddress = $input['shipping_address'] ?? 'Default Shipping Address';
        $orderStmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, status) VALUES (?, ?, ?, 'pending')");
        $orderStmt->execute([$userId, $totalAmount, $shippingAddress]);
        $orderId = (int)$pdo->lastInsertId();
        
        // Add order items
        $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_time) VALUES (?, ?, ?, ?)");
        foreach ($cartItems as $item) {
            $itemStmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
            
            // Update product stock
            $stockStmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
            $stockStmt->execute([$item['quantity'], $item['product_id']]);
        }
        
        // Process payment (deduct from bank account)
        $paymentStmt = $pdo->prepare("UPDATE virtual_bank_accounts SET balance = balance - ? WHERE user_id = ?");
        $paymentStmt->execute([$totalAmount, $userId]);
        
        // Record transaction
        $transactionStmt = $pdo->prepare("INSERT INTO bank_transactions (account_id, amount, transaction_type, description, status) VALUES (?, ?, 'debit', 'E-commerce Purchase - Order #$orderId', 'completed')");
        $transactionStmt->execute([$bankAccount['id'], $totalAmount]);
        
        // Record fraud detection result
        $fraudStmt = $pdo->prepare("INSERT INTO risk_scores (entity_type, entity_id, risk_type, score, action, top_factors) VALUES (?, ?, ?, ?, ?, ?)");
        $fraudStmt->execute([
            'transaction',
            $orderId,
            'credit_card_fraud',
            $fraudScore,
            $fraudAction,
            json_encode($fraudResult['topFactors'] ?? [])
        ]);
        
        // Clear cart
        $clearStmt = $pdo->prepare("DELETE FROM shopping_cart WHERE user_id = ?");
        $clearStmt->execute([$userId]);
        
        $pdo->commit();
        
        logSecurityEvent('checkout_success', 'Order #' . $orderId . ' created successfully. Fraud score: ' . $fraudScore, $userId);
        
        respond(200, [
            "success" => true,
            "message" => "Order created successfully",
            "order_id" => $orderId,
            "total_amount" => $totalAmount,
            "fraud_score" => $fraudScore,
            "fraud_action" => $fraudAction
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function callFraudDetectionService($transactionData) {
    $url = "http://127.0.0.1:8000/score/transaction";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($transactionData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5); // Short timeout for quick response
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        return json_decode($response, true);
    } else {
        return ["error" => "HTTP $httpCode: AI service unavailable"];
    }
}
?>
