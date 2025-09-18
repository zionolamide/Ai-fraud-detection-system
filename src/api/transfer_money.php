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

// Rate limiting for transfer operations
if (!checkRateLimit('transfer_operations', 3, 60)) {
    respond(429, ["success" => false, "error" => "Too many transfer attempts. Please try again later."]);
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
            logSecurityEvent('csrf_failure', 'Invalid CSRF token in transfer operation', $userId);
            respond(403, ["success" => false, "error" => "Invalid CSRF token"]);
        }

        handleTransferMoney($pdo, $userId, $input);
    } else {
        respond(405, ["success" => false, "error" => "Method not allowed"]);
    }
} catch (Exception $e) {
    error_log("Transfer Money API Error: " . $e->getMessage());
    logSecurityEvent('transfer_error', 'Internal server error in transfer: ' . $e->getMessage(), $userId);
    respond(500, ["success" => false, "error" => "Internal server error"]);
}

function handleTransferMoney($pdo, $userId, $input) {
    $amount = $input['amount'] ?? null;
    $recipientAccount = $input['recipient'] ?? null;
    $description = $input['description'] ?? 'Money transfer';

    // Validate input
    if (!$amount || !is_numeric($amount) || $amount <= 0) {
        respond(400, ["success" => false, "error" => "Invalid amount"]);
    }

    if ($amount > 5000) {
        respond(400, ["success" => false, "error" => "Maximum transfer amount is $5,000"]);
    }

    if (!$recipientAccount) {
        respond(400, ["success" => false, "error" => "Recipient account is required"]);
    }

    // Get sender's bank account
    $stmt = $pdo->prepare("SELECT * FROM virtual_bank_accounts WHERE user_id = ?");
    $stmt->execute([$userId]);
    $senderAccount = $stmt->fetch();

    if (!$senderAccount) {
        respond(400, ["success" => false, "error" => "Sender account not found"]);
    }

    // Check if sender has sufficient balance
    if ($senderAccount['balance'] < $amount) {
        respond(400, ["success" => false, "error" => "Insufficient balance"]);
    }

    // Get recipient's account
    $stmt = $pdo->prepare("SELECT vba.*, u.name as recipient_name FROM virtual_bank_accounts vba JOIN users u ON vba.user_id = u.id WHERE vba.account_number = ?");
    $stmt->execute([$recipientAccount]);
    $recipientAccountData = $stmt->fetch();

    if (!$recipientAccountData) {
        respond(400, ["success" => false, "error" => "Recipient account not found"]);
    }

    // Prevent self-transfer
    if ($recipientAccountData['user_id'] == $userId) {
        respond(400, ["success" => false, "error" => "Cannot transfer to your own account"]);
    }

    // Prepare transaction data for AI fraud detection
    $transactionData = [
        'amount' => $amount,
        'currency' => 'USD',
        'mcc' => 6012, // Financial institutions
        'device_id' => $_SESSION['device_id'] ?? null,
        'ip' => $_SERVER['REMOTE_ADDR'],
        'country' => 'US',
        'cvv_match' => 1,
        'avs_match' => 1,
        'userMedianAmount' => 200.0,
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
        $fraudScore = 0.3; // Default medium risk if service fails
        $fraudAction = 'allow';
    } else {
        $fraudScore = $fraudResult['score'];
        $fraudAction = $fraudResult['recommendedAction'];
    }

    // Handle fraud detection results
    if ($fraudAction === 'block') {
        logSecurityEvent('fraud_blocked', 'Transfer blocked by AI fraud detection. Score: ' . $fraudScore, $userId);
        respond(403, [
            "success" => false,
            "error" => "Transaction blocked due to fraud risk",
            "fraud_score" => $fraudScore,
            "fraud_action" => $fraudAction
        ]);
    }

    // If step-up authentication is required
    if ($fraudAction === 'step_up') {
        logSecurityEvent('fraud_step_up', 'Transfer requires additional verification. Score: ' . $fraudScore, $userId);
        respond(202, [
            "success" => false,
            "error" => "Additional verification required",
            "fraud_score" => $fraudScore,
            "fraud_action" => $fraudAction,
            "verification_required" => true
        ]);
    }

    // Proceed with transfer
    try {
        $pdo->beginTransaction();

        // Deduct from sender
        $newSenderBalance = $senderAccount['balance'] - $amount;
        $stmt = $pdo->prepare("UPDATE virtual_bank_accounts SET balance = ? WHERE user_id = ?");
        $stmt->execute([$newSenderBalance, $userId]);

        // Add to recipient
        $newRecipientBalance = $recipientAccountData['balance'] + $amount;
        $stmt = $pdo->prepare("UPDATE virtual_bank_accounts SET balance = ? WHERE account_number = ?");
        $stmt->execute([$newRecipientBalance, $recipientAccount]);

        // Record transaction for sender
        $stmt = $pdo->prepare("INSERT INTO bank_transactions (account_id, amount, transaction_type, description, status) VALUES (?, ?, 'debit', ?, 'completed')");
        $stmt->execute([$senderAccount['id'], $amount, "Transfer to " . $recipientAccountData['recipient_name'] . " - " . $description]);

        // Record transaction for recipient
        $stmt = $pdo->prepare("INSERT INTO bank_transactions (account_id, amount, transaction_type, description, status) VALUES (?, ?, 'credit', ?, 'completed')");
        $stmt->execute([$recipientAccountData['id'], $amount, "Transfer from " . $_SESSION['user_name'] . " - " . $description]);

        // Record fraud detection result
        $stmt = $pdo->prepare("INSERT INTO risk_scores (entity_type, entity_id, risk_type, score, action, top_factors) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            'transaction',
            $pdo->lastInsertId(),
            'money_transfer',
            $fraudScore,
            $fraudAction,
            json_encode($fraudResult['topFactors'] ?? [])
        ]);

        // Create notifications
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, is_read) VALUES (?, ?, 0)");
        $stmt->execute([$userId, "Transferred $" . number_format($amount, 2) . " to " . $recipientAccountData['recipient_name']]);

        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, is_read) VALUES (?, ?, 0)");
        $stmt->execute([$recipientAccountData['user_id'], "Received $" . number_format($amount, 2) . " from " . $_SESSION['user_name']]);

        $pdo->commit();

        logSecurityEvent('money_transferred', 'Transferred $' . $amount . ' to ' . $recipientAccount . '. Fraud score: ' . $fraudScore, $userId);

        respond(200, [
            "success" => true,
            "message" => "Money transferred successfully",
            "amount" => $amount,
            "recipient" => $recipientAccountData['recipient_name'],
            "new_balance" => $newSenderBalance,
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
