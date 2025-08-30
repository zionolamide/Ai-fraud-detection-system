<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security_enhanced.php';

// Enable CORS for development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS, DELETE');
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

// Check if user is logged in for cart operations
if (!isset($_SESSION['user_id'])) {
    respond(401, ["success" => false, "error" => "User not authenticated"]);
}

// Rate limiting for cart operations
if (!checkRateLimit('cart_operations', 10, 60)) {
    respond(429, ["success" => false, "error" => "Too many requests. Please try again later."]);
}

$userId = $_SESSION['user_id'];

try {
    $pdo = pdo();
    
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                respond(400, ["success" => false, "error" => "Invalid JSON body"]);
            }
            
            // Validate CSRF token for POST requests
            if (!validateCsrfToken($input['csrf_token'] ?? '')) {
                logSecurityEvent('csrf_failure', 'Invalid CSRF token in cart operation', $userId);
                respond(403, ["success" => false, "error" => "Invalid CSRF token"]);
            }
            
            handlePostRequest($pdo, $userId, $input);
            break;
            
        case 'GET':
            handleGetRequest($pdo, $userId);
            break;
            
        case 'DELETE':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                respond(400, ["success" => false, "error" => "Invalid JSON body"]);
            }
            
            // Validate CSRF token for DELETE requests
            if (!validateCsrfToken($input['csrf_token'] ?? '')) {
                logSecurityEvent('csrf_failure', 'Invalid CSRF token in cart delete operation', $userId);
                respond(403, ["success" => false, "error" => "Invalid CSRF token"]);
            }
            
            handleDeleteRequest($pdo, $userId, $input);
            break;
            
        default:
            respond(405, ["success" => false, "error" => "Method not allowed"]);
    }
} catch (Exception $e) {
    error_log("Cart API Error: " . $e->getMessage());
    logSecurityEvent('cart_error', 'Internal server error in cart operation: ' . $e->getMessage(), $userId);
    respond(500, ["success" => false, "error" => "Internal server error"]);
}

function handlePostRequest($pdo, $userId, $input) {
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'add':
            addToCart($pdo, $userId, $input);
            break;
            
        case 'update':
            updateCartItem($pdo, $userId, $input);
            break;
            
        case 'remove':
            removeFromCart($pdo, $userId, $input);
            break;
            
        case 'clear':
            clearCart($pdo, $userId);
            break;
            
        default:
            respond(400, ["success" => false, "error" => "Invalid action"]);
    }
}

