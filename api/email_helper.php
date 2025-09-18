<?php
/**
 * Email Helper Functions
 * Provides utility functions for sending emails
 */

class EmailHelper {

    private static $smtpConfig = [
        'host' => 'smtp.gmail.com', // Default SMTP host
        'port' => 587,
        'username' => '', // To be configured
        'password' => '', // To be configured
        'encryption' => 'tls',
        'from_email' => 'noreply@fraudguard.com',
        'from_name' => 'AI Fraud Detection System'
    ];

    /**
     * Configure SMTP settings
     */
    public static function configureSMTP($config) {
        self::$smtpConfig = array_merge(self::$smtpConfig, $config);
    }

    /**
     * Send an email
     */
    public static function sendEmail($to, $subject, $message, $isHtml = true, $attachments = []) {
        try {
            // For development/demo purposes, we'll log the email instead of sending
            // In production, replace this with actual SMTP sending

            $emailData = [
                'to' => $to,
                'subject' => $subject,
                'message' => $message,
                'is_html' => $isHtml,
                'timestamp' => date('Y-m-d H:i:s'),
                'attachments' => $attachments
            ];

            // Log email for development
            error_log("EMAIL TO SEND: " . json_encode($emailData));

            // In production, uncomment the following lines and configure SMTP
            /*
            $headers = self::buildHeaders($isHtml);
            $message = self::prepareMessage($message, $isHtml);

            if (!mail($to, $subject, $message, $headers)) {
                throw new Exception("Failed to send email");
            }
            */

            return true;
        } catch (Exception $e) {
            error_log("Email sending failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send order confirmation email
     */
    public static function sendOrderConfirmationEmail($userEmail, $orderData) {
        $subject = "Order Confirmation - Order #" . ($orderData['order_id'] ?? 'N/A');

        $message = self::buildOrderConfirmationHtml($orderData);

        return self::sendEmail($userEmail, $subject, $message, true);
    }

    /**
     * Send fraud alert email
     */
    public static function sendFraudAlertEmail($userEmail, $alertData) {
        $subject = "Security Alert - Suspicious Activity Detected";

        $message = self::buildFraudAlertHtml($alertData);

        return self::sendEmail($userEmail, $subject, $message, true);
    }

    /**
     * Send transaction alert email
     */
    public static function sendTransactionAlertEmail($userEmail, $transactionData) {
        $subject = "Transaction Alert - " . ucfirst($transactionData['type'] ?? 'Transaction');

        $message = self::buildTransactionAlertHtml($transactionData);

        return self::sendEmail($userEmail, $subject, $message, true);
    }

    /**
     * Send security alert email
     */
    public static function sendSecurityAlertEmail($userEmail, $alertData) {
        $subject = "Security Alert - " . ($alertData['type'] ?? 'Security Issue');

        $message = self::buildSecurityAlertHtml($alertData);

        return self::sendEmail($userEmail, $subject, $message, true);
    }

    /**
     * Build order confirmation HTML
     */
    private static function buildOrderConfirmationHtml($orderData) {
        $html = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Order Confirmation</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 20px; border-radius: 0 0 8px 8px; }
                .order-details { background: white; padding: 15px; margin: 15px 0; border-radius: 5px; border-left: 4px solid #667eea; }
                .total { font-size: 18px; font-weight: bold; color: #667eea; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Order Confirmation</h1>
                    <p>Thank you for your order!</p>
                </div>
                <div class='content'>
                    <h2>Order Details</h2>
                    <div class='order-details'>
                        <p><strong>Order ID:</strong> #" . ($orderData['order_id'] ?? 'N/A') . "</p>
                        <p><strong>Date:</strong> " . date('F j, Y \a\t g:i A') . "</p>
                        <p><strong>Total Amount:</strong> <span class='total'>$" . number_format($orderData['total_amount'] ?? 0, 2) . "</span></p>
                    </div>

                    <h3>Items Ordered:</h3>
                    <div class='order-details'>
                        " . self::buildOrderItemsHtml($orderData['items'] ?? []) . "
                    </div>

                    <p>If you have any questions about your order, please contact our support team.</p>

                    <div class='footer'>
                        <p>This is an automated message from AI Fraud Detection System</p>
                        <p>Please do not reply to this email</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";

        return $html;
    }

    /**
     * Build fraud alert HTML
     */
    private static function buildFraudAlertHtml($alertData) {
        $html = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Fraud Alert</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 20px; border-radius: 0 0 8px 8px; }
                .alert-details { background: white; padding: 15px; margin: 15px 0; border-radius: 5px; border-left: 4px solid #dc2626; }
                .risk-score { font-size: 18px; font-weight: bold; color: #dc2626; }
                .warning { background: #fef2f2; border: 1px solid #fecaca; padding: 10px; border-radius: 5px; margin: 15px 0; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🚨 Fraud Alert</h1>
                    <p>Suspicious Activity Detected</p>
                </div>
                <div class='content'>
                    <div class='warning'>
                        <strong>Warning:</strong> Our AI system has detected potentially suspicious activity on your account.
                    </div>

                    <div class='alert-details'>
                        <p><strong>Alert Type:</strong> " . ucfirst($alertData['type'] ?? 'Unknown') . "</p>
                        <p><strong>Risk Score:</strong> <span class='risk-score'>" . number_format(($alertData['risk_score'] ?? 0) * 100, 1) . "%</span></p>
                        <p><strong>Time Detected:</strong> " . date('F j, Y \a\t g:i A') . "</p>
                        " . (isset($alertData['details']) ? "<p><strong>Details:</strong> " . $alertData['details'] . "</p>" : "") . "
                    </div>

                    <h3>Recommended Actions:</h3>
                    <ul>
                        <li>Review your recent transactions</li>
                        <li>Verify any unrecognized activity</li>
                        <li>Change your password if suspicious</li>
                        <li>Contact support if you need assistance</li>
                    </ul>

                    <p>If this activity was legitimate, you can safely ignore this alert.</p>

                    <div class='footer'>
                        <p>This is an automated security alert from AI Fraud Detection System</p>
                        <p>For support, please contact our security team</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";

        return $html;
    }

    /**
     * Build transaction alert HTML
     */
    private static function buildTransactionAlertHtml($transactionData) {
        $html = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Transaction Alert</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #16a34a 0%, #15803d 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 20px; border-radius: 0 0 8px 8px; }
                .transaction-details { background: white; padding: 15px; margin: 15px 0; border-radius: 5px; border-left: 4px solid #16a34a; }
                .amount { font-size: 18px; font-weight: bold; color: #16a34a; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>💳 Transaction Alert</h1>
                    <p>Account Activity Notification</p>
                </div>
                <div class='content'>
                    <div class='transaction-details'>
                        <p><strong>Type:</strong> " . ucfirst($transactionData['type'] ?? 'Transaction') . "</p>
                        <p><strong>Amount:</strong> <span class='amount'>$" . number_format($transactionData['amount'] ?? 0, 2) . "</span></p>
                        <p><strong>Description:</strong> " . ($transactionData['description'] ?? 'N/A') . "</p>
                        <p><strong>Date & Time:</strong> " . date('F j, Y \a\t g:i A') . "</p>
                    </div>

                    <p>This is a notification of recent activity on your account.</p>
                    <p>If you did not authorize this transaction, please contact us immediately.</p>

                    <div class='footer'>
                        <p>This is an automated message from AI Fraud Detection System</p>
                        <p>Please do not reply to this email</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";

        return $html;
    }

    /**
     * Build security alert HTML
     */
    private static function buildSecurityAlertHtml($alertData) {
        $html = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Security Alert</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 20px; border-radius: 0 0 8px 8px; }
                .alert-details { background: white; padding: 15px; margin: 15px 0; border-radius: 5px; border-left: 4px solid #f59e0b; }
                .warning { background: #fffbeb; border: 1px solid #fed7aa; padding: 10px; border-radius: 5px; margin: 15px 0; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔒 Security Alert</h1>
                    <p>Account Security Notification</p>
                </div>
                <div class='content'>
                    <div class='warning'>
                        <strong>Security Notice:</strong> " . ($alertData['message'] ?? 'A security event has been detected on your account.') . "
                    </div>

                    <div class='alert-details'>
                        <p><strong>Alert Type:</strong> " . ucfirst($alertData['type'] ?? 'Security') . "</p>
                        <p><strong>Severity:</strong> " . ucfirst($alertData['severity'] ?? 'Medium') . "</p>
                        <p><strong>Time Detected:</strong> " . date('F j, Y \a\t g:i A') . "</p>
                    </div>

                    <h3>Security Recommendations:</h3>
                    <ul>
                        <li>Review your account activity</li>
                        <li>Change your password regularly</li>
                        <li>Enable two-factor authentication</li>
                        <li>Monitor your account closely</li>
                    </ul>

                    <div class='footer'>
                        <p>This is an automated security alert from AI Fraud Detection System</p>
                        <p>For support, please contact our security team</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";

        return $html;
    }

    /**
     * Build order items HTML
     */
    private static function buildOrderItemsHtml($items) {
        if (empty($items)) {
            return "<p>No items found</p>";
        }

        $html = "<ul>";
        foreach ($items as $item) {
            $html .= "<li>" . ($item['name'] ?? 'Unknown Item') . " - $" . number_format($item['price'] ?? 0, 2) . " x " . ($item['quantity'] ?? 1) . "</li>";
        }
        $html .= "</ul>";

        return $html;
    }

    /**
     * Build email headers
     */
    private static function buildHeaders($isHtml = true) {
        $headers = [
            'MIME-Version: 1.0',
            'From: ' . self::$smtpConfig['from_name'] . ' <' . self::$smtpConfig['from_email'] . '>',
            'Reply-To: ' . self::$smtpConfig['from_email'],
            'X-Mailer: PHP/' . phpversion()
        ];

        if ($isHtml) {
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
        } else {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        }

        return implode("\r\n", $headers);
    }

    /**
     * Prepare message content
     */
    private static function prepareMessage($message, $isHtml = true) {
        if ($isHtml) {
            return $message;
        }

        // Convert HTML to plain text for non-HTML emails
        return strip_tags($message);
    }
}
