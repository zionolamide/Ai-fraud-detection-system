
<?php
session_start();
require_once __DIR__ . '/../../api/db.php';
require_once __DIR__ . '/../../api/security.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header('Location: ../api/login_enhanced.php');
    exit();
}

function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$type = $_GET['type'] ?? '';
$tab = $_GET['tab'] ?? 'overview';
$where = '';
if ($type === 'transaction') $where = "WHERE entity_type='transaction'";
if ($type === 'login') $where = "WHERE entity_type='login'";
if ($type === 'return') $where = "WHERE entity_type='return'";

// Get fraud analytics data
$rows = pdo()->query("SELECT id, entity_type, entity_id, risk_type, score, action, top_factors, created_at FROM risk_scores $where ORDER BY id DESC LIMIT 200")->fetchAll();

// Get statistics
$stats = pdo()->query("
    SELECT
        entity_type,
        risk_type,
        COUNT(*) as total,
        AVG(score) as avg_score,
        SUM(CASE WHEN action IN ('block', 'lock', 'reject') THEN 1 ELSE 0 END) as blocked_count
    FROM risk_scores
    GROUP BY entity_type, risk_type
")->fetchAll();

// Get recent alerts
$alerts = pdo()->query("
    SELECT a.*, r.entity_type, r.risk_type, r.score
    FROM alerts a
    JOIN risk_scores r ON a.risk_score_id = r.id
    ORDER BY a.created_at DESC
    LIMIT 10
")->fetchAll();

// Get orders data
$orders = pdo()->query("
    SELECT o.*, u.first_name, u.last_name, u.email_hash
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 50
")->fetchAll();

// Get fraud alerts with more details
$fraud_alerts = pdo()->query("
    SELECT a.*, r.entity_type, r.risk_type, r.score, r.action, u.first_name, u.last_name
    FROM alerts a
    JOIN risk_scores r ON a.risk_score_id = r.id
    LEFT JOIN users u ON r.entity_id = u.id
    ORDER BY a.created_at DESC
    LIMIT 100
")->fetchAll();

// Get analytics data
$analytics = [
    'total_transactions' => pdo()->query("SELECT COUNT(*) as count FROM transactions")->fetch()['count'] ?? 0,
    'high_risk_transactions' => pdo()->query("SELECT COUNT(*) as count FROM risk_scores WHERE score >= 0.8 AND entity_type='transaction'")->fetch()['count'] ?? 0,
    'blocked_transactions' => pdo()->query("SELECT COUNT(*) as count FROM risk_scores WHERE action='block' AND entity_type='transaction'")->fetch()['count'] ?? 0,
    'total_users' => pdo()->query("SELECT COUNT(*) as count FROM users")->fetch()['count'] ?? 0,
    'suspicious_users' => pdo()->query("SELECT COUNT(DISTINCT user_id) as count FROM (
        SELECT t.user_id FROM risk_scores r JOIN transactions t ON r.entity_type='transaction' AND r.entity_id = t.id WHERE r.score >= 0.7
        UNION
        SELECT s.user_id FROM risk_scores r JOIN sessions s ON r.entity_type='login' AND r.entity_id = s.id WHERE r.score >= 0.7
        UNION
        SELECT ret.user_id FROM risk_scores r JOIN returns ret ON r.entity_type='return' AND r.entity_id = ret.id WHERE r.score >= 0.7
      ) u")->fetch()['count'] ?? 0,
    'total_alerts' => pdo()->query("SELECT COUNT(*) as count FROM alerts")->fetch()['count'] ?? 0,
    'unresolved_alerts' => pdo()->query("SELECT COUNT(*) as count FROM alerts")->fetch()['count'] ?? 0,
];

// Get risk score trends (last 7 days)
$trends = pdo()->query("
    SELECT DATE(created_at) as date, COUNT(*) as count, AVG(score) as avg_score
    FROM risk_scores
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date DESC
")->fetchAll();

// Get top risk factors
$top_factors = pdo()->query("
    SELECT
        JSON_UNQUOTE(JSON_EXTRACT(top_factors, '$[0].feature')) as factor,
        COUNT(*) as frequency,
        AVG(score) as avg_score
    FROM risk_scores
    WHERE score >= 0.5
    GROUP BY factor
    ORDER BY frequency DESC
    LIMIT 10
")->fetchAll();

$activePage = 'dashboard';
include __DIR__ . '/includes/layout.php';
?>

<div class="container-fluid py-4">
  <!-- Page Header -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h1 class="h3 mb-0">Admin Dashboard</h1>
      <p class="text-muted">Monitor fraud detection system performance and manage alerts</p>
    </div>
    <div class="d-flex gap-2">
      <button onclick="refreshData()" class="btn btn-primary btn-sm" id="refreshBtn">
        <i class="fas fa-sync-alt"></i> Refresh Data
      </button>
      <button onclick="toggleAutoRefresh()" class="btn btn-outline-success btn-sm" id="autoRefreshBtn">
        <i class="fas fa-play"></i> Start Auto-refresh
      </button>
      <button onclick="exportData()" class="btn btn-outline-primary btn-sm" id="exportBtn">
        <i class="fas fa-download"></i> Export
      </button>
      <button onclick="showFilters()" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-filter"></i> Filters
      </button>
    </div>
  </div>

  <!-- Search Filters (Hidden by default) -->
  <div class="card mb-4" id="filtersCard" style="display: none;">
    <div class="card-header">
      <h6 class="mb-0">Dashboard Filters</h6>
    </div>
    <div class="card-body">
      <form class="search-filters row g-3">
        <div class="col-md-3">
          <label class="form-label">Date Range</label>
          <select class="form-select time-range-selector">
            <option value="today">Today</option>
            <option value="week" selected>Last 7 days</option>
            <option value="month">Last 30 days</option>
            <option value="quarter">Last 90 days</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Risk Level</label>
          <select class="form-select" name="risk_level">
            <option value="">All Levels</option>
            <option value="low">Low Risk</option>
            <option value="medium">Medium Risk</option>
            <option value="high">High Risk</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Entity Type</label>
          <select class="form-select" name="entity_type">
            <option value="">All Types</option>
            <option value="transaction">Transactions</option>
            <option value="login">Logins</option>
            <option value="return">Returns</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">&nbsp;</label>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
            <button type="button" onclick="clearFilters()" class="btn btn-outline-secondary btn-sm">Clear</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Quick Stats Overview -->
  <div class="row mb-4 g-3">
    <div class="col-12 col-sm-6 col-lg-3">
      <div class="stats-card">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div class="stat-value h2 fw-bold mb-1"><?php echo esc($analytics['total_transactions'] ?? 0); ?></div>
            <div class="stat-title fs-6 opacity-90">Total Transactions</div>
            <div class="stat-subtitle opacity-75 fs-7">All time</div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-credit-card fa-2x"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-3">
      <div class="stats-card warning">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div class="stat-value h2 fw-bold mb-1"><?php echo esc($analytics['high_risk_transactions'] ?? 0); ?></div>
            <div class="stat-title fs-6 opacity-90">High Risk Transactions</div>
            <div class="stat-subtitle opacity-75 fs-7">Score ≥ 0.8</div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-exclamation-triangle fa-2x"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-3">
      <div class="stats-card danger">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div class="stat-value h2 fw-bold mb-1"><?php echo esc($analytics['unresolved_alerts'] ?? 0); ?></div>
            <div class="stat-title fs-6 opacity-90">Active Alerts</div>
            <div class="stat-subtitle opacity-75 fs-7">Require attention</div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-bell fa-2x"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-3">
      <div class="stats-card success">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div class="stat-value h2 fw-bold mb-1"><?php echo esc($analytics['total_users'] ?? 0); ?></div>
            <div class="stat-title fs-6 opacity-90">Total Users</div>
            <div class="stat-subtitle opacity-75 fs-7">Registered users</div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-users fa-2x"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Recent Activity -->
  <div class="row mb-4">
    <!-- Latest Risk Scores -->
    <div class="col-lg-6 mb-4">
      <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Latest Risk Scores</h5>
          <a href="analytics.php" class="btn btn-sm btn-light">View All Analytics →</a>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
              <thead class="table-light">
                <tr>
                  <th>Type</th>
                  <th>Risk</th>
                  <th>Score</th>
                  <th>Action</th>
                  <th>When</th>
                </tr>
              </thead>
              <tbody>
              <?php if (count($rows) > 0): ?>
                <?php foreach (array_slice($rows, 0, 5) as $r):
                  $scoreClass = $r['score'] >= 0.8 ? 'badge bg-danger' : ($r['score'] >= 0.5 ? 'badge bg-warning text-dark' : 'badge bg-success');
                  $actionClass = 'badge ' . ($r['action'] == 'block' ? 'bg-danger' : ($r['action'] == 'review' ? 'bg-warning text-dark' : 'bg-info text-white'));
                ?>
                  <tr>
                    <td><span class="badge bg-primary"><?php echo esc($r['entity_type']); ?></span></td>
                    <td><?php echo esc($r['risk_type']); ?></td>
                    <td><span class="<?php echo $scoreClass; ?>"><?php echo esc(number_format((float)$r['score'], 3)); ?></span></td>
                    <td><span class="<?php echo $actionClass; ?>"><?php echo esc($r['action']); ?></span></td>
                    <td><small class="text-muted"><?php echo esc(date('M d H:i', strtotime($r['created_at']))); ?></small></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="5" class="text-center py-3">No recent risk scores found</td>
                </tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

  <!-- Recent Fraud Alerts -->
  <div class="col-lg-6 mb-4">
    <div class="card shadow-sm">
      <div class="card-header bg-danger text-white">
        <h5 class="mb-0">Recent Fraud Alerts</h5>
      </div>
      <div class="card-body">
        <?php if (!empty($alerts)): ?>
          <?php foreach (array_slice($alerts, 0, 3) as $alert):
            $badgeClass = $alert['score'] >= 0.8 ? 'bg-danger' : ($alert['score'] >= 0.5 ? 'bg-warning text-dark' : 'bg-success');
            $iconClass = $alert['score'] >= 0.8 ? 'fa-exclamation-circle' : ($alert['score'] >= 0.5 ? 'fa-exclamation-triangle' : 'fa-info-circle');
          ?>
          <div class="alert-item border rounded p-3 mb-3">
            <div class="d-flex justify-content-between align-items-start">
              <div class="flex-grow-1">
                <div class="d-flex align-items-center gap-2 mb-1">
                  <i class="fas <?php echo $iconClass; ?>"></i>
                  <strong><?php echo esc(ucfirst($alert['entity_type'])); ?> Alert</strong>
                  <span class="badge <?php echo $badgeClass; ?>"><?php echo esc(number_format($alert['score'], 2)); ?></span>
                </div>
                <p class="alert-message mb-1"><?php echo esc(substr($alert['message'], 0, 60)); ?><?php echo (strlen($alert['message']) > 60 ? '...' : ''); ?></p>
                <small class="text-muted"><?php echo esc(date('M j, g:i a', strtotime($alert['created_at']))); ?></small>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="empty-state text-center py-4">
            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
            <h3>No alerts detected</h3>
            <p>All systems operating normally</p>
          </div>
        <?php endif; ?>
      </div>
      <div class="card-footer text-end">
        <a href="alerts.php" class="btn btn-sm btn-danger">Manage Alerts →</a>
      </div>
    </div>
  </div>

    <!-- Recent Orders -->
    <div class="col-lg-12 mb-4">
      <div class="card shadow-sm">
        <div class="card-header bg-info text-white">
          <h5 class="mb-0">Recent Orders</h5>
        </div>
        <div class="card-body p-0">
          <?php
          $recent_orders = array_slice($orders, 0, 5);
          if (!empty($recent_orders)):
          ?>
            <div class="list-group list-group-flush">
              <?php foreach ($recent_orders as $order):
                $order_risk = pdo()->query("SELECT score FROM risk_scores WHERE entity_type='transaction' AND entity_id=? ORDER BY id DESC LIMIT 1", [$order['id']])->fetch();
                $risk_score = $order_risk ? $order_risk['score'] : 0;
                $badgeClass = $risk_score >= 0.8 ? 'bg-danger' : ($risk_score >= 0.5 ? 'bg-warning text-dark' : 'bg-success');
              ?>
              <a href="order_details.php?id=<?php echo esc($order['id']); ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <div>
                  <strong>Order #<?php echo esc($order['id']); ?></strong><br>
                  <small><?php echo esc($order['first_name'] . ' ' . $order['last_name']); ?></small>
                </div>
                <div class="text-end">
                  <div class="h6 mb-0">$<?php echo esc(number_format($order['total_amount'] ?? 0, 2)); ?></div>
                  <span class="badge <?php echo $badgeClass; ?>">Risk: <?php echo esc(number_format($risk_score, 2)); ?></span>
                </div>
              </a>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="empty-state text-center py-4">
              <i class="fas fa-shopping-cart fa-3x text-secondary mb-3"></i>
              <h3>No recent orders</h3>
              <p>Orders will appear here when placed</p>
            </div>
          <?php endif; ?>
        </div>
        <div class="card-footer text-end">
          <a href="orders.php" class="btn btn-sm btn-info">View All Orders →</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Risk Trends Overview -->
  <div class="card mb-4">
    <div class="card-header">
      <h5 class="mb-0">Risk Score Trends (Last 7 Days)</h5>
    </div>
    <div class="card-body">
      <div class="trends-grid">
      <?php if (!empty($trends)): ?>
        <?php foreach (array_slice($trends, 0, 7) as $trend):
          $barColor = $trend['avg_score'] >= 0.8 ? 'danger' : ($trend['avg_score'] >= 0.5 ? 'warning' : 'success');
        ?>
          <div class="trend-item">
            <div class="trend-date"><?php echo esc(date('M d', strtotime($trend['date']))); ?></div>
            <div class="trend-count"><?php echo esc($trend['count']); ?> events</div>
            <div class="trend-score">Avg: <?php echo esc(number_format($trend['avg_score'], 2)); ?></div>
            <div class="progress" style="height: 8px;">
              <div class="progress-bar bg-<?php echo $barColor; ?>" role="progressbar" style="width: <?php echo esc(min($trend['avg_score'] * 100, 100)); ?>%" aria-valuenow="<?php echo esc($trend['avg_score'] * 100); ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="col-12">
          <div class="empty-state">
            <i class="fas fa-chart-line"></i>
            <h3>No trend data available</h3>
            <p>Trends will appear as more data is collected</p>
          </div>
        </div>
      <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- System Status -->
  <div class="card mb-4">
    <div class="card-header">
      <h5 class="mb-0">System Status</h5>
    </div>
    <div class="card-body">
      <div class="status-grid">
        <div class="status-item">
          <div class="status-icon">
            <i class="fas fa-robot text-success"></i>
          </div>
          <div>
            <div class="status-title">AI Service</div>
            <div class="status-desc">Operational</div>
          </div>
        </div>

        <div class="status-item">
          <div class="status-icon">
            <i class="fas fa-database text-success"></i>
          </div>
          <div>
            <div class="status-title">Database</div>
            <div class="status-desc">Connected</div>
          </div>
        </div>

        <div class="status-item">
          <div class="status-icon">
            <i class="fas fa-bell text-warning"></i>
          </div>
          <div>
            <div class="status-title">Alert Queue</div>
            <div class="status-desc"><?php echo esc($analytics['unresolved_alerts'] ?? 0); ?> pending</div>
          </div>
        </div>

        <div class="status-item">
          <div class="status-icon">
            <i class="fas fa-clock text-info"></i>
          </div>
          <div>
            <div class="status-title">Last Update</div>
            <div class="status-desc"><?php echo esc(date('H:i:s')); ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="card">
    <div class="card-header">
      <h5 class="mb-0">Quick Actions</h5>
    </div>
    <div class="card-body">
      <div class="actions-grid">
        <a href="orders.php" class="action-card">
          <div class="action-icon">
            <i class="fas fa-box"></i>
          </div>
          <div class="action-title">Manage Orders</div>
          <div class="action-desc">Review and manage customer orders</div>
        </a>

        <a href="alerts.php" class="action-card">
          <div class="action-icon">
            <i class="fas fa-exclamation-triangle"></i>
          </div>
          <div class="action-title">Handle Alerts</div>
          <div class="action-desc">Review and resolve fraud alerts</div>
        </a>

        <a href="analytics.php" class="action-card">
          <div class="action-icon">
            <i class="fas fa-chart-line"></i>
          </div>
          <div class="action-title">View Analytics</div>
          <div class="action-desc">Comprehensive fraud analytics</div>
        </a>

        <a href="manage_users.php" class="action-card">
          <div class="action-icon">
            <i class="fas fa-users"></i>
          </div>
          <div class="action-title">Manage Users</div>
          <div class="action-desc">User accounts and permissions</div>
        </a>
      </div>
    </div>
  </div>
</div>

<script>
  function viewOrder(orderId) {
    window.open('order_details.php?id=' + orderId, '_blank');
  }

  function viewAlert(alertId) {
    window.open('alert_details.php?id=' + alertId, '_blank');
  }

  async function resolveAlert(alertId) {
    if (!confirm('Mark this alert as resolved?')) return;
    const res = await fetch('api/admin_actions.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'resolve_alert', alert_id: alertId })
    });
    const data = await res.json();
    if (data.success) { alert('Alert resolved'); location.reload(); }
    else { alert('Failed: ' + (data.error || 'Unknown error')); }
  }

  async function refreshData() {
    const refreshBtn = document.querySelector('button[onclick="refreshData()"]');
    const originalText = refreshBtn.innerHTML;
    refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
    refreshBtn.disabled = true;

    try {
      location.reload();
    } catch (error) {
      console.error('Refresh failed:', error);
      refreshBtn.innerHTML = originalText;
      refreshBtn.disabled = false;
      alert('Failed to refresh data. Please try again.');
    }
  }

  async function exportData() {
    const exportBtn = document.querySelector('button[onclick="exportData()"]');
    const originalText = exportBtn.innerHTML;
    exportBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Exporting...';
    exportBtn.disabled = true;

    try {
      const exportData = {
        timestamp: new Date().toISOString(),
        analytics: {
          total_transactions: <?php echo esc($analytics['total_transactions'] ?? 0); ?>,
          high_risk_transactions: <?php echo esc($analytics['high_risk_transactions'] ?? 0); ?>,
          unresolved_alerts: <?php echo esc($analytics['unresolved_alerts'] ?? 0); ?>,
          total_users: <?php echo esc($analytics['total_users'] ?? 0); ?>
        },
        recent_activity: {
          alerts_count: <?php echo count($alerts); ?>,
          orders_count: <?php echo count($orders); ?>
        }
      };

      const dataStr = JSON.stringify(exportData, null, 2);
      const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
      const exportFileDefaultName = `fraud_detection_dashboard_${new Date().toISOString().split('T')[0]}.json`;

      const linkElement = document.createElement('a');
      linkElement.setAttribute('href', dataUri);
      linkElement.setAttribute('download', exportFileDefaultName);
      linkElement.click();

      exportBtn.innerHTML = originalText;
      exportBtn.disabled = false;
      showToast('Dashboard data exported successfully!', 'success');

    } catch (error) {
      console.error('Export failed:', error);
      exportBtn.innerHTML = originalText;
      exportBtn.disabled = false;
      showToast('Failed to export data. Please try again.', 'error');
    }
  }

  // Enhanced UI Functions
  function showFilters() {
    const filtersCard = document.getElementById('filtersCard');
    filtersCard.style.display = filtersCard.style.display === 'none' ? 'block' : 'none';
  }

  function clearFilters() {
    const form = document.querySelector('.search-filters');
    form.reset();
    showToast('Filters cleared', 'info');
  }

  // Toast notification system
  function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toastContainer');
    const toastId = 'toast-' + Date.now();

    const toastHTML = `
      <div id="${toastId}" class="toast align-items-center text-white bg-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'} border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
          <div class="toast-body">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'} me-2"></i>
            ${message}
          </div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
      </div>
    `;

    toastContainer.insertAdjacentHTML('beforeend', toastHTML);

    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, { delay: 5000 });
    toast.show();

    toastElement.addEventListener('hidden.bs.toast', () => {
      toastElement.remove();
    });
  }

  // Progress bar functionality
  function showProgress(message = 'Loading...') {
    const progressContainer = document.getElementById('progressContainer');
    const progressBar = progressContainer.querySelector('.progress-bar');

    progressContainer.style.display = 'block';
    progressBar.style.width = '0%';
    progressBar.textContent = message;

    return {
      update: (percentage, newMessage = message) => {
        progressBar.style.width = percentage + '%';
        progressBar.textContent = newMessage;
      },
      hide: () => {
        progressContainer.style.display = 'none';
      }
    };
  }

  // Enhanced refresh with progress
  async function refreshData() {
    const refreshBtn = document.getElementById('refreshBtn');
    const originalText = refreshBtn.innerHTML;
    const progress = showProgress('Refreshing data...');

    refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
    refreshBtn.disabled = true;

    try {
      progress.update(30, 'Fetching latest data...');

      // Simulate data fetching with progress updates
      await new Promise(resolve => setTimeout(resolve, 500));
      progress.update(60, 'Processing analytics...');

      await new Promise(resolve => setTimeout(resolve, 500));
      progress.update(90, 'Updating dashboard...');

      location.reload();

    } catch (error) {
      console.error('Refresh failed:', error);
      refreshBtn.innerHTML = originalText;
      refreshBtn.disabled = false;
      progress.hide();
      showToast('Failed to refresh data. Please try again.', 'error');
    }
  }

  // Bulk actions for alerts
  function selectAllAlerts() {
    const checkboxes = document.querySelectorAll('.alert-checkbox');
    const selectAllCheckbox = document.getElementById('selectAllAlerts');

    checkboxes.forEach(checkbox => {
      checkbox.checked = selectAllCheckbox.checked;
    });
  }

  async function bulkResolveAlerts() {
    const selectedAlerts = Array.from(document.querySelectorAll('.alert-checkbox:checked')).map(cb => cb.value);

    if (selectedAlerts.length === 0) {
      showToast('Please select alerts to resolve', 'warning');
      return;
    }

    if (!confirm(`Resolve ${selectedAlerts.length} selected alerts?`)) return;

    const progress = showProgress('Resolving alerts...');

    try {
      for (let i = 0; i < selectedAlerts.length; i++) {
        const alertId = selectedAlerts[i];
        progress.update((i / selectedAlerts.length) * 100, `Resolving alert ${i + 1}/${selectedAlerts.length}...`);

        const res = await fetch('../api/admin_actions.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'resolve_alert', alert_id: alertId })
        });

        const data = await res.json();
        if (!data.success) {
          throw new Error(data.error || 'Unknown error');
        }
      }

      progress.hide();
      showToast(`Successfully resolved ${selectedAlerts.length} alerts`, 'success');
      setTimeout(() => location.reload(), 1000);

    } catch (error) {
      progress.hide();
      showToast('Failed to resolve some alerts: ' + error.message, 'error');
    }
  }

  // Initialize dashboard on page load
  document.addEventListener('DOMContentLoaded', function() {
    // Add loading states to cards
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
      card.classList.add('loading');
      setTimeout(() => card.classList.remove('loading'), 500);
    });

    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
      return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    showToast('Dashboard loaded successfully', 'success');
  });

  // Auto-refresh functionality (optional)
  let autoRefreshInterval;
  function toggleAutoRefresh() {
    const btn = document.querySelector('[onclick="toggleAutoRefresh()"]');
    if (autoRefreshInterval) {
      clearInterval(autoRefreshInterval);
      autoRefreshInterval = null;
      btn.innerHTML = '<i class="fas fa-play"></i> Start Auto-refresh';
      btn.classList.remove('btn-success');
      btn.classList.add('btn-outline-success');
      showToast('Auto-refresh stopped', 'info');
    } else {
      autoRefreshInterval = setInterval(() => {
        refreshData();
      }, 30000); // Refresh every 30 seconds
      btn.innerHTML = '<i class="fas fa-pause"></i> Stop Auto-refresh';
      btn.classList.remove('btn-outline-success');
      btn.classList.add('btn-success');
      showToast('Auto-refresh started (30s intervals)', 'success');
    }
  }
</script>
