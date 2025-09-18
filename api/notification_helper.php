<?php
/**
 * Notification Helper Functions
 * Provides utility functions for sending in-app notifications and emails
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/email_helper.php';

class NotificationHelper {

    /**
     * Send a notification to a user
     */
    public static function sendNotification($userId, $message, $type = 'general', $metadata = [], $priority = 'normal', $senderId = null) {
        try {
            $pdo = pdo();

            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, sender_id, message, type, priority, metadata, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt->execute([
                $userId,
                $senderId,
                $message,
                $type,
                $priority,
                json_encode($metadata)
            ]);

            return $pdo->lastInsertId();
        } catch (Exception $e) {
            error_log("Failed to send notification: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send transaction notification
     */
    public static function sendTransactionNotification($userId, $transactionType, $amount, $description, $status = 'completed') {
        $message = self::formatTransactionMessage($transactionType, $amount, $description, $status);

        $metadata = [
            'transaction_type' => $transactionType,
            'amount' => $amount,
            'description' => $description,
            'status' => $status,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        return self::sendNotification($userId, $message, 'transaction', $metadata, 'normal');
    }

    /**
     * Send security alert notification
     */
    public static function sendSecurityAlert($userId, $alertType, $message, $severity = 'medium') {
        $metadata = [
            'alert_type' => $alertType,
            'severity' => $severity,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        $priority = ($severity === 'high' || $severity === 'critical') ? 'high' : 'normal';

        return self::sendNotification($userId, $message, 'security', $metadata, $priority);
    }

    /**
     * Send fraud alert notification
     */
    public static function sendFraudAlert($userId, $fraudType, $riskScore, $details = []) {
        $message = "Fraud Alert: Suspicious activity detected (Risk Score: " . number_format($riskScore * 100, 1) . "%)";

        $metadata = array_merge([
            'fraud_type' => $fraudType,
            'risk_score' => $riskScore,
            'timestamp' => date('Y-m-d H:i:s')
        ], $details);

        // Send in-app notification
        $notificationId = self::sendNotification($userId, $message, 'fraud_alert', $metadata, 'urgent');

        // Send email notification if user has email enabled
        if (self::shouldSendEmailNotification($userId, 'fraud_alert')) {
            $userEmail = self::getUserEmail($userId);
            if ($userEmail) {
                $emailData = [
                    'type' => $fraudType,
                    'risk_score' => $riskScore,
                    'details' => isset($details['description']) ? $details['description'] : 'Suspicious activity detected on your account'
                ];
                EmailHelper::sendFraudAlertEmail($userEmail, $emailData);
            }
        }

        return $notificationId;
    }

    /**
     * Send system notification
     */
    public static function sendSystemNotification($userId, $message, $category = 'general') {
        $metadata = [
            'category' => $category,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        return self::sendNotification($userId, $message, 'system', $metadata, 'normal');
    }

    /**
     * Send bulk notifications to multiple users
     */
    public static function sendBulkNotifications($userIds, $message, $type = 'general', $metadata = [], $priority = 'normal') {
        $results = [];

        foreach ($userIds as $userId) {
            $result = self::sendNotification($userId, $message, $type, $metadata, $priority);
            $results[$userId] = $result;
        }

        return $results;
    }

    /**
     * Get user's notification preferences
     */
    public static function getUserPreferences($userId) {
        try {
            $pdo = pdo();

            $stmt = $pdo->prepare("SELECT preferences FROM user_notification_preferences WHERE user_id = ?");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();

            if ($result) {
                return json_decode($result['preferences'], true);
            }

            // Return default preferences if none exist
            return [
                'transaction' => true,
                'security' => true,
                'fraud_alert' => true,
                'system' => true,
                'marketing' => false
            ];
        } catch (Exception $e) {
            error_log("Failed to get user preferences: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Check if user wants to receive notifications of a specific type
     */
    public static function shouldSendNotification($userId, $type) {
        $preferences = self::getUserPreferences($userId);
        return isset($preferences[$type]) ? $preferences[$type] : true;
    }

    /**
     * Check if user wants to receive email notifications of a specific type
     */
    public static function shouldSendEmailNotification($userId, $type) {
        $preferences = self::getUserPreferences($userId);
        $emailKey = $type . '_email';
        return isset($preferences[$emailKey]) ? $preferences[$emailKey] : true;
    }

    /**
     * Get user's email address
     */
    public static function getUserEmail($userId) {
        try {
            $pdo = pdo();

            $stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();

            return $result ? $result['email'] : null;
        } catch (Exception $e) {
            error_log("Failed to get user email: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Format transaction message
     */
    private static function formatTransactionMessage($transactionType, $amount, $description, $status) {
        $formattedAmount = '$' . number_format($amount, 2);

        switch ($transactionType) {
            case 'credit':
                return "Account credited with {$formattedAmount}. {$description}";
            case 'debit':
                return "Account debited {$formattedAmount}. {$description}";
            case 'transfer_sent':
                return "Transfer sent: {$formattedAmount} to {$description}";
            case 'transfer_received':
                return "Transfer received: {$formattedAmount} from {$description}";
            case 'payment':
                return "Payment made: {$formattedAmount} for {$description}";
            case 'refund':
                return "Refund received: {$formattedAmount} for {$description}";
            default:
                return "Transaction: {$formattedAmount} - {$description}";
        }
    }

    /**
     * Clean up old notifications (keep last 1000 per user)
     */
    public static function cleanupOldNotifications($userId = null) {
        try {
            $pdo = pdo();

            if ($userId) {
                // Clean up for specific user
                $stmt = $pdo->prepare("
                    DELETE n1 FROM notifications n1
                    INNER JOIN (
                        SELECT id FROM notifications
                        WHERE user_id = ?
                        ORDER BY created_at DESC
                        LIMIT 1000, 999999
                    ) n2 ON n1.id = n2.id
                ");
                $stmt->execute([$userId]);
            } else {
                // Clean up for all users
                $stmt = $pdo->prepare("
                    DELETE n1 FROM notifications n1
                    INNER JOIN (
                        SELECT id FROM notifications
                        ORDER BY user_id, created_at DESC
                    ) n2 ON n1.id = n2.id
                    WHERE n1.id NOT IN (
                        SELECT id FROM (
                            SELECT id, ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY created_at DESC) as rn
                            FROM notifications
                        ) ranked WHERE rn <= 1000
                    )
                ");
                $stmt->execute();
            }

            return true;
        } catch (Exception $e) {
            error_log("Failed to cleanup notifications: " . $e->getMessage());
            return false;
        }
    }
}
