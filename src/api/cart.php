<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

// Enable CORS for development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS');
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

try {
    $pdo = pdo();

    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    switch ($method) {
        case 'POST':
            handleAddToCart($pdo, $userId);
            break;

        case 'GET':
            if ($action === 'get') {
                getCartContents($pdo, $userId);
            } else {
                respond(400, ["success" => false, "error" => "Invalid action"]);
            }
            break;

        case 'PUT':
            if ($action === 'update') {
                handleUpdateCart($pdo, $userId);
            } else {
                respond(400, ["success" => false, "error" => "Invalid action"]);
            }
            break;

        case 'DELETE':
            if ($action === 'remove') {
                handleRemoveFromCart($pdo, $userId);
            } elseif ($action === 'clear') {
                handleClearCart($pdo, $userId);
            } else {
                respond(400, ["success" => false, "error" => "Invalid action"]);
            }
            break;

        default:
            respond(405, ["success" => false, "error" => "Method not allowed"]);
    }
} catch (Exception $e) {
    error_log("Cart API Error: " . $e->getMessage());
    respond(500, ["success" => false, "error" => "Internal server error"]);
}

function handleAddToCart($pdo, $userId) {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data || !isset($data['product_id'])) {
        respond(400, ["success" => false, "error" => "Product ID required"]);
    }

    $productId = (int)$data['product_id'];
    $quantity = (int)($data['quantity'] ?? 1);

    // Check if product exists and has stock
    $stmt = $pdo->prepare("SELECT name, price, stock_quantity FROM products WHERE id = ? AND is_active = 1");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        respond(404, ["success" => false, "error" => "Product not found"]);
    }

    if ($product['stock_quantity'] < $quantity) {
        respond(400, ["success" => false, "error" => "Insufficient stock"]);
    }

    // Check if item already in cart
    $stmt = $pdo->prepare("SELECT id, quantity FROM shopping_cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $existingItem = $stmt->fetch();

    if ($existingItem) {
        // Update quantity
        $newQuantity = $existingItem['quantity'] + $quantity;
        if ($newQuantity > $product['stock_quantity']) {
            respond(400, ["success" => false, "error" => "Cannot add more items than available stock"]);
        }

        $stmt = $pdo->prepare("UPDATE shopping_cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$newQuantity, $existingItem['id']]);
    } else {
        // Add new item
        $stmt = $pdo->prepare("INSERT INTO shopping_cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $productId, $quantity]);
    }

    // Get updated cart count
    $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM shopping_cart WHERE user_id = ?");
    $stmt->execute([$userId]);
    $cartCount = $stmt->fetch()['total'] ?? 0;

    respond(200, [
        "success" => true,
        "message" => "Product added to cart",
        "cart_count" => (int)$cartCount
    ]);
}

function getCartContents($pdo, $userId) {
    $stmt = $pdo->prepare("
        SELECT sc.id, sc.product_id, sc.quantity, p.name, p.price, p.image_url
        FROM shopping_cart sc
        JOIN products p ON sc.product_id = p.id
        WHERE sc.user_id = ?
        ORDER BY sc.id DESC
    ");
    $stmt->execute([$userId]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = 0;
    $count = 0;

    foreach ($cartItems as &$item) {
        $item['subtotal'] = $item['price'] * $item['quantity'];
        $total += $item['subtotal'];
        $count += $item['quantity'];
    }

    respond(200, [
        "success" => true,
        "cart" => [
            "items" => $cartItems,
            "total" => $total,
            "count" => $count
        ]
    ]);
}

function handleUpdateCart($pdo, $userId) {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data || !isset($data['cart_id']) || !isset($data['quantity'])) {
        respond(400, ["success" => false, "error" => "Cart ID and quantity required"]);
    }

    $cartId = (int)$data['cart_id'];
    $quantity = (int)$data['quantity'];

    if ($quantity < 1) {
        respond(400, ["success" => false, "error" => "Quantity must be at least 1"]);
    }

    // Verify cart item belongs to user and check stock
    $stmt = $pdo->prepare("
        SELECT sc.quantity as current_qty, p.stock_quantity
        FROM shopping_cart sc
        JOIN products p ON sc.product_id = p.id
        WHERE sc.id = ? AND sc.user_id = ?
    ");
    $stmt->execute([$cartId, $userId]);
    $cartItem = $stmt->fetch();

    if (!$cartItem) {
        respond(404, ["success" => false, "error" => "Cart item not found"]);
    }

    if ($quantity > $cartItem['stock_quantity']) {
        respond(400, ["success" => false, "error" => "Insufficient stock"]);
    }

    // Update quantity
    $stmt = $pdo->prepare("UPDATE shopping_cart SET quantity = ? WHERE id = ?");
    $stmt->execute([$quantity, $cartId]);

    respond(200, ["success" => true, "message" => "Cart updated"]);
}

function handleRemoveFromCart($pdo, $userId) {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data || !isset($data['cart_id'])) {
        respond(400, ["success" => false, "error" => "Cart ID required"]);
    }

    $cartId = (int)$data['cart_id'];

    // Verify cart item belongs to user
    $stmt = $pdo->prepare("SELECT id FROM shopping_cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cartId, $userId]);
    $cartItem = $stmt->fetch();

    if (!$cartItem) {
        respond(404, ["success" => false, "error" => "Cart item not found"]);
    }

    // Remove item
    $stmt = $pdo->prepare("DELETE FROM shopping_cart WHERE id = ?");
    $stmt->execute([$cartId]);

    respond(200, ["success" => true, "message" => "Item removed from cart"]);
}

function handleClearCart($pdo, $userId) {
    $stmt = $pdo->prepare("DELETE FROM shopping_cart WHERE user_id = ?");
    $stmt->execute([$userId]);

    respond(200, ["success" => true, "message" => "Cart cleared"]);
}
?>
