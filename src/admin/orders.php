<?php
session_start();
require_once __DIR__ . '/../../api/db.php';
require_once __DIR__ . '/../../api/security.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header('Location: ../../api/login.php');
    exit();
}

function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Get orders data with fraud risk analysis
$orders = pdo()->query("
    SELECT o.*, u.first_name, u.last_name, u.email_hash, u.created_at as user_created_at
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 100
")->fetchAll();

// Get order statistics
$order_stats = [
    'total_orders' => pdo()->query("SELECT COUNT(*) as count FROM orders")->fetch()['count'] ?? 0,
    'high_risk_orders' => pdo()->query("SELECT COUNT(DISTINCT o.id) as count FROM orders o JOIN risk_scores r ON o.id = r.entity_id WHERE r.entity_type='transaction' AND r.score >= 0.8")->fetch()['count'] ?? 0,
    'pending_orders' => pdo()->query("SELECT COUNT(*) as count FROM orders WHERE status='pending'")->fetch()['count'] ?? 0,
    'completed_orders' => pdo()->query("SELECT COUNT(*) as count FROM orders WHERE status='completed'")->fetch()['count'] ?? 0,
];
?><?php $activePage = 'orders'; include __DIR__ . '/includes/layout.php'; ?>

<div class="container-fluid py-4">

    <!-- Page Heading -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-shopping-cart me-2"></i>Order Management</h1>
        <div class="btn-group">
            <button onclick="window.location.reload(); return false;" class="btn btn-outline-primary">
                <i class="fas fa-sync me-2"></i>Refresh Data
            </button>
            <button onclick="exportOrders()" class="btn btn-primary">
                <i class="fas fa-download me-2"></i>Export
            </button>
        </div>
    </div>

    <!-- Order Statistics -->
    <div class="row mb-4">
        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card stats-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="flex-grow-1">
                        <div class="text-muted small text-uppercase fw-bold mb-2">Total Orders</div>
                        <div class="h3 mb-1 fw-bold text-primary"><?php echo esc(number_format($order_stats['total_orders'])); ?></div>
                        <div class="text-muted small">All time</div>
                    </div>
                    <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-shopping-cart fa-2x text-primary"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card stats-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="flex-grow-1">
                        <div class="text-muted small text-uppercase fw-bold mb-2">High Risk Orders</div>
                        <div class="h3 mb-1 fw-bold text-danger"><?php echo esc(number_format($order_stats['high_risk_orders'])); ?></div>
                        <div class="text-muted small">Score ≥ 0.8</div>
                    </div>
                    <div class="bg-danger bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-exclamation-triangle fa-2x text-danger"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card stats-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="flex-grow-1">
                        <div class="text-muted small text-uppercase fw-bold mb-2">Pending Orders</div>
                        <div class="h3 mb-1 fw-bold text-warning"><?php echo esc(number_format($order_stats['pending_orders'])); ?></div>
                        <div class="text-muted small">Awaiting processing</div>
                    </div>
                    <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-clock fa-2x text-warning"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card stats-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="flex-grow-1">
                        <div class="text-muted small text-uppercase fw-bold mb-2">Completed Orders</div>
                        <div class="h3 mb-1 fw-bold text-success"><?php echo esc(number_format($order_stats['completed_orders'])); ?></div>
                        <div class="text-muted small">Successfully processed</div>
                    </div>
                    <div class="bg-success bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-check-circle fa-2x text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Orders Management</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-striped" id="ordersTable">
            <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Risk Score</th>
                            <th>Order Date</th>
                            <th>User Since</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
      <tbody>
                    <?php foreach ($orders as $order):
                        // Get risk score for this order
                        $risk_query = pdo()->prepare("SELECT score FROM risk_scores WHERE entity_type='transaction' AND entity_id=? ORDER BY id DESC LIMIT 1");
                        $risk_query->execute([$order['id']]);
                        $risk_result = $risk_query->fetch();
                        $risk_score = $risk_result ? $risk_result['score'] : 0;

                        // Determine badge classes based on risk score and status
                        $risk_badge = $risk_score >= 0.8 ? 'badge bg-danger' : ($risk_score >= 0.5 ? 'badge bg-warning' : 'badge bg-success');
                        
                        $status_badge = 'badge bg-secondary';
                        if ($order['status'] === 'completed') $status_badge = 'badge bg-success';
                        if ($order['status'] === 'pending') $status_badge = 'badge bg-warning';
                        if ($order['status'] === 'cancelled') $status_badge = 'badge bg-danger';
                    ?>
        <tr>
                            <td><?php echo esc($order['id']); ?></td>
                            <td><strong><?php echo esc($order['first_name'] . ' ' . $order['last_name']); ?></strong></td>
                            <td><code class="bg-light px-2 py-1 rounded"><?php echo esc(substr($order['email_hash'], 0, 16)) . '...'; ?></code></td>
                            <td>$<?php echo esc(number_format($order['total_amount'] ?? 0, 2)); ?></td>
                            <td><span class="<?php echo $status_badge; ?>"><?php echo esc(ucfirst($order['status'] ?? 'pending')); ?></span></td>
                            <td>
                                <span class="<?php echo $risk_badge; ?>">
                                    <?php echo esc(number_format($risk_score, 3)); ?>
                                </span>
                            </td>
                            <td><?php echo esc(date('M d, Y H:i', strtotime($order['created_at']))); ?></td>
                            <td><?php echo esc(date('M d, Y', strtotime($order['user_created_at']))); ?></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-primary btn-sm" onclick="viewOrder(<?php echo $order['id']; ?>)">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    <?php if ($risk_score >= 0.7): ?>
                                    <button class="btn btn-danger btn-sm" onclick="flagOrder(<?php echo $order['id']; ?>)">
                                        <i class="fas fa-flag"></i> Flag
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
      <?php endforeach; ?>
      </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#ordersTable').DataTable({
        "order": [[ 0, "desc" ]]
    });
});

function viewOrder(orderId) {
    window.open('order_details.php?id=' + orderId, '_blank');
}

async function flagOrder(orderId) {
    if (!confirm('Flag this order for review?')) return;
    const res = await fetch('api/admin_actions.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'flag_order', order_id: orderId })
    });
    const data = await res.json();
    if (data.success) { 
        $('#alertsContainer').html(`
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Success!</strong> Order has been flagged for review.
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        `);
        setTimeout(() => location.reload(), 1500);
    }
    else { 
        $('#alertsContainer').html(`
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Error!</strong> ${data.error || 'Unknown error occurred'}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        `);
    }
}
</script>


