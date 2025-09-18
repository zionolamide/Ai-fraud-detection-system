<?php
require_once __DIR__ . '/../api/db.php';
require_once __DIR__ . '/../api/security.php';

function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$alertId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($alertId <= 0) { echo 'Invalid alert ID'; exit; }

// Fetch alert with linked risk score and optional user
$stmt = pdo()->prepare("SELECT a.*, r.entity_type, r.risk_type, r.score, r.action, r.top_factors, r.entity_id,
                               u.first_name, u.last_name, u.email_hash
                        FROM alerts a
                        JOIN risk_scores r ON a.risk_score_id = r.id
                        LEFT JOIN users u ON r.entity_id = u.id
                        WHERE a.id = ? LIMIT 1");
$stmt->execute([$alertId]);
$alert = $stmt->fetch();
if (!$alert) { echo 'Alert not found'; exit; }

// Decode top factors
$topFactors = [];
if (!empty($alert['top_factors'])) {
  $decoded = json_decode($alert['top_factors'], true);
  if (is_array($decoded)) { $topFactors = $decoded; }
}
?><?php $activePage = 'alerts'; include __DIR__ . '/includes/layout.php'; ?>

<div class="container-fluid">
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white">
        <h2 class="h4 mb-0"><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Alert #<?php echo esc($alert['id']); ?></h2>
      </div>
      <div class="card-body">
        <div class="alert alert-<?php echo ($alert['severity'] ?? 'medium') === 'high' ? 'danger' : (($alert['severity'] ?? 'medium') === 'low' ? 'info' : 'warning'); ?> mb-3">
          <i class="fas fa-info-circle me-2"></i><?php echo esc($alert['message'] ?? ''); ?>
        </div>

        <div class="row">
          <div class="col-md-6">
            <h6 class="text-muted mb-3">Alert Details</h6>
            <p class="mb-2"><strong>Type:</strong> <span class="badge bg-primary"><?php echo esc(ucfirst($alert['entity_type'])); ?></span></p>
            <p class="mb-2"><strong>Risk Type:</strong> <span class="badge bg-secondary"><?php echo esc(ucfirst($alert['risk_type'])); ?></span></p>
            <p class="mb-2"><strong>Severity:</strong> <span class="badge bg-<?php echo ($alert['severity'] ?? 'medium') === 'high' ? 'danger' : (($alert['severity'] ?? 'medium') === 'low' ? 'info' : 'warning'); ?>"><?php echo esc(ucfirst($alert['severity'] ?? 'medium')); ?></span></p>
            <p class="mb-0"><strong>Status:</strong> <span class="badge bg-<?php echo ($alert['status'] ?? 'active') === 'resolved' ? 'success' : 'warning'; ?>"><?php echo esc(ucfirst($alert['status'] ?? 'active')); ?></span></p>
          </div>
          <div class="col-md-6">
            <h6 class="text-muted mb-3">Risk Assessment</h6>
            <p class="mb-2"><strong>Risk Score:</strong> <span class="h5 <?php echo $alert['score'] >= 0.8 ? 'text-danger' : ($alert['score'] >= 0.5 ? 'text-warning' : 'text-success'); ?>"><?php echo esc(number_format($alert['score'], 3)); ?></span></p>
            <p class="mb-2"><strong>Recommended Action:</strong> <span class="badge bg-info"><?php echo esc(ucfirst($alert['action'])); ?></span></p>
            <p class="mb-0"><strong>Created:</strong> <?php echo esc(date('M d, Y H:i', strtotime($alert['created_at']))); ?></p>
          </div>
        </div>
      </div>
    </div>

    <?php if (!empty($alert['first_name'])): ?>
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white">
        <h3 class="h5 mb-0"><i class="fas fa-user me-2 text-info"></i>User Information</h3>
      </div>
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col-auto">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
              <i class="fas fa-user fa-lg"></i>
            </div>
          </div>
          <div class="col">
            <h6 class="mb-1"><?php echo esc($alert['first_name'] . ' ' . $alert['last_name']); ?></h6>
            <small class="text-muted">Email Hash: <code><?php echo esc($alert['email_hash']); ?></code></small>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white">
        <h3 class="h5 mb-0"><i class="fas fa-chart-bar me-2 text-success"></i>Top Risk Factors</h3>
      </div>
      <div class="card-body">
        <?php if ($topFactors): ?>
          <div class="row">
            <?php foreach ($topFactors as $f): ?>
              <div class="col-md-6 col-lg-4 mb-2">
                <div class="d-flex align-items-center p-2 bg-light rounded">
                  <i class="fas fa-exclamation-circle text-warning me-2"></i>
                  <small class="mb-0">
                    <strong><?php echo esc($f['feature'] ?? 'factor'); ?>:</strong>
                    <?php echo esc(number_format((float)($f['contribution'] ?? 0), 3)); ?>
                  </small>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="text-center py-4">
            <i class="fas fa-info-circle fa-3x text-muted mb-3"></i>
            <p class="text-muted mb-0">No risk factors were recorded for this alert.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-header bg-white">
        <h3 class="h5 mb-0"><i class="fas fa-cogs me-2 text-secondary"></i>Actions</h3>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4">
            <button class="btn btn-success w-100" onclick="resolveAlert(<?php echo (int)$alert['id']; ?>)">
              <i class="fas fa-check me-2"></i>Resolve Alert
            </button>
          </div>
          <div class="col-md-4">
            <button class="btn btn-danger w-100" onclick="blockUser(<?php echo (int)($alert['entity_id'] ?? 0); ?>)">
              <i class="fas fa-ban me-2"></i>Block User
            </button>
          </div>
          <div class="col-md-4">
            <a href="alerts.php" class="btn btn-primary w-100">
              <i class="fas fa-arrow-left me-2"></i>Back to Alerts
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
async function resolveAlert(alertId) {
  if (!confirm('Mark this alert as resolved?')) return;
  const res = await fetch('../api/admin_actions.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'resolve_alert', alert_id: alertId })
  });
  const data = await res.json();
  if (data.success) { alert('Alert resolved'); location.reload(); }
  else { alert('Failed: ' + (data.error || 'Unknown error')); }
}

async function blockUser(userId) {
  if (!userId) return alert('No user linked to this alert.');
  if (!confirm('Block this user?')) return;
  const res = await fetch('../api/admin_actions.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'block_user', user_id: userId })
  });
  const data = await res.json();
  if (data.success) { alert('User blocked'); location.reload(); }
  else { alert('Failed: ' + (data.error || 'Unknown error')); }
}
</script>
