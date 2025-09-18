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

// Rate limiting for funding operations
if (!checkRateLimit('funding_operations', 5, 60)) {
    respond(429, ["success" => false, "error" => "Too many funding attempts. Please try again later."]);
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
            logSecurityEvent('csrf_failure', 'Invalid CSRF token in fund account operation', $userId);
            respond(403, ["success" => false, "error" => "Invalid CSRF token"]);
        }

        handleFundAccount($pdo, $userId, $input);
    } else {
        respond(405, ["success" => false, "error" => "Method not allowed"]);
    }
} catch (Exception $e) {
    error_log("Fund Account API Error: " . $e->getMessage());
    logSecurityEvent('fund_account_error', 'Internal server error in fund account: ' . $e->getMessage(), $userId);
    respond(500, ["success" => false, "error" => "Internal server error"]);
}

function handleFundAccount($pdo, $userId, $input) {
    $amount = $input['amount'] ?? null;
    $method = $input['method'] ?? null;
    $description = $input['description'] ?? 'Account funding';

    // Validate input
    if (!$amount || !is_numeric($amount) || $amount <= 0) {
        respond(400, ["success" => false, "error" => "Invalid amount"]);
    }

    if ($amount > 10000) {
        respond(400, ["success" => false, "error" => "Maximum funding amount is $10,000"]);
    }

    if (!$method || !in_array($method, ['credit_card', 'bank_transfer', 'cash'])) {
        respond(400, ["success" => false, "error" => "Invalid payment method"]);
    }

    // Get user's bank account
    $stmt = $pdo->prepare("SELECT * FROM virtual_bank_accounts WHERE user_id = ?");
    $stmt->execute([$userId]);
    $bankAccount = $stmt->fetch();

    if (!$bankAccount) {
        respond(400, ["success" => false, "error" => "Bank account not found"]);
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
        'userMedianAmount' => 500.0,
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
        logSecurityEvent('fraud_blocked', 'Funding blocked by AI fraud detection. Score: ' . $fraudScore, $userId);
        respond(403, [
            "success" => false,
            "error" => "Transaction blocked due to fraud risk",
            "fraud_score" => $fraudScore,
            "fraud_action" => $fraudAction
        ]);
    }

    // If step-up authentication is required
    if ($fraudAction === 'step_up') {
        logSecurityEvent('fraud_step_up', 'Funding requires additional verification. Score: ' . $fraudScore, $userId);

        // Determine risk level for step-up auth
        $riskLevel = ($fraudScore > 0.8) ? 'critical' : (($fraudScore > 0.6) ? 'high' : 'medium');

        // Create step-up authentication request
        $stepUpResult = initiateStepUpAuth($userId, 'funding_' . time(), $riskLevel, 'funding');

        if ($stepUpResult['success']) {
            respond(202, [
                "success" => false,
                "error" => "Additional verification required",
                "fraud_score" => $fraudScore,
                "fraud_action" => $fraudAction,
                "verification_required" => true,
                "auth_request_id" => $stepUpResult['auth_request_id'],
                "auth_method" => $stepUpResult['auth_method'],
                "expires_at" => $stepUpResult['expires_at']
            ]);
        } else {
            // Fallback to blocking if step-up auth fails
            respond(403, [
                "success" => false,
                "error" => "Transaction blocked due to security concerns",
                "fraud_score" => $fraudScore
            ]);
        }
    }

    // Proceed with funding (demo money)
    try {
        $pdo->beginTransaction();

        // Update account balance
        $newBalance = $bankAccount['balance'] + $amount;
        $stmt = $pdo->prepare("UPDATE virtual_bank_accounts SET balance = ? WHERE user_id = ?");
        $stmt->execute([$newBalance, $userId]);

        // Record transaction
        $stmt = $pdo->prepare("INSERT INTO bank_transactions (account_id, amount, transaction_type, description, status) VALUES (?, ?, 'credit', ?, 'completed')");
        $stmt->execute([$bankAccount['id'], $amount, $description]);

        // Record fraud detection result
        $stmt = $pdo->prepare("INSERT INTO risk_scores (entity_type, entity_id, risk_type, score, action, top_factors) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            'transaction',
            $pdo->lastInsertId(),
            'account_funding',
            $fraudScore,
            $fraudAction,
            json_encode($fraudResult['topFactors'] ?? [])
        ]);

        // Create notification
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, is_read) VALUES (?, ?, 0)");
        $stmt->execute([$userId, "Account funded with $" . number_format($amount, 2) . " via " . ucfirst(str_replace('_', ' ', $method))]);

        $pdo->commit();

        logSecurityEvent('account_funded', 'Account funded with $' . $amount . '. Fraud score: ' . $fraudScore, $userId);

        respond(200, [
            "success" => true,
            "message" => "Account funded successfully",
            "amount" => $amount,
            "new_balance" => $newBalance,
            "method" => $method,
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

function initiateStepUpAuth($userId, $transactionId, $riskLevel, $transactionType) {
    $url = "http://" . $_SERVER['HTTP_HOST'] . "/api/step_up_auth.php";

    $postData = json_encode([
        'transactionId' => $transactionId,
        'riskLevel' => $riskLevel,
        'transactionType' => $transactionType
    ]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Cookie: ' . session_name() . '=' . session_id() // Pass session cookie
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $result = json_decode($response, true);
        if ($result && $result['success']) {
            return [
                'success' => true,
                'auth_request_id' => $result['auth_request_id'],
                'auth_method' => $result['auth_method'],
                'expires_at' => $result['expires_at']
            ];
        }
    }

    error_log("Step-up authentication initiation failed: HTTP $httpCode, Response: $response");
    return ['success' => false];
}
?>
