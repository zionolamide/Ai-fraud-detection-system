<?php
// Script to populate database with realistic data for fraud detection testing
require 'api/db.php';

echo "Starting data population for fraud detection testing...\n";

// Function to call AI service for scoring
function callAIService($endpoint, $data) {
    $url = "http://127.0.0.1:8000" . $endpoint;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        return json_decode($response, true);
    } else {
        return null;
    }
}

try {
    // 1. Create sample users including admin
    echo "Creating sample users...\n";

    $users = [
        ['email' => 'admin@fraudguard.com', 'password' => 'admin123', 'first' => 'System', 'last' => 'Administrator', 'phone' => '+1000000000', 'type' => 'admin'],
        ['email' => 'legit_user@example.com', 'password' => 'password123', 'first' => 'John', 'last' => 'Doe', 'phone' => '+1234567890', 'type' => 'user'],
        ['email' => 'fraud_user@example.com', 'password' => 'password123', 'first' => 'Jane', 'last' => 'Smith', 'phone' => '+1987654321', 'type' => 'user'],
        ['email' => 'suspicious_user@example.com', 'password' => 'password123', 'first' => 'Bob', 'last' => 'Johnson', 'phone' => '+1122334455', 'type' => 'user'],
    ];

    $userIds = [];
    foreach ($users as $user) {
        $userIds[] = createUser($user['email'], $user['password'], $user['first'], $user['last'], $user['phone'], $user['type'] ?? 'user');
    }

    echo "Admin user created: admin@fraudguard.com / admin123\n";
    echo "Regular users: legit_user@example.com, fraud_user@example.com, suspicious_user@example.com (all password: password123)\n";

    // 2. Create bank accounts
    echo "Creating bank accounts...\n";
    $accountNumbers = [];
    foreach ($userIds as $userId) {
        $accountNumbers[] = createBankAccount($userId, 'checking');
    }

    // 3. Insert legitimate transactions (low risk)
    echo "Inserting legitimate transactions...\n";
    $legitTransactions = [
        ['userId' => $userIds[0], 'amount' => 25.99, 'mcc' => 5411, 'ip' => '192.168.1.100', 'country' => 'US', 'cvv' => 1, 'avs' => 1, 'hour' => 14],
        ['userId' => $userIds[0], 'amount' => 15.50, 'mcc' => 5812, 'ip' => '192.168.1.100', 'country' => 'US', 'cvv' => 1, 'avs' => 1, 'hour' => 10],
        ['userId' => $userIds[1], 'amount' => 89.99, 'mcc' => 5732, 'ip' => '10.0.0.50', 'country' => 'US', 'cvv' => 1, 'avs' => 1, 'hour' => 16],
    ];

    foreach ($legitTransactions as $txn) {
        $deviceId = ensureDevice($txn['userId'], 'device_' . $txn['userId'], 'Mozilla/5.0');
        $txnId = insertTransaction($txn['userId'], $txn['amount'], 'USD', $txn['mcc'], $deviceId, $txn['ip'], $txn['country'], $txn['cvv'], $txn['avs']);

        // Score with AI service
        $aiData = [
            'amount' => $txn['amount'],
            'userMedianAmount' => 50.0,
            'velocity10m' => 0,
            'velocity30m' => 0,
            'binCountry' => 'US',
            'country' => $txn['country'],
            'cvvMatch' => $txn['cvv'],
            'avsMatch' => $txn['avs'],
            'hourOfDay' => $txn['hour'],
            'isNewDevice' => 0,
            'mcc' => $txn['mcc']
        ];

        $aiResult = callAIService('/score/transaction', $aiData);
        if ($aiResult) {
            insertRiskScore('transaction', $txnId, 'cc', $aiResult['score'], $aiResult['recommendedAction'], $aiResult['topFactors']);
        }
    }

    // 4. Insert fraudulent transactions (high risk)
    echo "Inserting fraudulent transactions...\n";
    $fraudTransactions = [
        // High amount, geo mismatch, CVV fail, night time
        ['userId' => $userIds[1], 'amount' => 5000.00, 'mcc' => 7995, 'ip' => '203.0.113.1', 'country' => 'RU', 'cvv' => 0, 'avs' => 0, 'hour' => 3, 'binCountry' => 'US'],
        // Velocity high, new device
        ['userId' => $userIds[1], 'amount' => 150.00, 'mcc' => 4812, 'ip' => '203.0.113.2', 'country' => 'CN', 'cvv' => 1, 'avs' => 0, 'hour' => 2, 'binCountry' => 'US'],
        // MCC risk, large amount
        ['userId' => $userIds[2], 'amount' => 2500.00, 'mcc' => 5122, 'ip' => '198.51.100.1', 'country' => 'BR', 'cvv' => 0, 'avs' => 1, 'hour' => 1, 'binCountry' => 'US'],
    ];

    foreach ($fraudTransactions as $txn) {
        $deviceId = ensureDevice($txn['userId'], 'fraud_device_' . rand(1000,9999), 'Suspicious Browser/1.0');
        $txnId = insertTransaction($txn['userId'], $txn['amount'], 'USD', $txn['mcc'], $deviceId, $txn['ip'], $txn['country'], $txn['cvv'], $txn['avs']);

        // Score with AI service
        $aiData = [
            'amount' => $txn['amount'],
            'userMedianAmount' => 50.0,
            'velocity10m' => 5, // High velocity
            'velocity30m' => 10,
            'binCountry' => $txn['binCountry'],
            'country' => $txn['country'],
            'cvvMatch' => $txn['cvv'],
            'avsMatch' => $txn['avs'],
            'hourOfDay' => $txn['hour'],
            'isNewDevice' => 1,
            'mcc' => $txn['mcc']
        ];

        $aiResult = callAIService('/score/transaction', $aiData);
        if ($aiResult) {
            $riskId = insertRiskScore('transaction', $txnId, 'cc', $aiResult['score'], $aiResult['recommendedAction'], $aiResult['topFactors']);

            // Create alert for high-risk transactions
            if ($aiResult['score'] > 0.7) {
                $alertMessage = "High-risk transaction detected: $" . $txn['amount'] . " from " . $txn['country'];
                pdo()->prepare('INSERT INTO alerts (risk_score_id, message, severity) VALUES (?,?,?)')
                     ->execute([$riskId, $alertMessage, 'high']);
            }
        }
    }

    // 5. Insert failed login attempts
    echo "Inserting failed login attempts...\n";
    $pdo = pdo();
    for ($i = 0; $i < 5; $i++) {
        $pdo->prepare('INSERT INTO login_attempts (user_id, device_id, ip, country, success, failure_reason) VALUES (?,?,?,?,?,?)')
            ->execute([$userIds[1], null, '203.0.113.' . $i, 'RU', 0, 'Invalid password']);
    }

    // 6. Insert suspicious returns
    echo "Inserting suspicious returns...\n";
    $suspiciousReturns = [
        ['userId' => $userIds[1], 'txnId' => 1, 'reason' => 'Item never arrived but tracking shows delivered. This is fake and damaged.'],
        ['userId' => $userIds[2], 'txnId' => 2, 'reason' => 'Product is defective and broken. Never received the item.'],
    ];

    foreach ($suspiciousReturns as $ret) {
        $returnId = insertReturn($ret['userId'], $ret['txnId'], $ret['reason'], 0);

        // Score return
        $aiData = [
            'reasonText' => $ret['reason'],
            'userReturnRate' => 0.8, // High return rate
            'itemCategoryRisk' => 0.9,
            'daysSincePurchase' => 2, // Quick return
            'imageMatchScore' => 0.2, // Low image match
        ];

        $aiResult = callAIService('/score/return', $aiData);
        if ($aiResult) {
            $riskId = insertRiskScore('return', $returnId, 'return', $aiResult['score'], $aiResult['recommendedAction'], $aiResult['topFactors']);

            if ($aiResult['score'] > 0.7) {
                $alertMessage = "Suspicious return request detected";
                pdo()->prepare('INSERT INTO alerts (risk_score_id, message, severity) VALUES (?,?,?)')
                     ->execute([$riskId, $alertMessage, 'med']);
            }
        }
    }

    // 7. Insert some audit logs
    echo "Inserting audit logs...\n";
    $auditLogs = [
        ['userId' => $userIds[1], 'action' => 'login_failed', 'desc' => 'Multiple failed login attempts from suspicious IP', 'ip' => '203.0.113.1'],
        ['userId' => $userIds[1], 'action' => 'transaction_high_risk', 'desc' => 'High-value transaction from different country', 'ip' => '203.0.113.1'],
    ];

    foreach ($auditLogs as $log) {
        $pdo->prepare('INSERT INTO audit_log (user_id, action, description, ip_address) VALUES (?,?,?,?)')
            ->execute([$log['userId'], $log['action'], $log['desc'], $log['ip']]);
    }

    echo "Data population completed successfully!\n";
    echo "You can now test the fraud detection features.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
