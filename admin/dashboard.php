<?php
require_once __DIR__ . '/../api/db.php';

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
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AI Fraud Dashboard - Comprehensive Analytics</title>
  <style>
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; padding: 20px; background: #f8fafc; }
    .dashboard { max-width: 1400px; margin: 0 auto; }
    h1 { margin-top: 0; color: #1f2937; }
    .filters { margin-bottom: 20px; padding: 15px; background: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
    .pill { padding: 8px 16px; border-radius: 999px; font-size: 14px; background: #f3f4f6; text-decoration: none; color: #374151; margin-right: 8px; }
    .pill.active { background: #3b82f6; color: white; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 20px; }
    .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
    .stat-title { font-size: 14px; color: #6b7280; margin-bottom: 8px; }
    .stat-value { font-size: 24px; font-weight: bold; color: #1f2937; }
    .stat-subtitle { font-size: 12px; color: #9ca3af; }
    .alerts-section { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 20px; }
    .alert-item { padding: 12px; border-left: 4px solid #ef4444; background: #fef2f2; margin-bottom: 8px; border-radius: 4px; }
    .alert-high { border-left-color: #ef4444; background: #fef2f2; }
    .alert-medium { border-left-color: #f59e0b; background: #fffbeb; }
    .alert-low { border-left-color: #10b981; background: #ecfdf5; }
    table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
    th, td { padding: 12px; border-bottom: 1px solid #e5e7eb; text-align: left; }
    th { background: #f9fafb; font-weight: 600; color: #374151; }
    .chip { display: inline-block; margin: 2px; padding: 4px 8px; border-radius: 999px; background: #eef2ff; font-size: 12px; color: #3730a3; }
    .muted { color: #6b7280; font-size: 12px; }
    .score-high { color: #dc2626; font-weight: bold; }
    .score-medium { color: #ea580c; font-weight: bold; }
    .score-low { color: #16a34a; font-weight: bold; }
    .action-block { color: #dc2626; font-weight: bold; }
    .action-review { color: #ea580c; font-weight: bold; }
    .action-allow { color: #16a34a; font-weight: bold; }
  </style>
</head>
<body>
  <div class="dashboard">
    <h1>AI Fraud Detection Dashboard</h1>
    
    <div class="filters">
      <a href="?" class="pill <?php echo $type === '' ? 'active' : ''; ?>">All Events</a>
      <a href="?type=transaction" class="pill <?php echo $type === 'transaction' ? 'active' : ''; ?>">Transactions</a>
      <a href="?type=login" class="pill <?php echo $type === 'login' ? 'active' : ''; ?>">Logins</a>
      <a href="?type=return" class="pill <?php echo $type === 'return' ? 'active' : ''; ?>">Returns</a>
    </div>

    <div class="stats-grid">
      <?php foreach ($stats as $stat): ?>
      <div class="stat-card">
        <div class="stat-title"><?php echo esc(ucfirst($stat['entity_type'])) . ' - ' . esc(strtoupper($stat['risk_type'])); ?></div>
        <div class="stat-value"><?php echo esc($stat['total']); ?> events</div>
        <div class="stat-subtitle">
          Avg score: <?php echo esc(number_format($stat['avg_score'], 3)); ?> | 
          Blocked: <?php echo esc($stat['blocked_count']); ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($alerts)): ?>
    <div class="alerts-section">
      <h3>Recent Alerts</h3>
      <?php foreach ($alerts as $alert): 
        $severity_class = 'alert-' . $alert['severity'];
      ?>
      <div class="alert-item <?php echo $severity_class; ?>">
        <strong><?php echo esc(ucfirst($alert['entity_type'])); ?> Alert:</strong> 
        <?php echo esc($alert['message']); ?>
        <span class="muted">(Score: <?php echo esc(number_format($alert['score'], 3)); ?>)</span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <h3>Recent Risk Scores</h3>
    <table>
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
          <td><?php echo esc($r['id']); ?></td>
          <td><?php echo esc($r['entity_type']); ?></td>
          <td><?php echo esc($r['risk_type']); ?></td>
          <td class="<?php echo $score_class; ?>"><?php echo esc(number_format((float)$r['score'], 3)); ?></td>
          <td class="<?php echo $action_class; ?>"><?php echo esc($r['action']); ?></td>
          <td>
            <?php
              $factors = json_decode($r['top_factors'] ?? '[]', true) ?: [];
              foreach (array_slice($factors, 0, 3) as $f) {
                $feat = $f['feature'] ?? '';
                $contrib = isset($f['contribution']) ? number_format((float)$f['contribution'], 2) : '0.00';
                echo '<span class="chip">' . esc($feat . ': ' . $contrib) . '</span>';
              }
            ?>
          </td>
          <td class="muted"><?php echo esc($r['created_at']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>
</html>