function addToCart($pdo, $userId, $input) {
    $productId = $input['product_id'] ?? null;
    $quantity = $input['quantity'] ?? 1;
    
    if (!$productId || !is_numeric($productId)) {
        respond(400, ["success" => false, "error" => "Invalid product ID"]);
    }
    
    if ($quantity < 1) {
        respond(400, ["success" => false, "error" => "Invalid quantity"]);
    }
    
    // Check if product exists and has stock
    $stmt = $pdo->prepare("SELECT id, name, price, stock_quantity FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    
    if (!$product) {
        respond(404, ["success" => false, "error" => "Product not found"]);
    }
    
    if ($product['stock_quantity'] < $quantity) {
        respond(400, ["success" => false, "error" => "Insufficient stock"]);
    }
    
    // Check if product is already in cart
    $stmt = $pdo->prepare("SELECT id, quantity FROM shopping_cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $existingItem = $stmt->fetch();
    
    if ($existingItem) {
        // Update quantity
        $newQuantity = $existingItem['quantity'] + $quantity;
        if ($newQuantity > $product['stock_quantity']) {
            respond(400, ["success" => false, "error" => "Cannot add more than available stock"]);
        }
        
        $stmt = $pdo->prepare("UPDATE shopping_cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$newQuantity, $existingItem['id']]);
    } else {
        // Add new item
        $stmt = $pdo->prepare("INSERT INTO shopping_cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $productId, $quantity]);
    }
    
    respond(200, [
        "success" => true,
        "message" => "Product added to cart",
        "product_id" => $productId,
        "quantity" => $quantity
    ]);
}

function updateCartItem($pdo, $userId, $input) {
    $cartId = $input['cart_id'] ?? null;
    $quantity = $input['quantity'] ?? null;
    
    if (!$cartId || !is_numeric($cartId) || !$quantity || !is_numeric($quantity)) {
        respond(400, ["success" => false, "error" => "Invalid parameters"]);
    }
    
    if ($quantity < 1) {
        respond(400, ["success" => false, "error" => "Quantity must be at least 1"]);
    }
    
    // Verify cart item belongs to user
    $stmt = $pdo->prepare("SELECT sc.*, p.stock_quantity FROM shopping_cart sc 
                          JOIN products p ON sc.product_id = p.id 
                          WHERE sc.id = ? AND sc.user_id = ?");
    $stmt->execute([$cartId, $userId]);
    $cartItem = $stmt->fetch();
    
    if (!$cartItem) {
        respond(404, ["success" => false, "error" => "Cart item not found"]);
    }
    
    if ($quantity > $cartItem['stock_quantity']) {
        respond(400, ["success" => false, "error" => "Cannot update to more than available stock"]);
    }
    
    $stmt = $pdo->prepare("UPDATE shopping_cart SET quantity = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$quantity, $cartId, $userId]);
    
    respond(200, [
        "success" => true,
        "message" => "Cart item updated",
        "cart_id" => $cartId,
        "quantity" => $quantity
    ]);
}

function removeFromCart($pdo, $userId, $input) {
    $cartId = $input['cart_id'] ?? null;
    
    if (!$cartId || !is_numeric($cartId)) {
        respond(400, ["success" => false, "error" => "Invalid cart ID"]);
    }
    
    // Verify cart item belongs to user
    $stmt = $pdo->prepare("SELECT id FROM shopping_cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cartId, $userId]);
    $cartItem = $stmt->fetch();
    
    if (!$cartItem) {
        respond(404, ["success" => false, "error" => "Cart item not found"]);
    }
    
    $stmt = $pdo->prepare("DELETE FROM shopping_cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cartId, $userId]);
    
    respond(200, [
        "success" => true,
        "message" => "Item removed from cart",
        "cart_id" => $cartId
    ]);
}

function clearCart($pdo, $userId) {
    $stmt = $pdo->prepare("DELETE FROM shopping_cart WHERE user_id = ?");
    $stmt->execute([$userId]);
    
    respond(200, [
        "success" => true,
        "message" => "Cart cleared successfully"
    ]);
}

function handleGetRequest($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT sc.*, p.name, p.price, p.image_url, p.stock_quantity 
                          FROM shopping_cart sc 
                          JOIN products p ON sc.product_id = p.id 
                          WHERE sc.user_id = ?");
    $stmt->execute([$userId]);
    $cartItems = $stmt->fetchAll();
    
    $total = 0;
    $itemCount = 0;
    
    foreach ($cartItems as &$item) {
        $item['subtotal'] = $item['price'] * $item['quantity'];
        $total += $item['subtotal'];
        $itemCount += $item['quantity'];
    }
    
    respond(200, [
        "success" => true,
        "cart_items" => $cartItems,
        "total_amount" => $total,
        "item_count" => $itemCount
    ]);
}

function handleDeleteRequest($pdo, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        respond(400, ["success" => false, "error" => "Invalid JSON body"]);
    }
    
    // Validate CSRF token
    if (!validateCsrfToken($input['csrf_token'] ?? '')) {
        respond(403, ["success" => false, "error" => "Invalid CSRF token"]);
    }
    
    $cartId = $input['cart_id'] ?? null;
    
    if ($cartId) {
        removeFromCart($pdo, $userId, $input);
    } else {
        clearCart($pdo, $userId);
    }
}
?>
