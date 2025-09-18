<?php
header("Content-Type: application/json");
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/notification_helper.php';
require_once __DIR__ . '/security.php';

// Enable CORS for development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');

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
function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        respond(401, ["success" => false, "error" => "Authentication required"]);
    }
    return $_SESSION['user_id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = requireAuth();
    $data = json_decode(file_get_contents("php://input"), true);

    // Validate input data
    if (!isset($data['transactionId']) || !isset($data['riskLevel'])) {
        respond(400, ["success" => false, "error" => "Transaction ID and risk level are required"]);
    }

    $transactionId = $data['transactionId'];
    $riskLevel = $data['riskLevel'];
    $transactionType = $data['transactionType'] ?? 'unknown';

    // Determine authentication method based on risk level
    $authMethod = determineAuthMethod($riskLevel, $transactionType);

    // Create step-up authentication request
    $authRequest = createAuthRequest($userId, $transactionId, $authMethod, $riskLevel);

    if ($authRequest) {
        // Send notification to user
        NotificationHelper::sendSecurityAlert(
            $userId,
            'step_up_auth_required',
            "Additional verification required for your {$transactionType} transaction",
            'high'
        );

        respond(200, [
            "success" => true,
            "message" => "Step-up authentication initiated",
            "auth_request_id" => $authRequest['id'],
            "auth_method" => $authMethod,
            "expires_at" => $authRequest['expires_at']
        ]);
    } else {
        respond(500, ["success" => false, "error" => "Failed to create authentication request"]);
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $userId = requireAuth();
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['auth_request_id']) || !isset($data['verification_code'])) {
        respond(400, ["success" => false, "error" => "Authentication request ID and verification code are required"]);
    }

    $authRequestId = $data['auth_request_id'];
    $verificationCode = $data['verification_code'];

    // Verify the authentication request
    $verificationResult = verifyAuthRequest($userId, $authRequestId, $verificationCode);

    if ($verificationResult['success']) {
        respond(200, [
            "success" => true,
            "message" => "Authentication successful",
            "transaction_approved" => true,
            "auth_token" => $verificationResult['auth_token']
        ]);
    } else {
        respond(400, [
            "success" => false,
            "error" => $verificationResult['error'],
            "remaining_attempts" => $verificationResult['remaining_attempts'] ?? 0
        ]);
    }

} else {
    respond(405, ["success" => false, "error" => "Method not allowed"]);
}

function determineAuthMethod($riskLevel, $transactionType) {
    // Determine authentication method based on risk level and transaction type
    if ($riskLevel === 'critical' || $transactionType === 'transfer' && $riskLevel === 'high') {
        return 'biometric'; // Require biometric authentication
    } elseif ($riskLevel === 'high' || $transactionType === 'payment' && $riskLevel === 'medium') {
        return 'sms'; // SMS verification
    } elseif ($riskLevel === 'medium') {
        return 'email'; // Email verification
    } else {
        return 'password'; // Simple password verification
    }
}

function createAuthRequest($userId, $transactionId, $authMethod, $riskLevel) {
    try {
        $pdo = pdo();

        // Generate verification code
        $verificationCode = generateVerificationCode($authMethod);

        // Set expiration time (5 minutes for high risk, 10 minutes for medium, 15 for low)
        $expirationMinutes = ($riskLevel === 'critical') ? 5 : (($riskLevel === 'high') ? 10 : 15);
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$expirationMinutes} minutes"));

        $stmt = $pdo->prepare("
            INSERT INTO step_up_auth_requests (
                user_id, transaction_id, auth_method, verification_code,
                risk_level, expires_at, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");

        $stmt->execute([
            $userId,
            $transactionId,
            $authMethod,
            password_hash($verificationCode, PASSWORD_DEFAULT),
            $riskLevel,
            $expiresAt
        ]);

        $requestId = $pdo->lastInsertId();

        // Send verification code based on method
        sendVerificationCode($userId, $authMethod, $verificationCode);

        return [
            'id' => $requestId,
            'expires_at' => $expiresAt,
            'auth_method' => $authMethod
        ];

    } catch (Exception $e) {
        error_log("Failed to create auth request: " . $e->getMessage());
        return false;
    }
}

function generateVerificationCode($authMethod) {
    switch ($authMethod) {
        case 'biometric':
            return bin2hex(random_bytes(32)); // Generate a secure token for biometric
        case 'sms':
        case 'email':
            return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT); // 6-digit code
        case 'password':
        default:
            return bin2hex(random_bytes(16)); // Simple token
    }
}

