<?php
header("Content-Type: application/json");
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/notification_helper.php';
require_once __DIR__ . '/security.php';

// Enable CORS for development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ["error" => "Only POST requests are allowed"]);
}

$data = json_decode(file_get_contents("php://input"), true);

// Validate input data
if (!isset($data['eventType']) || !isset($data['eventData'])) {
    respond(400, ["error" => "Invalid input"]);
}

$eventType = $data['eventType'];
$eventData = $data['eventData'];

$result = processRealTimeEvent($eventType, $eventData);

respond(200, ["success" => true, "result" => $result]);

function processRealTimeEvent($eventType, $eventData) {
    $result = [
        "eventType" => $eventType,
        "timestamp" => date('Y-m-d H:i:s'),
        "actions" => [],
        "alerts" => []
    ];

    switch ($eventType) {
        case 'transaction':
            // Monitor transaction events
            if (isset($eventData['amount']) && $eventData['amount'] > 1000) {
                $result['actions'][] = "Flagged for review: High amount transaction";
                $result['alerts'][] = "High value transaction detected: $" . $eventData['amount'];

                // Send in-app notification
                if (isset($eventData['user_id'])) {
                    NotificationHelper::sendTransactionNotification(
                        $eventData['user_id'],
                        'debit',
                        $eventData['amount'],
                        'High value transaction flagged for review'
                    );
                }
            }

            // Call AI fraud detection service for transaction event
            if (isset($eventData['amount']) && isset($eventData['user_id'])) {
                $fraudResult = callFraudDetectionService($eventData);
                if ($fraudResult && isset($fraudResult['score']) && $fraudResult['score'] > 0.7) {
                    $result['actions'][] = "AI fraud detection flagged high risk transaction";
                    $result['alerts'][] = "Fraud risk score: " . round($fraudResult['score'], 3);

                    // Send fraud alert notification
                    NotificationHelper::sendFraudAlert(
                        $eventData['user_id'],
                        'transaction',
                        $fraudResult['score'],
                        ['details' => $fraudResult]
                    );
                }
            }
            break;

        case 'login':
            // Monitor login events
            if (isset($eventData['failedAttempts']) && $eventData['failedAttempts'] > 3) {
                $result['actions'][] = "Account lock recommended: Multiple failed login attempts";
                $result['alerts'][] = "Suspicious login activity detected";

                if (isset($eventData['user_id'])) {
                    NotificationHelper::sendSecurityAlert(
                        $eventData['user_id'],
                        'login_failure',
                        'Multiple failed login attempts detected',
                        'high'
                    );
                }
            }
            break;

        case 'return':
            // Monitor return events
            if (isset($eventData['returnRate']) && $eventData['returnRate'] > 0.5) {
                $result['actions'][] = "Review user return pattern";
                $result['alerts'][] = "High return rate detected: " . ($eventData['returnRate'] * 100) . "%";

                if (isset($eventData['user_id'])) {
                    NotificationHelper::sendFraudAlert(
                        $eventData['user_id'],
                        'return',
                        $eventData['returnRate'],
                        ['details' => $eventData]
                    );
                }
            }
            break;

        default:
            $result['actions'][] = "Unknown event type";
            break;
    }

    return $result;
}

function callFraudDetectionService($eventData) {
    $url = "http://127.0.0.1:8000/score/transaction";

    $transactionData = [
        'amount' => $eventData['amount'] ?? 0,
        'currency' => 'USD',
        'mcc' => 6012,
        'device_id' => $eventData['device_id'] ?? null,
        'ip' => $eventData['ip'] ?? null,
        'country' => $eventData['country'] ?? 'US',
        'cvv_match' => $eventData['cvv_match'] ?? 1,
        'avs_match' => $eventData['avs_match'] ?? 1,
        'userMedianAmount' => $eventData['userMedianAmount'] ?? 100,
        'binCountry' => $eventData['binCountry'] ?? 'US',
        'hourOfDay' => $eventData['hourOfDay'] ?? (int)date('G'),
        'velocity10m' => $eventData['velocity10m'] ?? 0,
        'velocity30m' => $eventData['velocity30m'] ?? 0,
        'isNewDevice' => $eventData['isNewDevice'] ?? 0
    ];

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
        error_log("AI fraud detection service error: HTTP $httpCode");
        return null;
    }
}
