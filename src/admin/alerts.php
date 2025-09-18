<?php
session_start();
require_once __DIR__ . '/../../../api/db.php';
require_once __DIR__ . '/../../../api/security.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header('Location: ../../../index.php');
    exit();
}

function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Set active page for sidebar
$activePage = 'alerts';

// Get fraud alerts with detailed information
$alerts = pdo()->query("
    SELECT a.*, r.entity_type, r.risk_type, r.score, r.action, r.top_factors,
           u.first_name, u.last_name, u.email_hash
    FROM alerts a
    JOIN risk_scores r ON a.risk_score_id = r.id
    LEFT JOIN users u ON r.entity_id = u.id
    ORDER BY a.created_at DESC
    LIMIT 100
")->fetchAll();

// Get alert statistics
$alert_stats = [
    'total_alerts' => pdo()->query("SELECT COUNT(*) as count FROM alerts")->fetch()['count'] ?? 0,
    'high_severity' => pdo()->query("SELECT COUNT(*) as count FROM alerts WHERE severity='high'")->fetch()['count'] ?? 0,
    'medium_severity' => pdo()->query("SELECT COUNT(*) as count FROM alerts WHERE severity='med'")->fetch()['count'] ?? 0,
    'low_severity' => pdo()->query("SELECT COUNT(*) as count FROM alerts WHERE severity='low'")->fetch()['count'] ?? 0,
];

$activePage = 'alerts';
include __DIR__ . '/includes/layout.php';
?>

<div class="container-fluid">
    <!-- Page Header with Summary Banner -->
    <div class="card bg-primary text-white mb-4 shadow">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="m-0 fs-2"><i class="fas fa-shield-alt me-2"></i>Fraud Alerts Dashboard</h1>
                    <p class="mt-2 mb-0 opacity-75">Monitor and manage potential fraud activities in real-time</p>
                </div>
                <div>
                    <button class="btn btn-light" onclick="refreshAlerts()"><i class="fas fa-sync-alt me-2"></i> Refresh</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert Summary Section -->
    <div class="row mb-4 g-3">
      <div class="col-12 col-lg-8">
        <!-- Alert Statistics Cards -->
        <div class="row g-3">
          <div class="col-12 col-sm-6 col-lg-6">
            <div class="card h-100 shadow-sm border-0 hover-lift">
              <div class="card-body d-flex align-items-center p-3">
                <div class="stat-icon bg-primary bg-opacity-10 rounded-circle p-3 me-3">
                  <i class="fas fa-bell fa-2x text-primary"></i>
                </div>
                <div class="flex-grow-1">
                  <div class="stat-value h3 fw-bold mb-1 text-primary"><?php echo esc($alert_stats['total_alerts']); ?></div>
                  <div class="stat-title fs-6 opacity-90 text-muted">Total Alerts</div>
                  <div class="stat-subtitle small text-muted">All alerts</div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-12 col-sm-6 col-lg-6">
            <div class="card h-100 shadow-sm border-0 hover-lift">
              <div class="card-body d-flex align-items-center p-3">
                <div class="stat-icon bg-danger bg-opacity-10 rounded-circle p-3 me-3">
                  <i class="fas fa-exclamation-circle fa-2x text-danger"></i>
                </div>
                <div class="flex-grow-1">
                  <div class="stat-value h3 fw-bold mb-1 text-danger"><?php echo esc($alert_stats['high_severity']); ?></div>
                  <div class="stat-title fs-6 opacity-90 text-muted">High Severity</div>
                  <div class="stat-subtitle small text-muted">Critical alerts</div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-12 col-sm-6 col-lg-6">
            <div class="card h-100 shadow-sm border-0 hover-lift">
              <div class="card-body d-flex align-items-center p-3">
                <div class="stat-icon bg-warning bg-opacity-10 rounded-circle p-3 me-3">
                  <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                </div>
                <div class="flex-grow-1">
                  <div class="stat-value h3 fw-bold mb-1 text-warning"><?php echo esc($alert_stats['medium_severity']); ?></div>
                  <div class="stat-title fs-6 opacity-90 text-muted">Medium Severity</div>
                  <div class="stat-subtitle small text-muted">Moderate alerts</div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-12 col-sm-6 col-lg-6">
            <div class="card h-100 shadow-sm border-0 hover-lift">
              <div class="card-body d-flex align-items-center p-3">
                <div class="stat-icon bg-success bg-opacity-10 rounded-circle p-3 me-3">
                  <i class="fas fa-info-circle fa-2x text-success"></i>
                </div>
                <div class="flex-grow-1">
                  <div class="stat-value h3 fw-bold mb-1 text-success"><?php echo esc($alert_stats['low_severity']); ?></div>
                  <div class="stat-title fs-6 opacity-90 text-muted">Low Severity</div>
                  <div class="stat-subtitle small text-muted">Minor alerts</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <!-- System Status Card -->
        <div class="card h-100 shadow-sm">
          <div class="card-header bg-white">
            <h5 class="m-0"><i class="fas fa-heartbeat me-2 text-danger"></i>System Status</h5>
          </div>
          <div class="card-body">
            <?php if ($alert_stats['high_severity'] > 0): ?>
              <div class="alert alert-danger mb-3">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong><?php echo esc($alert_stats['high_severity']); ?> high severity alerts</strong> require immediate attention
              </div>
            <?php elseif ($alert_stats['medium_severity'] > 0): ?>
              <div class="alert alert-warning mb-3">
                <i class="fas fa-exclamation-circle me-2"></i>
                <strong><?php echo esc($alert_stats['medium_severity']); ?> medium severity alerts</strong> need review
              </div>
            <?php else: ?>
              <div class="alert alert-success mb-3">
                <i class="fas fa-check-circle me-2"></i>
                <strong>All systems normal</strong> - No critical alerts detected
              </div>
            <?php endif; ?>
            
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span>System Protection</span>
              <span class="badge bg-success">Active</span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span>Last Scan</span>
              <span><?php echo date('M d, Y H:i'); ?></span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <span>AI Model</span>
              <span class="badge bg-primary">v2.1.4</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Recent Alerts -->
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h2 class="m-0 fs-4"><i class="fas fa-bell me-2 text-primary"></i>Recent Fraud Alerts</h2>
        <div class="d-flex gap-2 align-items-center">
          <span class="badge bg-primary rounded-pill px-3"><?php echo count($alerts); ?> alerts</span>
          <button onclick="toggleBulkActions()" class="btn btn-sm btn-warning" id="bulkActionsBtn" style="display: none;">
            <i class="fas fa-tasks me-1"></i> Bulk Actions
          </button>
        </div>
      </div>

      <!-- Bulk Actions Bar (Hidden by default) -->
      <div class="bulk-actions-bar mb-3 mx-3" id="bulkActionsBar" style="display: none;">
        <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded">
          <div>
            <span id="selectedCount">0</span> alerts selected
          </div>
          <div class="d-flex gap-2">
            <button onclick="selectAllAlerts()" class="btn btn-sm btn-outline-secondary">
              <i class="fas fa-check-square me-1"></i> Select All
            </button>
            <button onclick="bulkResolveAlerts()" class="btn btn-sm btn-success">
              <i class="fas fa-check me-1"></i> Resolve Selected
            </button>
            <button onclick="bulkDismissAlerts()" class="btn btn-sm btn-danger">
              <i class="fas fa-times me-1"></i> Dismiss Selected
            </button>
          </div>
        </div>
      </div>

      <div class="card-body p-3">
        <?php if (!empty($alerts)): ?>
          <?php foreach ($alerts as $alert):
            $severity_class = 'severity-' . ($alert['severity'] ?? 'medium');
            $score_class = $alert['score'] >= 0.8 ? 'score-high' : ($alert['score'] >= 0.5 ? 'score-medium' : 'score-low');
            $severity_badge = $alert['severity'] === 'high' ? 'danger' : ($alert['severity'] === 'med' ? 'warning' : 'success');
            $severity_icon = $alert['severity'] === 'high' ? 'exclamation-circle' : ($alert['severity'] === 'med' ? 'exclamation-triangle' : 'info-circle');
            $priority = $alert['score'] >= 0.8 ? 'high' : ($alert['score'] >= 0.5 ? 'medium' : 'low');
          ?>
          <div class="alert-item <?php echo $severity_class; ?> mb-3 shadow-sm rounded border-start border-5 border-<?php echo $severity_badge; ?> alert-priority-<?php echo $priority; ?>" data-alert-id="<?php echo esc($alert['id']); ?>" data-priority="<?php echo $priority; ?>">
            <div class="row g-0">
              <div class="col-md-8 p-3">
                <!-- Checkbox for bulk actions -->
                <div class="form-check d-inline-block me-3" style="display: none;" id="checkbox-<?php echo esc($alert['id']); ?>">
                  <input class="form-check-input alert-checkbox" type="checkbox" value="<?php echo esc($alert['id']); ?>" id="check-<?php echo esc($alert['id']); ?>">
                  <label class="form-check-label" for="check-<?php echo esc($alert['id']); ?>"></label>
                </div>

                <div class="d-flex align-items-center mb-2">
                  <i class="fas fa-<?php echo $severity_icon; ?> me-2 text-<?php echo $severity_badge; ?> fa-lg"></i>
                  <h5 class="mb-0 fw-bold"><?php echo esc(ucfirst($alert['entity_type'])); ?> Alert</h5>
                  <span class="badge bg-<?php echo $severity_badge; ?> ms-2 rounded-pill px-3">
                    <i class="fas fa-chart-line me-1"></i><?php echo esc(number_format($alert['score'], 3)); ?>
                  </span>
                  <?php if ($alert['score'] >= 0.8): ?>
                    <span class="badge bg-danger rounded-pill">
                      <i class="fas fa-exclamation-triangle me-1"></i>High Priority
                    </span>
                  <?php endif; ?>
                </div>
                <p class="mb-3 alert-message bg-light p-2 rounded text-muted"><?php echo esc($alert['message']); ?></p>
                <div class="d-flex flex-wrap gap-3 mb-2">
                  <div class="d-flex align-items-center">
                    <i class="fas fa-user-circle me-1 text-primary"></i>
                    <span class="fw-medium"><?php echo esc(($alert['first_name'] ?? 'Unknown') . ' ' . ($alert['last_name'] ?? '')); ?></span>
                  </div>
                  <div class="d-flex align-items-center">
                    <i class="fas fa-chart-line me-1 text-primary"></i>
                    <span>Risk Score: <span class="<?php echo $score_class; ?> fw-bold"><?php echo esc(number_format($alert['score'], 3)); ?></span></span>
                  </div>
                  <div class="d-flex align-items-center">
                    <i class="fas fa-clock me-1 text-primary"></i>
                    <span><?php echo esc(date('M d, Y H:i', strtotime($alert['created_at']))); ?></span>
                  </div>
                </div>
                <div class="d-flex align-items-center mb-2">
                  <i class="fas fa-shield-alt me-1 text-primary"></i>
                  <span>Action Taken: <span class="fw-medium"><?php echo esc($alert['action']); ?></span></span>
                </div>
                <?php if (!empty($alert['top_factors'])): ?>
                <div class="mt-2">
                  <div class="d-flex align-items-center mb-1">
                    <i class="fas fa-list-ul me-1 text-primary"></i>
                    <strong>Risk Factors:</strong>
                  </div>
                  <div class="d-flex flex-wrap gap-1">
                    <?php foreach(explode(',', $alert['top_factors']) as $factor): ?>
                      <span class="chip bg-light text-primary px-2 py-1 rounded-pill"><?php echo esc(trim($factor)); ?></span>
                    <?php endforeach; ?>
                  </div>
                </div>
                <?php endif; ?>
              </div>
              <div class="col-md-4 bg-light p-3 d-flex flex-column justify-content-center rounded-end">
                <div class="d-grid gap-2">
                  <button class="btn btn-primary" onclick="viewAlert(<?php echo $alert['id']; ?>)" data-bs-toggle="tooltip" title="View alert details">
                    <i class="fas fa-search me-2"></i> View Details
                  </button>
                  <button class="btn btn-outline-success" onclick="resolveAlert(<?php echo $alert['id']; ?>)" data-bs-toggle="tooltip" title="Mark as resolved">
                    <i class="fas fa-check me-2"></i> Resolve
                  </button>
                  <button class="btn btn-outline-danger" onclick="blockUser(<?php echo (int)($alert['entity_id'] ?? 0); ?>)" data-bs-toggle="tooltip" title="Block user">
                    <i class="fas fa-ban me-2"></i> Block User
                  </button>
                  <div class="dropdown mt-2">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                      <i class="fas fa-ellipsis-v me-1"></i> More Actions
                    </button>
                    <ul class="dropdown-menu w-100">
                      <li><a class="dropdown-item" href="#" onclick="viewAlert(<?php echo $alert['id']; ?>)"><i class="fas fa-eye me-2"></i>View Details</a></li>
                      <li><a class="dropdown-item" href="#" onclick="resolveAlert(<?php echo $alert['id']; ?>)"><i class="fas fa-check me-2"></i>Resolve</a></li>
                      <li><a class="dropdown-item" href="#" onclick="dismissAlert(<?php echo $alert['id']; ?>)"><i class="fas fa-times me-2"></i>Dismiss</a></li>
                      <li><hr class="dropdown-divider"></li>
                      <li><a class="dropdown-item" href="#" onclick="exportSingleAlert(<?php echo $alert['id']; ?>)"><i class="fas fa-download me-2"></i>Export</a></li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="text-center py-5">
            <div class="mb-4">
              <i class="fas fa-shield-alt fa-4x text-success mb-3"></i>
              <h4 class="text-success">No Active Alerts</h4>
              <p class="text-muted">All systems are operating normally. No fraud alerts to display at this time.</p>
            </div>
            <div class="d-flex justify-content-center gap-2">
              <button onclick="refreshAlerts()" class="btn btn-primary">
                <i class="fas fa-sync-alt me-2"></i>Refresh Alerts
              </button>
              <button onclick="viewAlertHistory()" class="btn btn-outline-secondary">
                <i class="fas fa-history me-2"></i>View History
              </button>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Detailed Alerts Table -->
    <div class="card shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h2 class="m-0 fs-4"><i class="fas fa-table me-2 text-primary"></i>All Fraud Alerts</h2>
        <div>
          <button class="btn btn-sm btn-outline-primary me-2" id="exportBtn" onclick="exportAlerts()">
            <i class="fas fa-download me-1"></i> Export
          </button>
          <button class="btn btn-sm btn-primary" onclick="refreshAlerts()">
            <i class="fas fa-sync-alt me-1"></i> Refresh
          </button>
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-striped align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="fw-bold ps-3">ID</th>
                <th class="fw-bold">Type</th>
                <th class="fw-bold">Severity</th>
                <th class="fw-bold" width="30%">Message</th>
                <th class="fw-bold">User</th>
                <th class="fw-bold">Date</th>
                <th class="fw-bold text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($alerts)): ?>
                <?php foreach ($alerts as $alert): ?>
                <tr>
                  <td class="fw-medium ps-3"><?php echo esc($alert['id']); ?></td>
                  <td>
                    <span class="d-flex align-items-center text-nowrap">
                      <i class="fas fa-<?php echo $alert['entity_type'] === 'user' ? 'user' : 'shopping-cart'; ?> me-2 text-secondary"></i>
                      <?php echo esc(ucfirst($alert['entity_type'])); ?>
                    </span>
                  </td>
                  <td>
                    <span class="badge bg-<?php echo $alert['severity'] === 'high' ? 'danger' : ($alert['severity'] === 'med' ? 'warning' : 'success'); ?> text-white rounded-pill px-3">
                      <?php echo esc(ucfirst($alert['severity'])); ?>
                    </span>
                  </td>
                  <td>
                    <div class="text-truncate" style="max-width: 300px;">
                      <?php echo esc(substr($alert['message'], 0, 50)) . (strlen($alert['message']) > 50 ? '...' : ''); ?>
                    </div>
                  </td>
                  <td>
                    <span class="d-flex align-items-center">
                      <div class="avatar-circle bg-primary text-white me-2">
                        <?php echo strtoupper(substr(($alert['first_name'] ?? 'U'), 0, 1)); ?>
                      </div>
                      <?php echo esc(($alert['first_name'] ?? 'Unknown') . ' ' . ($alert['last_name'] ?? '')); ?>
                    </span>
                  </td>
                  <td>
                    <div class="d-flex align-items-center">
                      <i class="far fa-calendar-alt me-2 text-secondary"></i>
                      <span><?php echo esc(date('M d, Y', strtotime($alert['created_at']))); ?></span>
                    </div>
                    <small class="text-muted"><?php echo esc(date('H:i', strtotime($alert['created_at']))); ?></small>
                  </td>
                  <td>
                    <div class="d-flex justify-content-center gap-1">
                      <button class="btn btn-sm btn-primary" onclick="viewAlert(<?php echo $alert['id']; ?>)" title="View Details">
                        <i class="fas fa-search"></i>
                      </button>
                      <button class="btn btn-sm btn-success" onclick="resolveAlert(<?php echo $alert['id']; ?>)" title="Resolve Alert">
                        <i class="fas fa-check"></i>
                      </button>
                      <button class="btn btn-sm btn-danger" onclick="blockUser(<?php echo (int)($alert['entity_id'] ?? 0); ?>)" title="Block User">
                        <i class="fas fa-ban"></i>
                      </button>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="text-center py-4">
                    <div class="py-3">
                      <i class="fas fa-check-circle text-success fa-2x mb-3"></i>
                      <p class="mb-0 text-muted">No alerts found in the system</p>
                    </div>
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2">
        <div class="text-muted small">Showing all alerts</div>
        <div>
          <nav aria-label="Page navigation">
            <ul class="pagination pagination-sm mb-0">
              <li class="page-item disabled"><a class="page-link" href="#">Previous</a></li>
              <li class="page-item active"><a class="page-link" href="#">1</a></li>
              <li class="page-item"><a class="page-link" href="#">2</a></li>
              <li class="page-item"><a class="page-link" href="#">3</a></li>
              <li class="page-item"><a class="page-link" href="#">Next</a></li>
            </ul>
          </nav>
        </div>
      </div>
    </div>
</div>

<!-- Alert Details Modal -->
<div class="modal fade" id="alertDetailsModal" tabindex="-1" aria-labelledby="alertDetailsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="alertDetailsModalLabel"><i class="fas fa-shield-alt me-2"></i>Alert Details</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4" id="alertDetailsContent">
        <div class="text-center py-5">
          <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
          </div>
          <p class="mt-3 text-muted">Loading alert details...</p>
        </div>
      </div>
      <div class="modal-footer d-flex justify-content-between">
        <div>
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
            <i class="fas fa-times me-2"></i>Close
          </button>
        </div>
        <div>
          <button type="button" class="btn btn-success me-2" id="resolveAlertBtn">
            <i class="fas fa-check me-2"></i>Mark as Resolved
          </button>
          <button type="button" class="btn btn-danger" id="blockUserBtn">
            <i class="fas fa-ban me-2"></i>Block User
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="../../assets/js/alerts.js"></script>