function sendVerificationCode($userId, $authMethod, $code) {
    try {
        $pdo = pdo();

        // Get user contact information
        $stmt = $pdo->prepare("SELECT email, phone FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            error_log("User not found for verification code sending: $userId");
            return false;
        }

        switch ($authMethod) {
            case 'sms':
                if ($user['phone']) {
                    // In a real implementation, integrate with SMS service
                    error_log("SMS verification code sent to {$user['phone']}: $code");
                    // sendSMS($user['phone'], "Your verification code is: $code");
                }
                break;

            case 'email':
                if ($user['email']) {
                    // In a real implementation, send email
                    error_log("Email verification code sent to {$user['email']}: $code");
                    // sendEmail($user['email'], 'Verification Code', "Your verification code is: $code");
                }
                break;

            case 'biometric':
                // For biometric, we might send a push notification or app notification
                NotificationHelper::sendSecurityAlert(
                    $userId,
                    'biometric_verification',
                    'Please complete biometric verification for your transaction',
                    'high'
                );
                break;
        }

        return true;

    } catch (Exception $e) {
        error_log("Failed to send verification code: " . $e->getMessage());
        return false;
    }
}

function verifyAuthRequest($userId, $authRequestId, $verificationCode) {
    try {
        $pdo = pdo();

        // Get the authentication request
        $stmt = $pdo->prepare("
            SELECT * FROM step_up_auth_requests
            WHERE id = ? AND user_id = ? AND status = 'pending'
        ");
        $stmt->execute([$authRequestId, $userId]);
        $request = $stmt->fetch();

        if (!$request) {
            return ["success" => false, "error" => "Authentication request not found or already processed"];
        }

        // Check if request has expired
        if (strtotime($request['expires_at']) < time()) {
            // Mark as expired
            $updateStmt = $pdo->prepare("UPDATE step_up_auth_requests SET status = 'expired' WHERE id = ?");
            $updateStmt->execute([$authRequestId]);

            return ["success" => false, "error" => "Authentication request has expired"];
        }

        // Check if too many failed attempts
        if ($request['attempts'] >= 3) {
            $updateStmt = $pdo->prepare("UPDATE step_up_auth_requests SET status = 'failed' WHERE id = ?");
            $updateStmt->execute([$authRequestId]);

            return ["success" => false, "error" => "Too many failed attempts"];
        }

        // Verify the code
        $codeValid = false;
        if ($request['auth_method'] === 'password') {
            // For password method, we might need to verify against user's password
            // This is a simplified example
            $codeValid = ($verificationCode === $request['verification_code']);
        } else {
            // For other methods, verify the hashed code
            $codeValid = password_verify($verificationCode, $request['verification_code']);
        }

        if ($codeValid) {
            // Mark as completed
            $updateStmt = $pdo->prepare("
                UPDATE step_up_auth_requests
                SET status = 'completed', completed_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->execute([$authRequestId]);

            // Generate temporary auth token for the transaction
            $authToken = bin2hex(random_bytes(32));

            // Store the auth token (in a real implementation, this might go in Redis or similar)
            $_SESSION['step_up_auth_tokens'][$authToken] = [
                'user_id' => $userId,
                'transaction_id' => $request['transaction_id'],
                'expires' => time() + 300 // 5 minutes
            ];

            return [
                "success" => true,
                "auth_token" => $authToken
            ];
        } else {
            // Increment attempts
            $updateStmt = $pdo->prepare("
                UPDATE step_up_auth_requests
                SET attempts = attempts + 1
                WHERE id = ?
            ");
            $updateStmt->execute([$authRequestId]);

            $remainingAttempts = 3 - ($request['attempts'] + 1);

            return [
                "success" => false,
                "error" => "Invalid verification code",
                "remaining_attempts" => $remainingAttempts
            ];
        }

    } catch (Exception $e) {
        error_log("Failed to verify auth request: " . $e->getMessage());
        return ["success" => false, "error" => "Verification failed"];
    }
}
