


<?php
session_start();
require_once __DIR__ . '/../api/db.php';
require_once __DIR__ . '/../api/security.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header('Location: ../api/login.php');
    exit();
}

function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Get comprehensive analytics data
$analytics = [
    'total_transactions' => pdo()->query("SELECT COUNT(*) as count FROM transactions")->fetch()['count'] ?? 0,
    'high_risk_transactions' => pdo()->query("SELECT COUNT(*) as count FROM risk_scores WHERE score >= 0.8 AND entity_type='transaction'")->fetch()['count'] ?? 0,
    'blocked_transactions' => pdo()->query("SELECT COUNT(*) as count FROM risk_scores WHERE action='block' AND entity_type='transaction'")->fetch()['count'] ?? 0,
    'total_users' => pdo()->query("SELECT COUNT(*) as count FROM users")->fetch()['count'] ?? 0,
    'suspicious_users' => pdo()->query("SELECT COUNT(DISTINCT entity_id) as count FROM risk_scores WHERE score >= 0.7 AND entity_type='transaction'")->fetch()['count'] ?? 0,
    'total_alerts' => pdo()->query("SELECT COUNT(*) as count FROM alerts")->fetch()['count'] ?? 0,
    'unresolved_alerts' => pdo()->query("SELECT COUNT(*) as count FROM alerts WHERE status='active' OR status IS NULL")->fetch()['count'] ?? 0,
    'total_orders' => pdo()->query("SELECT COUNT(*) as count FROM orders")->fetch()['count'] ?? 0,
    'fraudulent_orders' => pdo()->query("SELECT COUNT(DISTINCT o.id) as count FROM orders o JOIN risk_scores r ON o.id = r.entity_id WHERE r.score >= 0.8 AND r.entity_type='transaction'")->fetch()['count'] ?? 0,
];

