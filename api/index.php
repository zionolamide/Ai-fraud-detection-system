<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once 'db.php';

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Parse JSON request body
$requestBody = file_get_contents('php://input');
$data = json_decode($requestBody, true) ?? [];

// Get request path
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/api/', '', $path);
$pathParts = explode('/', trim($path, '/'));

// Router
try {
    switch ($pathParts[0]) {
        // User Management Routes
        case 'register':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Method not allowed', 405);
            validateRequired($data, ['email', 'password', 'firstName', 'lastName', 'phone']);
            $userId = createUser($data['email'], $data['password'], $data['firstName'], $data['lastName'], $data['phone']);
            sendResponse(['userId' => $userId]);
            break;

        case 'login':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Method not allowed', 405);
            validateRequired($data, ['email', 'password']);
            $user = validateUser($data['email'], $data['password']);
            if (!$user) throw new Exception('Invalid credentials', 401);
            sendResponse($user);
            break;

        // Banking Routes
        case 'bank':
            switch ($pathParts[1] ?? '') {
                case 'accounts':
                    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                        validateRequired($data, ['userId', 'accountType']);
                        $accountNumber = createBankAccount($data['userId'], $data['accountType']);
                        sendResponse(['accountNumber' => $accountNumber]);
                    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
                        validateRequired($_GET, ['userId', 'accountNumber']);
                        $balance = getAccountBalance($_GET['userId'], $_GET['accountNumber']);
                        sendResponse(['balance' => $balance]);
                    }
                    break;
                    
                default:
                    throw new Exception('Invalid banking endpoint', 404);
            }
            break;

        // Product Routes
        case 'products':
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                $categoryId = $_GET['categoryId'] ?? null;
                $limit = min((int)($_GET['limit'] ?? 10), 50);
                $offset = (int)($_GET['offset'] ?? 0);
                $sortField = $_GET['sortField'] ?? null;
                $sortDirection = $_GET['sortDirection'] ?? 'DESC';
                $random = isset($_GET['random']) ? (bool)$_GET['random'] : false;
                $products = getProducts($categoryId ? (int)$categoryId : null, $limit, $offset, $sortField, $sortDirection, $random);
                sendResponse($products);
            } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
                validateRequired($data, ['categoryId', 'name', 'description', 'price', 'stockQuantity', 'imageUrl']);
                $productId = createProduct(
                    $data['categoryId'],
                    $data['name'],
                    $data['description'],
                    $data['price'],
                    $data['stockQuantity'],
                    $data['imageUrl']
                );
                sendResponse(['productId' => $productId]);
            }
            break;

        // Shopping Cart Routes
        case 'cart':
            switch ($_SERVER['REQUEST_METHOD']) {
                case 'POST':
                    validateRequired($data, ['userId', 'productId', 'quantity']);
                    $success = addToCart($data['userId'], $data['productId'], $data['quantity']);
                    sendResponse(['success' => $success]);
                    break;

                case 'GET':
                    validateRequired($_GET, ['userId']);
                    $cart = getCart($_GET['userId']);
                    sendResponse($cart);
                    break;

                default:
                    throw new Exception('Method not allowed', 405);
            }
            break;

        // Order Routes
        case 'orders':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                validateRequired($data, ['userId', 'cartItems', 'shippingAddress']);
                $orderId = createOrder($data['userId'], $data['cartItems'], $data['shippingAddress']);
                sendResponse(['orderId' => $orderId]);
            }
            break;

        default:
            throw new Exception('Endpoint not found', 404);
    }
} catch (Exception $e) {
    $code = $e->getCode() ?: 500;
    sendError($e->getMessage(), $code);
}

// Helper Functions
function validateRequired(array $data, array $required) {
    $missing = array_filter($required, fn($field) => !isset($data[$field]));
    if ($missing) {
        throw new Exception('Missing required fields: ' . implode(', ', $missing), 400);
    }
}

function sendResponse($data) {
    echo json_encode(['success' => true, 'data' => $data]);
    exit;
}

function sendError($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}
