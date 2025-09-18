<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

// Enable CORS for development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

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
$orderId = $_GET['order_id'] ?? null;

if (!$orderId || !is_numeric($orderId)) {
    respond(400, ["success" => false, "error" => "Invalid order ID"]);
}

try {
    $pdo = pdo();

    // Get order details with security check (ensure user owns the order)
    $stmt = $pdo->prepare("
        SELECT
            o.id,
            o.total_amount,
            o.status,
            o.shipping_address,
            o.created_at
        FROM orders o
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch();

    if (!$order) {
        respond(404, ["success" => false, "error" => "Order not found"]);
    }

    // Get order items
    $itemsStmt = $pdo->prepare("
        SELECT
            oi.quantity,
            oi.price_at_time,
            p.name,
            p.image_url
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $itemsStmt->execute([$orderId]);
    $items = $itemsStmt->fetchAll();

    // Get fraud score if available
    $fraudStmt = $pdo->prepare("
        SELECT score, action, top_factors
        FROM risk_scores
        WHERE entity_type = 'transaction' AND entity_id = ?
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $fraudStmt->execute([$orderId]);
    $fraudScore = $fraudStmt->fetch();

    $response = [
        "success" => true,
        "order" => [
            "id" => (int)$order['id'],
            "total_amount" => (float)$order['total_amount'],
            "status" => $order['status'],
            "shipping_address" => $order['shipping_address'],
            "created_at" => $order['created_at']
        ],
        "items" => array_map(function($item) {
            return [
                "name" => $item['name'],
                "quantity" => (int)$item['quantity'],
                "price_at_time" => (float)$item['price_at_time'],
                "image_url" => $item['image_url']
            ];
        }, $items)
    ];

    if ($fraudScore) {
        $response["fraud_score"] = [
            "score" => (float)$fraudScore['score'],
            "action" => $fraudScore['action'],
            "top_factors" => json_decode($fraudScore['top_factors'], true) ?? []
        ];
    }

    respond(200, $response);

} catch (Exception $e) {
    error_log("Order details API Error: " . $e->getMessage());
    logSecurityEvent('order_details_error', 'Error retrieving order details: ' . $e->getMessage(), $userId);
    respond(500, ["success" => false, "error" => "Internal server error"]);
}
?>