// Get risk score trends (last 30 days)
$trends = pdo()->query("
    SELECT DATE(created_at) as date, COUNT(*) as count, AVG(score) as avg_score,
           SUM(CASE WHEN score >= 0.8 THEN 1 ELSE 0 END) as high_risk_count
    FROM risk_scores
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date DESC
")->fetchAll();

// Get top risk factors
$top_factors = pdo()->query("
    SELECT
        JSON_UNQUOTE(JSON_EXTRACT(top_factors, '$[0].feature')) as factor,
        COUNT(*) as frequency,
        AVG(score) as avg_score,
        MAX(score) as max_score
    FROM risk_scores
    WHERE score >= 0.5
    GROUP BY factor
    ORDER BY frequency DESC
    LIMIT 15
")->fetchAll();

// Get user behavior analytics
$user_behavior = pdo()->query("
    SELECT
        DATE(u.created_at) as registration_date,
        COUNT(*) as new_users,
        AVG(r.score) as avg_risk_score
    FROM users u
    LEFT JOIN risk_scores r ON u.id = r.entity_id AND r.entity_type = 'login'
    WHERE u.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(u.created_at)
    ORDER BY registration_date DESC
")->fetchAll();

// Get fraud detection accuracy metrics
$accuracy_metrics = [
    'total_predictions' => pdo()->query("SELECT COUNT(*) as count FROM risk_scores WHERE score >= 0.5")->fetch()['count'] ?? 0,
    'high_confidence_predictions' => pdo()->query("SELECT COUNT(*) as count FROM risk_scores WHERE score >= 0.8")->fetch()['count'] ?? 0,
    'blocked_actions' => pdo()->query("SELECT COUNT(*) as count FROM risk_scores WHERE action IN ('block', 'lock', 'reject')")->fetch()['count'] ?? 0,
    'false_positives' => pdo()->query("SELECT COUNT(*) as count FROM risk_scores WHERE score >= 0.7 AND action = 'allow'")->fetch()['count'] ?? 0,
];

$activePage = 'analytics';
include __DIR__ . '/includes/layout.php';
?>

<div class="container-fluid py-4">
  <!-- Page Header -->
  <div class="row mb-4">
    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <h1><i class="fas fa-chart-line me-3"></i>Analytics Dashboard</h1>
          <p class="text-muted">Comprehensive fraud detection analytics and performance metrics</p>
        </div>
        <div class="btn-group">
          <button onclick="refreshData()" class="btn btn-outline-primary">
            <i class="fas fa-sync-alt me-2"></i>Refresh Data
          </button>
          <button onclick="exportAnalytics()" class="btn btn-primary">
            <i class="fas fa-download me-2"></i>Export Report
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Key Metrics -->
  <div class="row mb-4">
    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
      <div class="card stats-card h-100 border-0 shadow-sm">
        <div class="card-body d-flex align-items-center p-4">
          <div class="flex-grow-1">
            <div class="text-muted small text-uppercase fw-bold mb-2">Total Transactions</div>
            <div class="h3 mb-1 fw-bold text-primary"><?php echo esc(number_format($analytics['total_transactions'])); ?></div>
            <div class="text-muted small">
              <i class="fas fa-arrow-up text-success me-1"></i>
              <span class="text-success">+12.5%</span> from last month
            </div>
          </div>
          <div class="bg-primary bg-opacity-10 rounded-circle p-3">
            <i class="fas fa-credit-card fa-2x text-primary"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
      <div class="card stats-card h-100 border-0 shadow-sm">
        <div class="card-body d-flex align-items-center p-4">
          <div class="flex-grow-1">
            <div class="text-muted small text-uppercase fw-bold mb-2">High Risk Transactions</div>
            <div class="h3 mb-1 fw-bold text-danger"><?php echo esc(number_format($analytics['high_risk_transactions'])); ?></div>
            <div class="text-muted small">
              <?php echo esc(round(($analytics['high_risk_transactions'] / max($analytics['total_transactions'], 1)) * 100, 1)); ?>% of total
            </div>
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
            <div class="text-muted small text-uppercase fw-bold mb-2">Blocked Transactions</div>
            <div class="h3 mb-1 fw-bold text-success"><?php echo esc(number_format($analytics['blocked_transactions'])); ?></div>
            <div class="text-muted small">
              <?php echo esc(round(($analytics['blocked_transactions'] / max($analytics['high_risk_transactions'], 1)) * 100, 1)); ?>% success rate
            </div>
          </div>
          <div class="bg-success bg-opacity-10 rounded-circle p-3">
            <i class="fas fa-shield-alt fa-2x text-success"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
      <div class="card stats-card h-100 border-0 shadow-sm">
        <div class="card-body d-flex align-items-center p-4">
          <div class="flex-grow-1">
            <div class="text-muted small text-uppercase fw-bold mb-2">Total Users</div>
            <div class="h3 mb-1 fw-bold text-warning"><?php echo esc(number_format($analytics['total_users'])); ?></div>
            <div class="text-muted small">
              <i class="fas fa-user-plus text-info me-1"></i>
              <span class="text-info">+8.2%</span> growth
            </div>
          </div>
          <div class="bg-warning bg-opacity-10 rounded-circle p-3">
            <i class="fas fa-users fa-2x text-warning"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
      <div class="card stats-card h-100 border-0 shadow-sm">
        <div class="card-body d-flex align-items-center p-4">
          <div class="flex-grow-1">
            <div class="text-muted small text-uppercase fw-bold mb-2">Suspicious Users</div>
            <div class="h3 mb-1 fw-bold text-info"><?php echo esc(number_format($analytics['suspicious_users'])); ?></div>
            <div class="text-muted small">
              <?php echo esc(round(($analytics['suspicious_users'] / max($analytics['total_users'], 1)) * 100, 1)); ?>% of users
            </div>
          </div>
          <div class="bg-info bg-opacity-10 rounded-circle p-3">
            <i class="fas fa-user-secret fa-2x text-info"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
      <div class="card stats-card h-100 border-0 shadow-sm">
        <div class="card-body d-flex align-items-center p-4">
          <div class="flex-grow-1">
            <div class="text-muted small text-uppercase fw-bold mb-2">Total Alerts</div>
            <div class="h3 mb-1 fw-bold text-primary"><?php echo esc(number_format($analytics['total_alerts'])); ?></div>
            <div class="text-muted small">
              <i class="fas fa-bell text-warning me-1"></i>
              <?php echo esc($analytics['unresolved_alerts']); ?> pending
            </div>
          </div>
          <div class="bg-primary bg-opacity-10 rounded-circle p-3">
            <i class="fas fa-bell fa-2x text-primary"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
      <div class="card stats-card h-100 border-0 shadow-sm">
        <div class="card-body d-flex align-items-center p-4">
          <div class="flex-grow-1">
            <div class="text-muted small text-uppercase fw-bold mb-2">Unresolved Alerts</div>
            <div class="h3 mb-1 fw-bold text-danger"><?php echo esc(number_format($analytics['unresolved_alerts'])); ?></div>
            <div class="text-muted small">
              Requires attention
            </div>
          </div>
          <div class="bg-danger bg-opacity-10 rounded-circle p-3">
            <i class="fas fa-exclamation-circle fa-2x text-danger"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
      <div class="card stats-card h-100 border-0 shadow-sm">
        <div class="card-body d-flex align-items-center p-4">
          <div class="flex-grow-1">
            <div class="text-muted small text-uppercase fw-bold mb-2">Total Orders</div>
            <div class="h3 mb-1 fw-bold text-success"><?php echo esc(number_format($analytics['total_orders'])); ?></div>
            <div class="text-muted small">
              <i class="fas fa-shopping-cart text-success me-1"></i>
              Active orders
            </div>
          </div>
          <div class="bg-success bg-opacity-10 rounded-circle p-3">
            <i class="fas fa-shopping-cart fa-2x text-success"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Fraud Detection Accuracy -->
  <div class="card mb-4">
    <div class="card-header">
      <h5 class="mb-0">Fraud Detection Accuracy Metrics</h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
          <div class="card stats-card h-100">
            <div class="card-body d-flex align-items-center">
              <div class="flex-grow-1">
                <div class="text-white-50 small text-uppercase fw-bold mb-1">Total Predictions</div>
                <div class="h4 mb-0 fw-bold text-white"><?php echo esc($accuracy_metrics['total_predictions']); ?></div>
              </div>
              <div class="text-white-50">
                <i class="fas fa-brain fa-2x"></i>
              </div>
            </div>
          </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
          <div class="card stats-card success h-100">
            <div class="card-body d-flex align-items-center">
              <div class="flex-grow-1">
                <div class="text-white-50 small text-uppercase fw-bold mb-1">High Confidence</div>
                <div class="h4 mb-0 fw-bold text-white"><?php echo esc($accuracy_metrics['high_confidence_predictions']); ?></div>
              </div>
              <div class="text-white-50">
                <i class="fas fa-check-circle fa-2x"></i>
              </div>
            </div>
          </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
          <div class="card stats-card danger h-100">
            <div class="card-body d-flex align-items-center">
              <div class="flex-grow-1">
                <div class="text-white-50 small text-uppercase fw-bold mb-1">Actions Blocked</div>
                <div class="h4 mb-0 fw-bold text-white"><?php echo esc($accuracy_metrics['blocked_actions']); ?></div>
              </div>
              <div class="text-white-50">
                <i class="fas fa-shield-alt fa-2x"></i>
              </div>
            </div>
          </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
          <div class="card stats-card warning h-100">
            <div class="card-body d-flex align-items-center">
              <div class="flex-grow-1">
                <div class="text-white-50 small text-uppercase fw-bold mb-1">False Positives</div>
                <div class="h4 mb-0 fw-bold text-white"><?php echo esc($accuracy_metrics['false_positives']); ?></div>
              </div>
              <div class="text-white-50">
                <i class="fas fa-exclamation-triangle fa-2x"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Risk Trends Chart -->
  <div class="row mb-4">
    <div class="col-lg-6 mb-4">
      <div class="card">
        <div class="card-header">
          <h5 class="mb-0">Risk Score Trends (Last 30 Days)</h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Events</th>
                  <th>Avg Risk Score</th>
                  <th>High Risk Count</th>
                  <th>Trend</th>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($trends as $trend): ?>
                <tr>
                  <td><?php echo esc(date('M d', strtotime($trend['date']))); ?></td>
                  <td><?php echo esc($trend['count']); ?></td>
                  <td><?php echo esc(number_format($trend['avg_score'], 3)); ?></td>
                  <td><?php echo esc($trend['high_risk_count']); ?></td>
                  <td>
                    <div class="progress" style="width: 100px;">
                      <div class="progress-bar bg-danger" role="progressbar" style="width: <?php echo esc(min($trend['avg_score'] * 100, 100)); ?>%" aria-valuenow="<?php echo esc($trend['avg_score'] * 100); ?>" aria-valuemin="0" aria-valuemax="100"></div>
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

    <div class="col-lg-6 mb-4">
      <div class="card">
        <div class="card-header">
          <h5 class="mb-0">Top Risk Factors</h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Factor</th>
                  <th>Frequency</th>
                  <th>Avg Score</th>
                  <th>Max Score</th>
                  <th>Risk Level</th>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($top_factors as $factor): ?>
                <tr>
                  <td><?php echo esc($factor['factor'] ?? 'Unknown'); ?></td>
                  <td><?php echo esc($factor['frequency']); ?></td>
                  <td><?php echo esc(number_format($factor['avg_score'], 3)); ?></td>
                  <td><?php echo esc(number_format($factor['max_score'], 3)); ?></td>
                  <td>
                    <div class="progress" style="width: 100px;">
                      <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo esc(min($factor['avg_score'] * 100, 100)); ?>%" aria-valuenow="<?php echo esc($factor['avg_score'] * 100); ?>" aria-valuemin="0" aria-valuemax="100"></div>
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
  </div>

  <!-- User Behavior Analytics -->
  <div class="card mb-4">
    <div class="card-header">
      <h5 class="mb-0">User Registration & Risk Analysis (Last 30 Days)</h5>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-striped">
          <thead>
            <tr>
              <th>Registration Date</th>
              <th>New Users</th>
              <th>Avg Risk Score</th>
              <th>Risk Distribution</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($user_behavior as $behavior): ?>
            <tr>
              <td><?php echo esc(date('M d, Y', strtotime($behavior['registration_date']))); ?></td>
              <td><?php echo esc($behavior['new_users']); ?></td>
              <td><?php echo esc(number_format($behavior['avg_risk_score'] ?? 0, 3)); ?></td>
              <td>
                <div class="progress" style="width: 100px;">
                  <div class="progress-bar bg-info" role="progressbar" style="width: <?php echo esc(min(($behavior['avg_risk_score'] ?? 0) * 100, 100)); ?>%" aria-valuenow="<?php echo esc(($behavior['avg_risk_score'] ?? 0) * 100); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Performance Insights -->
  <div class="card">
    <div class="card-header">
      <h5 class="mb-0">Performance Insights</h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6 col-lg-3 mb-4">
          <div class="card h-100 border-primary">
            <div class="card-body text-center">
              <h5 class="card-title text-primary">Detection Rate</h5>
              <h3 class="text-primary"><?php echo esc(round(($analytics['high_risk_transactions'] / max($analytics['total_transactions'], 1)) * 100, 2)); ?>%</h3>
              <p class="card-text text-muted">of transactions flagged as high risk</p>
            </div>
          </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4">
          <div class="card h-100 border-success">
            <div class="card-body text-center">
              <h5 class="card-title text-success">Block Rate</h5>
              <h3 class="text-success"><?php echo esc(round(($analytics['blocked_transactions'] / max($analytics['high_risk_transactions'], 1)) * 100, 2)); ?>%</h3>
              <p class="card-text text-muted">of high-risk transactions blocked</p>
            </div>
          </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4">
          <div class="card h-100 border-warning">
            <div class="card-body text-center">
              <h5 class="card-title text-warning">User Risk Rate</h5>
              <h3 class="text-warning"><?php echo esc(round(($analytics['suspicious_users'] / max($analytics['total_users'], 1)) * 100, 2)); ?>%</h3>
              <p class="card-text text-muted">of users flagged as suspicious</p>
            </div>
          </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4">
          <div class="card h-100 border-info">
            <div class="card-body text-center">
              <h5 class="card-title text-info">Alert Resolution</h5>
              <h3 class="text-info"><?php echo esc(round((($analytics['total_alerts'] - $analytics['unresolved_alerts']) / max($analytics['total_alerts'], 1)) * 100, 2)); ?>%</h3>
              <p class="card-text text-muted">of alerts resolved</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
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

  async function exportAnalytics() {
    const exportBtn = document.querySelector('button[onclick="exportAnalytics()"]');
    const originalText = exportBtn.innerHTML;
    exportBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Exporting...';
    exportBtn.disabled = true;

    try {
      const exportData = {
        timestamp: new Date().toISOString(),
        analytics: <?php echo json_encode($analytics); ?>,
        accuracy_metrics: <?php echo json_encode($accuracy_metrics); ?>,
        trends_count: <?php echo count($trends); ?>,
        top_factors_count: <?php echo count($top_factors); ?>,
        user_behavior_count: <?php echo count($user_behavior); ?>
      };

      const dataStr = JSON.stringify(exportData, null, 2);
      const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
      const exportFileDefaultName = `fraud_detection_analytics_${new Date().toISOString().split('T')[0]}.json`;

      const linkElement = document.createElement('a');
      linkElement.setAttribute('href', dataUri);
      linkElement.setAttribute('download', exportFileDefaultName);
      linkElement.click();

      exportBtn.innerHTML = originalText;
      exportBtn.disabled = false;
      alert('Analytics data exported successfully!');

    } catch (error) {
      console.error('Export failed:', error);
      exportBtn.innerHTML = originalText;
      exportBtn.disabled = false;
      alert('Failed to export data. Please try again.');
    }
  }
</script>
