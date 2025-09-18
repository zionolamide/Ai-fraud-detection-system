
<?php
// Common admin layout file with Bootstrap and navbar/sidebar including logout
// Usage: set $activePage before including this file in admin pages

function asset_url(string $relativePath): string {
  static $prefix = null;
  if ($prefix !== null) {
    return $prefix . $relativePath;
  }
  $candidates = [
    '',
    '/Ai-fraud-detection-system',
    '/Ai-fraud-detection-system/src',
    '/Ai-fraud-detection-system/ecommerce',
  ];
  $docRoot = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
  foreach ($candidates as $cand) {
    $fsPath = $docRoot . $cand . $relativePath;
    if (@file_exists($fsPath)) {
      $prefix = $cand;
      return $prefix . $relativePath;
    }
  }
  $prefix = '';
  return $relativePath;
}

// Get current script name for active nav highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin Panel - AI Fraud Detection</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <!-- Font Awesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
  <!-- Consolidated Admin CSS -->
  <link rel="stylesheet" href="<?php echo asset_url('/assets/css/admin_consolidated.css'); ?>">
  <link rel="stylesheet" href="<?php echo asset_url('/ecommerce/assets/css/admin_ui_components.css'); ?>">

</head>
<body>
  <div class="admin-layout">
    <!-- Sidebar -->
    <div class="sidebar-wrapper" id="sidebarWrapper">
      <?php include __DIR__ . '/sidebar.php'; ?>
    </div>

    <!-- Main Content Wrapper -->
    <div class="main-content" id="mainContent">
      <!-- Top Navbar -->
      <nav class="navbar" role="navigation" aria-label="Main navigation">
        <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle navigation menu" aria-expanded="false">
          <i class="fas fa-bars" aria-hidden="true"></i>
          <span class="sr-only">Menu</span>
        </button>

        <h4 class="navbar-title">AI Fraud Detection Admin Panel</h4>

        <div class="navbar-actions">
          <a href="logout.php" class="btn btn-outline-danger logout-btn" aria-label="Logout from admin panel">
            <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
            <span class="btn-text">Logout</span>
          </a>
        </div>
      </nav>

      <!-- Mobile Overlay -->
      <div class="mobile-overlay" id="mobileOverlay" aria-hidden="true"></div>

      <!-- Main Content -->
      <main class="content">
        <h1 class="page-title">
          <?php
          $pageTitles = [
            'dashboard' => 'Dashboard',
            'manage_users' => 'Manage Users',
            'products' => 'Products Management',
            'orders' => 'Orders Management',
            'alerts' => 'Fraud Alerts',
            'analytics' => 'Analytics Dashboard',
            'mock_credit_cards' => 'Credit Cards'
          ];
          echo $pageTitles[$activePage] ?? 'Admin Panel';
          ?>
        </h1>

        <!-- Placeholder for toast notifications -->
        <div id="toastContainer" class="toast-container"></div>

        <!-- Placeholder for progress bars -->
        <div id="progressContainer" class="progress-container" style="display:none;">
          <div class="progress-bar" style="width: 0%;"></div>
        </div>

        <!-- Page content will be inserted here by individual pages -->

      </main>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <!-- Chart.js for analytics -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <!-- Admin UI Components JS -->
  <script src="<?php echo asset_url('/ecommerce/assets/js/admin_ui_components.js'); ?>"></script>
  <script src="<?php echo asset_url('/ecommerce/assets/js/account_protection_widget.js'); ?>"></script>

  <script>
  </script>
</body>
</html>
