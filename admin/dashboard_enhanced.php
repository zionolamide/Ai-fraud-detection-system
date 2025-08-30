<?php
require_once __DIR__ . '/../api/db.php'; // Ensure database connection is established

function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$type = $_GET['type'] ?? '';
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

// Get overall statistics
$overall_stats = pdo()->query("
    SELECT 
        COUNT(*) as total_events,
        AVG(score) as overall_avg_score,
        SUM(CASE WHEN action IN ('block', 'lock', 'reject') THEN 1 ELSE 0 END) as total_blocked,
        COUNT(DISTINCT entity_id) as unique_entities
    FROM risk_scores
")->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AI Fraud Dashboard - Comprehensive Analytics</title>
  
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- Custom CSS -->
  <link rel="stylesheet" href="../ecommerce/assets/css/custom_enhanced.css">
  
  <style>
    :root {
      --admin-primary: #2c3e50;
      --admin-secondary: #34495e;
      --admin-accent: #3498db;
      --admin-success: #27ae60;
      --admin-warning: #f39c12;
      --admin-danger: #e74c3c;
    }
    
    .admin-dashboard {
      background: #f8fafc;
      min-height: 100vh;
    }
    
    .admin-header {
      background: var(--admin-primary);
      color: white;
      padding: 1rem 0;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .admin-sidebar {
      background: var(--admin-secondary);
      color: white;
      min-height: calc(100vh - 80px);
      padding: 0;
    }
    
    .admin-sidebar .nav-link {
      color: rgba(255,255,255,0.8);
      padding: 1rem 1.5rem;
      border-left: 3px solid transparent;
      transition: all 0.3s ease;
    }
    
    .admin-sidebar .nav-link:hover,
    .admin-sidebar .nav-link.active {
      color: white;
      background: rgba(255,255,255,0.1);
      border-left-color: var(--admin-accent);
    }
    
    .admin-sidebar .nav-link i {
      width: 20px;
      margin-right: 0.5rem;
    }
    
    .admin-content {
      padding: 2rem;
      background: white;
      min-height: calc(100vh - 80px);
    }
    
    .stat-card {
      background: white;
      border-radius: 15px;
      padding: 1.5rem;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      transition: transform 0.3s ease;
    }
    
    .stat-card:hover {
      transform: translateY(-5px);
    }
    
    .stat-icon {
      width: 50px;
      height: 50px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      margin-bottom: 1rem;
    }
    
    .stat-value {
      font-size: 2rem;
      font-weight: 800;
      margin-bottom: 0.5rem;
    }
    
    .stat-title {
      color: #6b7280;
      font-size: 0.875rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    
    .alert-item {
      border-radius: 10px;
      padding: 1rem;
      margin-bottom: 0.75rem;
      border-left: 4px solid;
      transition: all 0.3s ease;
    }
    
    .alert-item:hover {
      transform: translateX(5px);
    }
    
    .alert-high {
      border-left-color: var(--admin-danger);
      background: linear-gradient(135deg, #fee2e2 0%, #fef2f2 100%);
    }
    
    .alert-medium {
      border-left-color: var(--admin-warning);
      background: linear-gradient(135deg, #fef3c7 0%, #fffbeb 100%);
    }
    
    .alert-low {
      border-left-color: var(--admin-success);
      background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
    }
    
    .risk-table {
      background: white;
      border-radius: 15px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .risk-table th {
      background: var(--admin-primary);
      color: white;
      font-weight: 600;
      padding: 1rem;
    }
    
    .risk-table td {
      padding: 1rem;
      vertical-align: middle;
    }
    
    .score-badge {
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-weight: 600;
      font-size: 0.875rem;
    }
    
    .score-high {
      background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
      color: var(--admin-danger);
    }
    
    .score-medium {
      background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
      color: var(--admin-warning);
    }
    
    .score-low {
      background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
      color: var(--admin-success);
    }
    
    .action-badge {
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-weight: 600;
      font-size: 0.875rem;
    }
    
    .action-block {
      background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
      color: var(--admin-danger);
    }
    
    .action-review {
      background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
      color: var(--admin-warning);
    }
    
    .action-allow {
      background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
      color: var(--admin-success);
    }
    
    .factor-chip {
      display: inline-block;
      padding: 0.25rem 0.75rem;
      border-radius: 15px;
      background: #e5e7eb;
      color: #374151;
      font-size: 0.75rem;
      margin: 0.1rem;
      transition: all 0.3s ease;
    }
    
    .factor-chip:hover {
      background: #d1d5db;
      transform: scale(1.05);
    }
    
    .chart-container {
      background: white;
      border-radius: 15px;
      padding: 1.5rem;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    @media (max-width: 768px) {
      .admin-content {
        padding: 1rem;
      }
      
      .stat-value {
        font-size: 1.5rem;
      }
      
      .risk-table {
        font-size: 0.875rem;
      }
    }
  </style>
</head>
<body class="admin-dashboard">
  <!-- Header -->
  <header class="admin-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-md-6">
          <h1 class="h3 mb-0">
            <i class="fas fa-shield-alt me-2"></i>AI Fraud Detection Dashboard
          </h1>
        </div>
        <div class="col-md-6 text-end">
          <span class="badge bg-light text-dark">
            <i class="fas fa-user me-1"></i>Admin Panel
          </span>
        </div>
      </div>
    </div>
  </header>

  <div class="container-fluid">
    <div class="row">
      <!-- Sidebar -->
      <div class="col-md-3 col-lg-2 admin-sidebar">
        <nav class="nav flex-column py-3">
          <a href="?" class="nav-link <?php echo $type === '' ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i>Overview
          </a>
          <a href="?type=transaction" class="nav-link <?php echo $type === 'transaction' ? 'active' : ''; ?>">
            <i class="fas fa-exchange-alt"></i>Transactions
          </a>
          <a href="?type=login" class="nav-link <?php echo $type === 'login' ? 'active' : ''; ?>">
            <i class="fas fa-sign-in-alt"></i>Logins
          </a>
          <a href="?type=return" class="nav-link <?php echo $type === 'return' ? 'active' : ''; ?>">
            <i class="fas fa-undo"></i>Returns
          </a>
          <a href="../ecommerce/dashboard.php" class="nav-link">
            <i class="fas fa-store"></i>E-commerce
          </a>
          <a href="../ecommerce/banking.php" class="nav-link">
            <i class="fas fa-university"></i>Banking
          </a>
          <a href="logout.php" class="nav-link">
            <i class="fas fa-sign-out-alt"></i>Logout
          </a>
        </nav>
      </div>

      <!-- Main Content -->
      <div class="col-md-9 col-lg-10 admin-content">
        <!-- Overview Stats -->
        <div class="row mb-4">
          <div class="col-md-3 mb-3">
            <div class="stat-card">
              <div class="stat-icon bg-primary text-white">
                <i class="fas fa-chart-line"></i>
              </div>
              <div class="stat-value text-primary"><?php echo esc($overall_stats['total_events']); ?></div>
              <div class="stat-title">Total Events</div>
            </div>
          </div>
          <div class="col-md-3 mb-3">
            <div class="stat-card">
              <div class="stat-icon bg-success text-white">
                <i class="fas fa-percentage"></i>
              </div>
              <div class="stat-value text-success"><?php echo esc(number_format($overall_stats['overall_avg_score'] * 100, 1)); ?>%</div>
              <div class="stat-title">Avg Risk Score</div>
            </div>
          </div>
          <div class="col-md-3 mb-3">
            <div class="stat-card">
              <div class="stat-icon bg-warning text-white">
                <i class="fas fa-shield-alt"></i>
              </div>
              <div class="stat-value text-warning"><?php echo esc($overall_stats['total_blocked']); ?></div>
              <div class="stat-title">Blocked Events</div>
            </div>
          </div>
          <div class="col-md-3 mb-3">
            <div class="stat-card">
              <div class="stat-icon bg-info text-white">
                <i class="fas fa-users"></i>
              </div>
              <div class="stat-value text-info"><?php echo esc($overall_stats['unique_entities']); ?></div>
              <div class="stat-title">Unique Entities</div>
            </div>
          </div>
        </div>

        <!-- Statistics Grid -->
        <div class="row mb-4">
          <?php foreach ($stats as $stat): ?>
          <div class="col-md-4 mb-3">
            <div class="stat-card">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="stat-title"><?php echo esc(ucfirst($stat['entity_type'])) . ' - ' . esc(strtoupper($stat['risk_type'])); ?></div>
                  <div class="stat-value"><?php echo esc($stat['total']); ?></div>
                  <div class="text-white-50 small">
                    Avg: <?php echo esc(number_format($stat['avg_score'], 3)); ?> | 
                    Blocked: <?php echo esc($stat['blocked_count']); ?>
                  </div>
                </div>
                <div class="text-end">
                  <?php if ($stat['entity_type'] === 'transaction'): ?>
                    <i class="fas fa-exchange-alt fa-2x text-primary opacity-25"></i>
                  <?php elseif ($stat['entity_type'] === 'login'): ?>
                    <i class="fas fa-sign-in-alt fa-2x text-info opacity-25"></i>
                  <?php else: ?>
                    <i class="fas fa-undo fa-2x text-warning opacity-25"></i>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- Recent Alerts -->
        <?php if (!empty($alerts)): ?>
        <div class="row mb-4">
          <div class="col-12">
            <div class="chart-container">
              <h4 class="mb-3">
                <i class="fas fa-bell me-2 text-warning"></i>Recent Alerts
              </h4>
              <?php foreach ($alerts as $alert): 
                $severity_class = 'alert-' . $alert['severity'];
              ?>
              <div class="alert-item <?php echo $severity_class; ?>">
                <div class="d-flex justify-content-between align-items-start">
                  <div>
                    <strong><?php echo esc(ucfirst($alert['entity_type'])); ?> Alert:</strong> 
                    <?php echo esc($alert['message']); ?>
                    <br>
                    <small class="text-white-50">
                      Score: <?php echo esc(number_format($alert['score'], 3)); ?> | 
                      <?php echo esc($alert['created_at']); ?>
                    </small>
                  </div>
                  <div>
                    <?php if ($alert['severity'] === 'high'): ?>
                      <span class="badge bg-danger">HIGH</span>
                    <?php elseif ($alert['severity'] === 'medium'): ?>
                      <span class="badge bg-warning">MEDIUM</span>
                    <?php else: ?>
                      <span class="badge bg-success">LOW</span>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <!-- Risk Scores Table -->
        <div class="row">
          <div class="col-12">
            <div class="risk-table">
              <h4 class="mb-3">
                <i class="fas fa-list me-2 text-primary"></i>Recent Risk Scores
              </h4>
              <div class="table-responsive">
                <table class="table table-hover">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Type</th>
                      <th>Risk</th>
                      <th>Score</th>
                      <th>Action</th>
                      <th>Top Factors</th>
                      <th>When</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php foreach ($rows as $r): 
                    $score_class = '';
                    if ($r['score'] >= 0.8) $score_class = 'score-high';
                    elseif ($r['score'] >= 0.5) $score_class = 'score-medium';
                    else $score_class = 'score-low';
                    
                    $action_class = 'action-' . $r['action'];
                  ?>
                    <tr>
                      <td><strong>#<?php echo esc($r['id']); ?></strong></td>
                      <td>
                        <span class="badge bg-primary"><?php echo esc($r['entity_type']); ?></span>
                      </td>
                      <td>
                        <span class="badge bg-secondary"><?php echo esc($r['risk_type']); ?></span>
                      </td>
                      <td>
                        <span class="score-badge <?php echo $score_class; ?>">
                          <?php echo esc(number_format((float)$r['score'], 3)); ?>
                        </span>
                      </td>
                      <td>
                        <span class="action-badge <?php echo $action_class; ?>">
                          <?php echo esc(ucfirst($r['action'])); ?>
                        </span>
                      </td>
                      <td>
                        <?php
                          $factors = json_decode($r['top_factors'] ?? '[]', true) ?: [];
                          foreach (array_slice($factors, 0, 3) as $f) {
                            $feat = $f['feature'] ?? '';
                            $contrib = isset($f['contribution']) ? number_format((float)$f['contribution'], 2) : '0.00';
                            echo '<span class="factor-chip">' . esc($feat . ': ' . $contrib) . '</span>';
                          }
                        ?>
                      </td>
                      <td class="text-muted">
                        <small><?php echo esc($r['created_at']); ?></small>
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
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  
  <!-- Font Awesome -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
  
  <script>
    // Auto refresh data every 30 seconds
    setInterval(() => {
      console.log('Refreshing dashboard data...');
      // In a real implementation, this would fetch new data via AJAX
    }, 30000);
    
    // Add smooth scrolling for sidebar links
    document.querySelectorAll('.admin-sidebar .nav-link').forEach(link => {
      link.addEventListener('click', (e) => {
        if (link.getAttribute('href').startsWith('#')) {
          e.preventDefault();
          const target = document.querySelector(link.getAttribute('href'));
          if (target) {
            target.scrollIntoView({ behavior: 'smooth' });
          }
        }
      });
    });
  </script>
</body>
</html>
