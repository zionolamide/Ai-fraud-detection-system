<?php
require_once __DIR__ . '/../../api/db.php';

function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) { echo 'Invalid order ID'; exit; }

// Fetch order, user, items, and most recent risk score
$orderStmt = pdo()->prepare("SELECT o.*, u.first_name, u.last_name, u.email_hash
                             FROM orders o JOIN users u ON o.user_id=u.id
                             WHERE o.id=? LIMIT 1");
$orderStmt->execute([$orderId]);
$order = $orderStmt->fetch();
if (!$order) { echo 'Order not found'; exit; }

$itemsStmt = pdo()->prepare("SELECT oi.quantity, oi.price_at_time, p.name, p.image_url
                             FROM order_items oi JOIN products p ON oi.product_id=p.id
                             WHERE oi.order_id=?");
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$riskStmt = pdo()->prepare("SELECT score, action, top_factors, created_at
                            FROM risk_scores
                            WHERE entity_type='transaction' AND entity_id=?
                            ORDER BY id DESC LIMIT 1");
$riskStmt->execute([$orderId]);
$risk = $riskStmt->fetch();
$topFactors = [];
if ($risk && !empty($risk['top_factors'])) {
  $decoded = json_decode($risk['top_factors'], true);
  if (is_array($decoded)) { $topFactors = $decoded; }
}
?><?php $activePage = 'orders'; include __DIR__ . '/includes/layout.php'; ?>

<div class="container-fluid">
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white">
        <h2 class="h4 mb-0"><i class="fas fa-shopping-cart me-2 text-primary"></i>Order #<?php echo esc($order['id']); ?></h2>
      </div>
      <div class="card-body">
        <div class="row">
          <div class="col-md-6">
            <h6 class="text-muted mb-3">Customer Information</h6>
            <p class="mb-2"><strong>Name:</strong> <?php echo esc($order['first_name'] . ' ' . $order['last_name']); ?></p>
            <p class="mb-2"><strong>Email Hash:</strong> <code><?php echo esc($order['email_hash']); ?></code></p>
            <p class="mb-0"><strong>Shipping Address:</strong> <?php echo esc($order['shipping_address'] ?? 'N/A'); ?></p>
          </div>
          <div class="col-md-6">
            <h6 class="text-muted mb-3">Order Details</h6>
            <p class="mb-2"><strong>Total Amount:</strong> <span class="h5 text-success">$<?php echo esc(number_format($order['total_amount'], 2)); ?></span></p>
            <p class="mb-2"><strong>Status:</strong> <span class="badge bg-<?php echo $order['status'] === 'completed' ? 'success' : ($order['status'] === 'pending' ? 'warning' : 'secondary'); ?>"><?php echo esc(ucfirst($order['status'])); ?></span></p>
            <p class="mb-0"><strong>Created:</strong> <?php echo esc(date('M d, Y H:i', strtotime($order['created_at']))); ?></p>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white">
        <h3 class="h5 mb-0"><i class="fas fa-box me-2 text-info"></i>Order Items</h3>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="table-light">
              <tr>
                <th class="border-0">Product</th>
                <th class="border-0 text-center">Quantity</th>
                <th class="border-0 text-end">Price</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td class="border-0">
                  <div class="d-flex align-items-center">
                    <?php if (!empty($it['image_url'])): ?>
                      <img src="<?php echo esc($it['image_url']); ?>" alt="<?php echo esc($it['name']); ?>" class="rounded me-3" style="width: 40px; height: 40px; object-fit: cover;">
                    <?php endif; ?>
                    <div>
                      <strong><?php echo esc($it['name']); ?></strong>
                    </div>
                  </div>
                </td>
                <td class="border-0 text-center"><?php echo esc($it['quantity']); ?></td>
                <td class="border-0 text-end"><strong>$<?php echo esc(number_format($it['price_at_time'], 2)); ?></strong></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white">
        <h3 class="h5 mb-0"><i class="fas fa-shield-alt me-2 text-warning"></i>Fraud Risk Assessment</h3>
      </div>
      <div class="card-body">
        <?php if ($risk): ?>
          <div class="row mb-3">
            <div class="col-md-4">
              <div class="text-center">
                <div class="h4 mb-1 <?php echo $risk['score'] >= 0.8 ? 'text-danger' : ($risk['score'] >= 0.5 ? 'text-warning' : 'text-success'); ?>">
                  <?php echo esc(number_format($risk['score'], 3)); ?>
                </div>
                <small class="text-muted">Risk Score</small>
              </div>
            </div>
            <div class="col-md-4">
              <div class="text-center">
                <div class="h6 mb-1"><?php echo esc(ucfirst($risk['action'])); ?></div>
                <small class="text-muted">Recommended Action</small>
              </div>
            </div>
            <div class="col-md-4">
              <div class="text-center">
                <div class="h6 mb-1"><?php echo esc(date('M d, Y H:i', strtotime($risk['created_at']))); ?></div>
                <small class="text-muted">Assessment Date</small>
              </div>
            </div>
          </div>
          <?php if (!empty($topFactors)): ?>
            <h6 class="text-muted mb-2">Top Risk Factors:</h6>
            <div>
              <?php foreach ($topFactors as $f): ?>
                <span class="badge bg-light text-dark me-2 mb-1">
                  <?php echo esc(($f['feature'] ?? 'factor') . ': ' . number_format((float)($f['contribution'] ?? 0), 3)); ?>
                </span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <div class="text-center py-4">
            <i class="fas fa-info-circle fa-3x text-muted mb-3"></i>
            <p class="text-muted mb-0">No risk assessment has been performed for this order.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body text-center">
        <a href="orders.php" class="btn btn-primary btn-lg">
          <i class="fas fa-arrow-left me-2"></i>Back to Orders
        </a>
      </div>
    </div>
  </div>
