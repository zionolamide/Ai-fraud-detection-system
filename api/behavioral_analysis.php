<?php
header("Content-Type: application/json");
require 'db.php'; // Include database connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    // Validate input data
    if (!isset($data['userId']) || !isset($data['behaviorData'])) {
        echo json_encode(["error" => "Invalid input"]);
        exit;
    }

    $userId = $data['userId'];
    $behaviorData = $data['behaviorData'];

    // Analyze user behavior
    $analysisResult = analyzeUserBehavior($userId, $behaviorData);

    echo json_encode(["success" => true, "analysis" => $analysisResult]);
} else {
    echo json_encode(["error" => "Only POST requests are allowed"]);
}

function analyzeUserBehavior($userId, $behaviorData) {
    // Example behavioral analysis logic
    $analysis = [
        "userId" => $userId,
        "timestamp" => date('Y-m-d H:i:s'),
        "riskScore" => 0,
        "anomalies" => [],
        "recommendations" => []
    ];

    // Check for unusual login times
    if (isset($behaviorData['loginTime'])) {
        $loginHour = date('H', strtotime($behaviorData['loginTime']));
        if ($loginHour < 6 || $loginHour > 22) {
            $analysis['riskScore'] += 0.2;
            $analysis['anomalies'][] = "Unusual login time: " . $behaviorData['loginTime'];
            $analysis['recommendations'][] = "Verify user identity";
        }
    }

    // Check for rapid successive actions
    if (isset($behaviorData['actionCount']) && $behaviorData['actionCount'] > 10) {
        $analysis['riskScore'] += 0.3;
        $analysis['anomalies'][] = "High number of actions in short period: " . $behaviorData['actionCount'];
        $analysis['recommendations'][] = "Monitor user activity";
    }

    // Check for geographic anomalies
    if (isset($behaviorData['location']) && isset($behaviorData['previousLocation'])) {
        if ($behaviorData['location'] !== $behaviorData['previousLocation']) {
            $analysis['riskScore'] += 0.4;
            $analysis['anomalies'][] = "Location change detected: " . $behaviorData['previousLocation'] . " to " . $behaviorData['location'];
            $analysis['recommendations'][] = "Verify location change";
        }
    }

    // Normalize risk score to 0-1 range
    $analysis['riskScore'] = min(1.0, $analysis['riskScore']);

    return $analysis;
}
