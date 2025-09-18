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
if (!isset($data['userId']) || !isset($data['behaviorData'])) {
    respond(400, ["error" => "Invalid input"]);
}

$userId = $data['userId'];
$behaviorData = $data['behaviorData'];

// Analyze user behavior
$analysisResult = analyzeUserBehavior($userId, $behaviorData);

respond(200, ["success" => true, "analysis" => $analysisResult]);

function analyzeUserBehavior($userId, $behaviorData) {
    $analysis = [
        "userId" => $userId,
        "timestamp" => date('Y-m-d H:i:s'),
        "riskScore" => 0.0,
        "anomalies" => [],
        "recommendations" => [],
        "behaviorProfile" => []
    ];

    try {
        $pdo = pdo();

        // Get user's historical behavior data
        $historicalData = getUserHistoricalBehavior($pdo, $userId);

        // Analyze login patterns
        $loginAnalysis = analyzeLoginPatterns($behaviorData, $historicalData);
        $analysis['riskScore'] += $loginAnalysis['riskScore'];
        $analysis['anomalies'] = array_merge($analysis['anomalies'], $loginAnalysis['anomalies']);
        $analysis['recommendations'] = array_merge($analysis['recommendations'], $loginAnalysis['recommendations']);
        $analysis['behaviorProfile']['login_patterns'] = $loginAnalysis['patterns'];

        // Analyze transaction patterns
        $transactionAnalysis = analyzeTransactionPatterns($behaviorData, $historicalData);
        $analysis['riskScore'] += $transactionAnalysis['riskScore'];
        $analysis['anomalies'] = array_merge($analysis['anomalies'], $transactionAnalysis['anomalies']);
        $analysis['recommendations'] = array_merge($analysis['recommendations'], $transactionAnalysis['recommendations']);
        $analysis['behaviorProfile']['transaction_patterns'] = $transactionAnalysis['patterns'];

        // Analyze device and location patterns
        $deviceAnalysis = analyzeDeviceLocationPatterns($behaviorData, $historicalData);
        $analysis['riskScore'] += $deviceAnalysis['riskScore'];
        $analysis['anomalies'] = array_merge($analysis['anomalies'], $deviceAnalysis['anomalies']);
        $analysis['recommendations'] = array_merge($analysis['recommendations'], $deviceAnalysis['recommendations']);
        $analysis['behaviorProfile']['device_location'] = $deviceAnalysis['patterns'];

        // Analyze browsing and interaction patterns
        $interactionAnalysis = analyzeInteractionPatterns($behaviorData, $historicalData);
        $analysis['riskScore'] += $interactionAnalysis['riskScore'];
        $analysis['anomalies'] = array_merge($analysis['anomalies'], $interactionAnalysis['anomalies']);
        $analysis['recommendations'] = array_merge($analysis['recommendations'], $interactionAnalysis['recommendations']);
        $analysis['behaviorProfile']['interaction_patterns'] = $interactionAnalysis['patterns'];

        // Calculate overall risk level
        $analysis['riskLevel'] = calculateRiskLevel($analysis['riskScore']);

        // Store analysis result for future reference
        storeBehaviorAnalysis($pdo, $userId, $analysis);

        // Send notifications for high-risk behaviors
        if ($analysis['riskScore'] > 0.7) {
            NotificationHelper::sendSecurityAlert(
                $userId,
                'behavioral_anomaly',
                'Unusual behavior patterns detected',
                'high'
            );
        }

        // Normalize risk score to 0-1 range
        $analysis['riskScore'] = min(1.0, max(0.0, $analysis['riskScore']));

    } catch (Exception $e) {
        error_log("Behavioral analysis error: " . $e->getMessage());
        $analysis['error'] = "Analysis failed: " . $e->getMessage();
    }

    return $analysis;
}

