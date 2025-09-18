<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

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

// Rate limiting for card operations
if (!checkRateLimit('card_operations', 3, 60)) {
    respond(429, ["success" => false, "error" => "Too many card operations. Please try again later."]);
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
            logSecurityEvent('csrf_failure', 'Invalid CSRF token in add credit card operation', $userId);
            respond(403, ["success" => false, "error" => "Invalid CSRF token"]);
        }

        handleAddCreditCard($pdo, $userId, $input);
    } else {
        respond(405, ["success" => false, "error" => "Method not allowed"]);
    }
} catch (Exception $e) {
    error_log("Add Credit Card API Error: " . $e->getMessage());
    logSecurityEvent('add_card_error', 'Internal server error in add credit card: ' . $e->getMessage(), $userId);
    respond(500, ["success" => false, "error" => "Internal server error"]);
}

function handleAddCreditCard($pdo, $userId, $input) {
    $cardType = $input['card_type'] ?? null;
    $cardNumber = $input['card_number'] ?? null;
    $expiryMonth = $input['expiry_month'] ?? null;
    $expiryYear = $input['expiry_year'] ?? null;
    $cvv = $input['cvv'] ?? null;
    $creditLimit = $input['credit_limit'] ?? null;

    // Validate input
    if (!$cardType || !in_array($cardType, ['Visa', 'Mastercard', 'American Express', 'Discover'])) {
        respond(400, ["success" => false, "error" => "Invalid card type"]);
    }

    if (!$cardNumber || !preg_match('/^\d{13,19}$/', preg_replace('/\s+/', '', $cardNumber))) {
        respond(400, ["success" => false, "error" => "Invalid card number"]);
    }

    if (!$expiryMonth || !$expiryYear || !is_numeric($expiryMonth) || !is_numeric($expiryYear)) {
        respond(400, ["success" => false, "error" => "Invalid expiry date"]);
    }

    // Validate expiry date
    $currentYear = (int)date('Y');
    $currentMonth = (int)date('m');

    if ($expiryYear < $currentYear || ($expiryYear == $currentYear && $expiryMonth < $currentMonth)) {
        respond(400, ["success" => false, "error" => "Card has expired"]);
    }

    if (!$cvv || !preg_match('/^\d{3,4}$/', $cvv)) {
        respond(400, ["success" => false, "error" => "Invalid CVV"]);
    }

    if (!$creditLimit || !is_numeric($creditLimit) || $creditLimit < 100 || $creditLimit > 50000) {
        respond(400, ["success" => false, "error" => "Invalid credit limit (must be between $100 and $50,000)"]);
    }

    // Clean card number (remove spaces)
    $cleanCardNumber = preg_replace('/\s+/', '', $cardNumber);

    // Check if card already exists for this user
    $stmt = $pdo->prepare("SELECT id FROM bank_cards WHERE user_id = ? AND card_number = ?");
    $stmt->execute([$userId, $cleanCardNumber]);
    $existingCard = $stmt->fetch();

    if ($existingCard) {
        respond(400, ["success" => false, "error" => "This card is already added to your account"]);
    }

    // Check user's card limit (max 5 cards per user)
    $stmt = $pdo->prepare("SELECT COUNT(*) as card_count FROM bank_cards WHERE user_id = ?");
    $stmt->execute([$userId]);
    $cardCount = $stmt->fetch()['card_count'];

    if ($cardCount >= 5) {
        respond(400, ["success" => false, "error" => "Maximum 5 credit cards allowed per account"]);
    }

    // Basic card validation (demo - in real system would use payment processor)
    if (!validateCardNumber($cleanCardNumber, $cardType)) {
        respond(400, ["success" => false, "error" => "Invalid card number for the selected card type"]);
    }

    // Proceed with adding card
    try {
        $pdo->beginTransaction();

        // Insert credit card
        $stmt = $pdo->prepare("INSERT INTO bank_cards (user_id, card_type, card_number, expiry_month, expiry_year, cvv, credit_limit) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $cardType, $cleanCardNumber, $expiryMonth, $expiryYear, $cvv, $creditLimit]);

        // Create notification
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, is_read) VALUES (?, ?, 0)");
        $stmt->execute([$userId, "New " . $cardType . " credit card ending in " . substr($cleanCardNumber, -4) . " added successfully"]);

        $pdo->commit();

        logSecurityEvent('credit_card_added', 'Credit card ending in ' . substr($cleanCardNumber, -4) . ' added successfully', $userId);

        respond(200, [
            "success" => true,
            "message" => "Credit card added successfully",
            "card_type" => $cardType,
            "last_four" => substr($cleanCardNumber, -4),
            "credit_limit" => $creditLimit
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function validateCardNumber($cardNumber, $cardType) {
    // Basic validation for demo purposes
    // In a real system, this would be handled by payment processors

    $length = strlen($cardNumber);

    switch ($cardType) {
        case 'Visa':
            return $length >= 13 && $length <= 19 && $cardNumber[0] === '4';
        case 'Mastercard':
            return $length === 16 && (intval($cardNumber[0] . $cardNumber[1]) >= 51 && intval($cardNumber[0] . $cardNumber[1]) <= 55);
        case 'American Express':
            return $length === 15 && (intval($cardNumber[0] . $cardNumber[1]) === 34 || intval($cardNumber[0] . $cardNumber[1]) === 37);
        case 'Discover':
            return $length === 16 && intval($cardNumber[0] . $cardNumber[1] . $cardNumber[2] . $cardNumber[3]) === 6011;
        default:
            return false;
    }
}
?>
