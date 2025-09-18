<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

function respond($status, $payload) {
  http_response_code($status);
  echo json_encode($payload);
  exit;
}

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ["success" => false, "error" => "Method not allowed"]);
  }
  $data = json_decode(file_get_contents('php://input'), true) ?? [];
  $action = $data['action'] ?? '';

  switch ($action) {
    case 'resolve_alert': {
      $alertId = (int)($data['alert_id'] ?? 0);
      if ($alertId <= 0) respond(400, ["success" => false, "error" => "Invalid alert_id"]);
      // Update alert status to resolved
      $stmt = pdo()->prepare("UPDATE alerts SET status='resolved' WHERE id=?");
      $stmt->execute([$alertId]);

      // Log this action in the audit_log table
      $desc = 'Alert ID: ' . $alertId . ' marked as resolved';
      $stmt = pdo()->prepare("INSERT INTO audit_log (user_id, action, description) VALUES (?, ?, ?)");
      $stmt->execute([1, 'resolve_alert', $desc]);
      respond(200, ["success" => true]);
    }
    case 'block_user': {
      $userId = (int)($data['user_id'] ?? 0);
      if ($userId <= 0) respond(400, ["success" => false, "error" => "Invalid user_id"]);
      $stmt = pdo()->prepare("UPDATE users SET is_active=0 WHERE id=?");
      $stmt->execute([$userId]);
      
      // Log this action in the audit_log table
      $desc = 'User ID: ' . $userId . ' blocked';
      $stmt = pdo()->prepare("INSERT INTO audit_log (user_id, action, description) VALUES (?, ?, ?)");
      $stmt->execute([1, 'block_user', $desc]);
      respond(200, ["success" => true]);
    }
    case 'flag_order': {
      $orderId = (int)($data['order_id'] ?? 0);
      if ($orderId <= 0) respond(400, ["success" => false, "error" => "Invalid order_id"]);
      $stmt = pdo()->prepare("UPDATE orders SET status='processing' WHERE id=?");
      $stmt->execute([$orderId]);
      
      // Log this action in the audit_log table
      $desc = 'Order ID: ' . $orderId . ' flagged for review';
      $stmt = pdo()->prepare("INSERT INTO audit_log (user_id, action, description) VALUES (?, ?, ?)");
      $stmt->execute([1, 'flag_order', $desc]);
      respond(200, ["success" => true]);
    }
    case 'view_alert_details': {
      $alertId = (int)($data['alert_id'] ?? 0);
      if ($alertId <= 0) respond(400, ["success" => false, "error" => "Invalid alert_id"]);
      
      // Get detailed alert information
      $stmt = pdo()->prepare("
        SELECT a.*, r.entity_type, r.risk_type, r.score, r.action, r.top_factors,
               u.first_name, u.last_name, u.email_hash
        FROM alerts a
        JOIN risk_scores r ON a.risk_score_id = r.id
        LEFT JOIN users u ON r.entity_id = u.id
        WHERE a.id = ?
      ");
      $stmt->execute([$alertId]);
      $alertDetails = $stmt->fetch();
      
      if (!$alertDetails) {
        respond(404, ["success" => false, "error" => "Alert not found"]);
      }
      
      respond(200, ["success" => true, "data" => $alertDetails]);
    }
    default:
      respond(400, ["success" => false, "error" => "Unknown action"]);
  }
} catch (Throwable $e) {
  respond(500, ["success" => false, "error" => $e->getMessage()]);
}
}
