<?php
header("Content-Type: application/json");
require 'db.php'; // Include database connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    // Validate input data
    if (!isset($data['eventType']) || !isset($data['eventData'])) {
        echo json_encode(["error" => "Invalid input"]);
        exit;
    }

    $eventType = $data['eventType'];
    $eventData = $data['eventData'];

    // Process the real-time event
    $result = processRealTimeEvent($eventType, $eventData);

    echo json_encode(["success" => true, "result" => $result]);
} else {
    echo json_encode(["error" => "Only POST requests are allowed"]);
}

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
            }
            break;

        case 'login':
            // Monitor login events
            if (isset($eventData['failedAttempts']) && $eventData['failedAttempts'] > 3) {
                $result['actions'][] = "Account lock recommended: Multiple failed login attempts";
                $result['alerts'][] = "Suspicious login activity detected";
            }
            break;

        case 'return':
            // Monitor return events
            if (isset($eventData['returnRate']) && $eventData['returnRate'] > 0.5) {
                $result['actions'][] = "Review user return pattern";
                $result['alerts'][] = "High return rate detected: " . ($eventData['returnRate'] * 100) . "%";
            }
            break;

        default:
            $result['actions'][] = "Unknown event type";
            break;
    }

    return $result;
}
