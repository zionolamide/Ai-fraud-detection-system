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

// Rate limiting for bill payment operations
if (!checkRateLimit('bill_payment_operations', 5, 60)) {
    respond(429, ["success" => false, "error" => "Too many bill payment attempts. Please try again later."]);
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
            logSecurityEvent('csrf_failure', 'Invalid CSRF token in bill payment operation', $userId);
            respond(403, ["success" => false, "error" => "Invalid CSRF token"]);
        }

        handlePayBills($pdo, $userId, $input);
    } else {
        respond(405, ["success" => false, "error" => "Method not allowed"]);
    }
} catch (Exception $e) {
    error_log("Pay Bills API Error: " . $e->getMessage());
    logSecurityEvent('pay_bills_error', 'Internal server error in pay bills: ' . $e->getMessage(), $userId);
    respond(500, ["success" => false, "error" => "Internal server error"]);
}

function handlePayBills($pdo, $userId, $input) {
    $billType = $input['bill_type'] ?? null;
    $amount = $input['amount'] ?? null;
    $description = $input['description'] ?? 'Bill payment';

    // Validate input
    if (!$billType || !in_array($billType, ['electricity', 'water', 'internet', 'phone', 'other'])) {
        respond(400, ["success" => false, "error" => "Invalid bill type"]);
    }

    if (!$amount || !is_numeric($amount) || $amount <= 0) {
        respond(400, ["success" => false, "error" => "Invalid amount"]);
    }

    if ($amount > 2000) {
        respond(400, ["success" => false, "error" => "Maximum bill payment amount is $2,000"]);
    }

    // Get user's bank account
    $stmt = $pdo->prepare("SELECT * FROM virtual_bank_accounts WHERE user_id = ?");
    $stmt->execute([$userId]);
    $bankAccount = $stmt->fetch();

    if (!$bankAccount) {
        respond(400, ["success" => false, "error" => "Bank account not found"]);
    }

    // Check if user has sufficient balance
    if ($bankAccount['balance'] < $amount) {
        respond(400, ["success" => false, "error" => "Insufficient balance"]);
    }

    // Prepare transaction data for AI fraud detection
    $transactionData = [
        'amount' => $amount,
        'currency' => 'USD',
        'mcc' => getMCCForBillType($billType),
        'device_id' => $_SESSION['device_id'] ?? null,
        'ip' => $_SERVER['REMOTE_ADDR'],
        'country' => 'US',
        'cvv_match' => 1,
        'avs_match' => 1,
        'userMedianAmount' => 150.0,
        'binCountry' => 'US',
        'hourOfDay' => (int)date('G'),
        'velocity10m' => 0,
        'velocity30m' => 0,
        'isNewDevice' => 0
    ];

    // Call AI fraud detection service
    $fraudResult = callFraudDetectionService($transactionData);

    if (isset($fraudResult['error'])) {
        logSecurityEvent('ai_service_error', 'AI fraud detection service unavailable: ' . $fraudResult['error'], $userId);
        $fraudScore = 0.2; // Default low risk if service fails
        $fraudAction = 'allow';
    } else {
        $fraudScore = $fraudResult['score'];
        $fraudAction = $fraudResult['recommendedAction'];
    }

    // Handle fraud detection results
    if ($fraudAction === 'block') {
        logSecurityEvent('fraud_blocked', 'Bill payment blocked by AI fraud detection. Score: ' . $fraudScore, $userId);
        respond(403, [
            "success" => false,
            "error" => "Transaction blocked due to fraud risk",
            "fraud_score" => $fraudScore,
            "fraud_action" => $fraudAction
        ]);
    }

    // If step-up authentication is required
    if ($fraudAction === 'step_up') {
        logSecurityEvent('fraud_step_up', 'Bill payment requires additional verification. Score: ' . $fraudScore, $userId);
        respond(202, [
            "success" => false,
            "error" => "Additional verification required",
            "fraud_score" => $fraudScore,
            "fraud_action" => $fraudAction,
            "verification_required" => true
        ]);
    }

    // Proceed with bill payment
    try {
        $pdo->beginTransaction();

        // Deduct from account balance
        $newBalance = $bankAccount['balance'] - $amount;
        $stmt = $pdo->prepare("UPDATE virtual_bank_accounts SET balance = ? WHERE user_id = ?");
        $stmt->execute([$newBalance, $userId]);

        // Record transaction
        $billTypeDisplay = ucfirst($billType);
        $stmt = $pdo->prepare("INSERT INTO bank_transactions (account_id, amount, transaction_type, description, status) VALUES (?, ?, 'debit', ?, 'completed')");
        $stmt->execute([$bankAccount['id'], $amount, $billTypeDisplay . " Bill Payment - " . $description]);

        // Record fraud detection result
        $stmt = $pdo->prepare("INSERT INTO risk_scores (entity_type, entity_id, risk_type, score, action, top_factors) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            'transaction',
            $pdo->lastInsertId(),
            'bill_payment',
            $fraudScore,
            $fraudAction,
            json_encode($fraudResult['topFactors'] ?? [])
        ]);

        // Create notification
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, is_read) VALUES (?, ?, 0)");
        $stmt->execute([$userId, $billTypeDisplay . " bill payment of $" . number_format($amount, 2) . " processed successfully"]);

        $pdo->commit();

        logSecurityEvent('bill_paid', $billTypeDisplay . ' bill payment of $' . $amount . ' processed. Fraud score: ' . $fraudScore, $userId);

        respond(200, [
            "success" => true,
            "message" => "Bill payment processed successfully",
            "bill_type" => $billType,
            "amount" => $amount,
            "new_balance" => $newBalance,
            "fraud_score" => $fraudScore,
            "fraud_action" => $fraudAction
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function getMCCForBillType($billType) {
    // Merchant Category Codes for different bill types
    $mccMap = [
        'electricity' => 4900, // Utilities
        'water' => 4900,       // Utilities
        'internet' => 4814,    // Telecommunication Services
        'phone' => 4814,       // Telecommunication Services
        'other' => 7399        // Business Services
    ];

    return $mccMap[$billType] ?? 7399;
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
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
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