function getUserHistoricalBehavior($pdo, $userId) {
    $historical = [
        'login_times' => [],
        'transaction_amounts' => [],
        'locations' => [],
        'devices' => [],
        'session_durations' => []
    ];

    try {
        // Get recent login history
        $stmt = $pdo->prepare("
            SELECT login_time, ip_address, device_info
            FROM user_sessions
            WHERE user_id = ? AND login_time > DATE_SUB(NOW(), INTERVAL 30 DAY)
            ORDER BY login_time DESC
            LIMIT 50
        ");
        $stmt->execute([$userId]);
        $historical['login_times'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get recent transaction history
        $stmt = $pdo->prepare("
            SELECT amount, transaction_type, created_at
            FROM bank_transactions bt
            JOIN virtual_bank_accounts vba ON bt.account_id = vba.id
            WHERE vba.user_id = ? AND bt.created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
            ORDER BY created_at DESC
            LIMIT 50
        ");
        $stmt->execute([$userId]);
        $historical['transaction_amounts'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        error_log("Error fetching historical data: " . $e->getMessage());
    }

    return $historical;
}

function analyzeLoginPatterns($behaviorData, $historicalData) {
    $analysis = [
        'riskScore' => 0.0,
        'anomalies' => [],
        'recommendations' => [],
        'patterns' => []
    ];

    if (isset($behaviorData['loginTime'])) {
        $loginHour = (int)date('H', strtotime($behaviorData['loginTime']));
        $analysis['patterns']['login_hour'] = $loginHour;

        // Check for unusual login times
        if ($loginHour < 6 || $loginHour > 22) {
            $analysis['riskScore'] += 0.15;
            $analysis['anomalies'][] = "Unusual login time: " . date('g:i A', strtotime($behaviorData['loginTime']));
            $analysis['recommendations'][] = "Verify user identity for off-hours login";
        }

        // Compare with historical login times
        $historicalHours = array_map(function($login) {
            return (int)date('H', strtotime($login['login_time']));
        }, $historicalData['login_times']);

        if (!empty($historicalHours)) {
            $avgHistoricalHour = array_sum($historicalHours) / count($historicalHours);
            $deviation = abs($loginHour - $avgHistoricalHour);

            if ($deviation > 6) { // More than 6 hours deviation
                $analysis['riskScore'] += 0.2;
                $analysis['anomalies'][] = "Login time deviates significantly from usual pattern";
                $analysis['recommendations'][] = "Additional verification required";
            }
        }
    }

    // Check for rapid successive logins
    if (isset($behaviorData['loginAttempts']) && $behaviorData['loginAttempts'] > 3) {
        $analysis['riskScore'] += 0.25;
        $analysis['anomalies'][] = "Multiple login attempts in short period: " . $behaviorData['loginAttempts'];
        $analysis['recommendations'][] = "Implement progressive delays or temporary lockout";
    }

    return $analysis;
}

function analyzeTransactionPatterns($behaviorData, $historicalData) {
    $analysis = [
        'riskScore' => 0.0,
        'anomalies' => [],
        'recommendations' => [],
        'patterns' => []
    ];

    if (isset($behaviorData['transactionAmount'])) {
        $amount = $behaviorData['transactionAmount'];
        $analysis['patterns']['transaction_amount'] = $amount;

        // Compare with historical transaction amounts
        $historicalAmounts = array_column($historicalData['transaction_amounts'], 'amount');

        if (!empty($historicalAmounts)) {
            $avgAmount = array_sum($historicalAmounts) / count($historicalAmounts);
            $maxAmount = max($historicalAmounts);

            // Check for unusually large transaction
            if ($amount > $avgAmount * 3) {
                $analysis['riskScore'] += 0.3;
                $analysis['anomalies'][] = "Transaction amount significantly higher than usual";
                $analysis['recommendations'][] = "Verify transaction legitimacy";
            }

            // Check for round number transactions (potential fraud indicator)
            if ($amount % 1000 === 0 && $amount > 5000) {
                $analysis['riskScore'] += 0.1;
                $analysis['anomalies'][] = "Round number transaction detected";
                $analysis['recommendations'][] = "Review transaction for suspicious patterns";
            }
        }
    }

    // Check for rapid transaction frequency
    if (isset($behaviorData['transactionCount']) && $behaviorData['transactionCount'] > 5) {
        $analysis['riskScore'] += 0.2;
        $analysis['anomalies'][] = "High transaction frequency detected";
        $analysis['recommendations'][] = "Monitor for potential account takeover";
    }

    return $analysis;
}

function analyzeDeviceLocationPatterns($behaviorData, $historicalData) {
    $analysis = [
        'riskScore' => 0.0,
        'anomalies' => [],
        'recommendations' => [],
        'patterns' => []
    ];

    // Check for new device
    if (isset($behaviorData['isNewDevice']) && $behaviorData['isNewDevice']) {
        $analysis['riskScore'] += 0.25;
        $analysis['anomalies'][] = "New device detected";
        $analysis['recommendations'][] = "Verify device legitimacy";
        $analysis['patterns']['new_device'] = true;
    }

    // Check for location changes
    if (isset($behaviorData['currentLocation']) && isset($behaviorData['previousLocation'])) {
        if ($behaviorData['currentLocation'] !== $behaviorData['previousLocation']) {
            $analysis['riskScore'] += 0.2;
            $analysis['anomalies'][] = "Location change detected: " . $behaviorData['previousLocation'] . " → " . $behaviorData['currentLocation'];
            $analysis['recommendations'][] = "Verify location change legitimacy";
            $analysis['patterns']['location_change'] = true;
        }
    }

    // Check for unusual IP address patterns
    if (isset($behaviorData['ipAddress'])) {
        $analysis['patterns']['ip_address'] = $behaviorData['ipAddress'];

        // Check if IP is from high-risk country (simplified example)
        $highRiskCountries = ['RU', 'CN', 'IN', 'BR']; // Example high-risk countries
        if (isset($behaviorData['countryCode']) && in_array($behaviorData['countryCode'], $highRiskCountries)) {
            $analysis['riskScore'] += 0.15;
            $analysis['anomalies'][] = "Login from high-risk country: " . $behaviorData['countryCode'];
            $analysis['recommendations'][] = "Enhanced verification required";
        }
    }

    return $analysis;
}

function analyzeInteractionPatterns($behaviorData, $historicalData) {
    $analysis = [
        'riskScore' => 0.0,
        'anomalies' => [],
        'recommendations' => [],
        'patterns' => []
    ];

    // Check for rapid successive actions
    if (isset($behaviorData['actionCount']) && $behaviorData['actionCount'] > 10) {
        $analysis['riskScore'] += 0.2;
        $analysis['anomalies'][] = "High number of actions in short period: " . $behaviorData['actionCount'];
        $analysis['recommendations'][] = "Monitor user activity closely";
    }

    // Check for unusual browsing patterns
    if (isset($behaviorData['pageViews']) && $behaviorData['pageViews'] > 20) {
        $analysis['riskScore'] += 0.1;
        $analysis['anomalies'][] = "Unusually high page view count";
        $analysis['recommendations'][] = "Check for automated browsing";
    }

    // Check for session duration anomalies
    if (isset($behaviorData['sessionDuration'])) {
        $duration = $behaviorData['sessionDuration'];
        $analysis['patterns']['session_duration'] = $duration;

        if ($duration < 30) { // Very short session
            $analysis['riskScore'] += 0.1;
            $analysis['anomalies'][] = "Very short session duration";
            $analysis['recommendations'][] = "Monitor for suspicious activity";
        }
    }

    return $analysis;
}

function calculateRiskLevel($riskScore) {
    if ($riskScore >= 0.8) return 'critical';
    if ($riskScore >= 0.6) return 'high';
    if ($riskScore >= 0.4) return 'medium';
    if ($riskScore >= 0.2) return 'low';
    return 'minimal';
}

function storeBehaviorAnalysis($pdo, $userId, $analysis) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO behavioral_analysis (user_id, analysis_data, risk_score, risk_level, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $userId,
            json_encode($analysis),
            $analysis['riskScore'],
            $analysis['riskLevel']
        ]);
    } catch (Exception $e) {
        error_log("Failed to store behavioral analysis: " . $e->getMessage());
    }
}
