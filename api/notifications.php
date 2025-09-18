<?php
header("Content-Type: application/json");
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

// Enable CORS for development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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

// Check if user is logged in for protected operations
function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        respond(401, ["success" => false, "error" => "Authentication required"]);
    }
    return $_SESSION['user_id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Fetch notifications for a user
    $userId = isset($_GET['user_id']) ? $_GET['user_id'] : requireAuth();
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $type = isset($_GET['type']) ? $_GET['type'] : null;
    $unreadOnly = isset($_GET['unread_only']) ? filter_var($_GET['unread_only'], FILTER_VALIDATE_BOOLEAN) : false;

    try {
        $pdo = pdo();

        // Build query
        $whereConditions = ["n.user_id = ?"];
        $params = [$userId];

        if ($type) {
            $whereConditions[] = "n.type = ?";
            $params[] = $type;
        }

        if ($unreadOnly) {
            $whereConditions[] = "n.is_read = FALSE";
        }

        $whereClause = implode(" AND ", $whereConditions);

        // Get notifications with user info
        $stmt = $pdo->prepare("
            SELECT n.id, n.message, n.type, n.is_read, n.created_at, n.metadata,
                   u.name as sender_name
            FROM notifications n
            LEFT JOIN users u ON n.sender_id = u.id
            WHERE $whereClause
            ORDER BY n.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $params[] = $limit;
        $params[] = $offset;
        $stmt->execute($params);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total count for pagination
        $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM notifications n WHERE $whereClause");
        array_pop($params); // Remove limit
        array_pop($params); // Remove offset
        $countStmt->execute($params);
        $totalCount = $countStmt->fetch()['total'];

        // Get unread count
        $unreadStmt = $pdo->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = FALSE");
        $unreadStmt->execute([$userId]);
        $unreadCount = $unreadStmt->fetch()['unread'];

        // Format notifications
        foreach ($notifications as &$notification) {
            $notification['metadata'] = json_decode($notification['metadata'] ?? '{}', true);
            $notification['created_at_formatted'] = date('M j, Y g:i A', strtotime($notification['created_at']));
        }

        respond(200, [
            "success" => true,
            "notifications" => $notifications,
            "pagination" => [
                "total" => $totalCount,
                "limit" => $limit,
                "offset" => $offset,
                "has_more" => ($offset + $limit) < $totalCount
            ],
            "unread_count" => $unreadCount
        ]);

    } catch (Exception $e) {
        error_log("Notifications fetch error: " . $e->getMessage());
        respond(500, ["success" => false, "error" => "Failed to fetch notifications"]);
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = requireAuth();
    $data = json_decode(file_get_contents("php://input"), true);

    // Validate input data
    if (!isset($data['message'])) {
        respond(400, ["success" => false, "error" => "Message is required"]);
    }

    $message = trim($data['message']);
    $type = $data['type'] ?? 'general';
    $targetUserId = $data['target_user_id'] ?? $userId; // Allow sending to other users if admin
    $metadata = $data['metadata'] ?? [];
    $priority = $data['priority'] ?? 'normal';

    // Validate notification type
    $validTypes = ['general', 'transaction', 'security', 'fraud_alert', 'system', 'marketing'];
    if (!in_array($type, $validTypes)) {
        respond(400, ["success" => false, "error" => "Invalid notification type"]);
    }

    // Check permissions for sending to other users
    if ($targetUserId !== $userId && !isset($_SESSION['is_admin'])) {
        respond(403, ["success" => false, "error" => "Insufficient permissions"]);
    }

    try {
        $pdo = pdo();

        // Insert notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, sender_id, message, type, priority, metadata, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $targetUserId,
            $userId,
            $message,
            $type,
            $priority,
            json_encode($metadata)
        ]);

        $notificationId = $pdo->lastInsertId();

        // Log notification creation
        logSecurityEvent('notification_created', "Notification type: $type sent to user $targetUserId", $userId);

        respond(201, [
            "success" => true,
            "message" => "Notification created successfully",
            "notification_id" => $notificationId
        ]);

    } catch (Exception $e) {
        error_log("Notification creation error: " . $e->getMessage());
        respond(500, ["success" => false, "error" => "Failed to create notification"]);
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $userId = requireAuth();
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['action'])) {
        respond(400, ["success" => false, "error" => "Action is required"]);
    }

    $action = $data['action'];

    try {
        $pdo = pdo();

        if ($action === 'mark_read') {
            if (!isset($data['notification_ids'])) {
                respond(400, ["success" => false, "error" => "Notification IDs are required"]);
            }

            $notificationIds = $data['notification_ids'];
            if (!is_array($notificationIds)) {
                $notificationIds = [$notificationIds];
            }

            // Verify ownership
            $placeholders = str_repeat('?,', count($notificationIds) - 1) . '?';
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id IN ($placeholders) AND user_id = ?");
            $params = array_merge($notificationIds, [$userId]);
            $stmt->execute($params);

            respond(200, [
                "success" => true,
                "message" => "Notifications marked as read",
                "updated_count" => $stmt->rowCount()
            ]);

        } elseif ($action === 'mark_all_read') {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ? AND is_read = FALSE");
            $stmt->execute([$userId]);

            respond(200, [
                "success" => true,
                "message" => "All notifications marked as read",
                "updated_count" => $stmt->rowCount()
            ]);

        } elseif ($action === 'update_preferences') {
            // Update user notification preferences
            $preferences = $data['preferences'] ?? [];

            $stmt = $pdo->prepare("
                INSERT INTO user_notification_preferences (user_id, preferences, updated_at)
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE preferences = VALUES(preferences), updated_at = NOW()
            ");
            $stmt->execute([$userId, json_encode($preferences)]);

            respond(200, [
                "success" => true,
                "message" => "Notification preferences updated"
            ]);
        }

    } catch (Exception $e) {
        error_log("Notification update error: " . $e->getMessage());
        respond(500, ["success" => false, "error" => "Failed to update notifications"]);
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $userId = requireAuth();
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['notification_ids'])) {
        respond(400, ["success" => false, "error" => "Notification IDs are required"]);
    }

    $notificationIds = $data['notification_ids'];
    if (!is_array($notificationIds)) {
        $notificationIds = [$notificationIds];
    }

    try {
        $pdo = pdo();

        // Verify ownership and delete
        $placeholders = str_repeat('?,', count($notificationIds) - 1) . '?';
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id IN ($placeholders) AND user_id = ?");
        $params = array_merge($notificationIds, [$userId]);
        $stmt->execute($params);

        respond(200, [
            "success" => true,
            "message" => "Notifications deleted",
            "deleted_count" => $stmt->rowCount()
        ]);

    } catch (Exception $e) {
        error_log("Notification deletion error: " . $e->getMessage());
        respond(500, ["success" => false, "error" => "Failed to delete notifications"]);
    }

} else {
    respond(405, ["success" => false, "error" => "Method not allowed"]);
}
