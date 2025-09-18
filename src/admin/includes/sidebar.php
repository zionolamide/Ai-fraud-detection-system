<?php
// Shared admin sidebar. Set $activePage in each file before including.
if (!isset($activePage)) { $activePage = ''; }
function esc_sidebar($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$basePath = '/Ai-fraud-detection-system/ecommerce/admin/';
?>
<div class="admin-sidebar" id="sidebar" role="navigation" aria-label="Admin sidebar navigation">
  <div class="sidebar-header">
    <div class="sidebar-brand">
      <div class="brand-icon" aria-hidden="true">
        <i class="fas fa-shield-alt"></i>
      </div>
      <div class="brand-text">
        <h5 class="brand-title">Admin Panel</h5>
        <p class="brand-subtitle">AI Fraud Detection</p>
      </div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section">
      <div class="nav-section-title">Main</div>
      <a href="<?php echo esc_sidebar($basePath . 'dashboard.php'); ?>" class="nav-link <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>">
        <div class="nav-icon">
          <i class="fas fa-tachometer-alt"></i>
        </div>
        <span class="nav-text">Dashboard</span>
        <?php if ($activePage === 'dashboard'): ?>
          <div class="nav-indicator"></div>
        <?php endif; ?>
      </a>
      <a href="<?php echo esc_sidebar($basePath . 'manage_users.php'); ?>" class="nav-link <?php echo $activePage === 'manage_users' ? 'active' : ''; ?>">
        <div class="nav-icon">
          <i class="fas fa-users"></i>
        </div>
        <span class="nav-text">Manage Users</span>
        <?php if ($activePage === 'manage_users'): ?>
          <div class="nav-indicator"></div>
        <?php endif; ?>
      </a>
      <a href="<?php echo esc_sidebar($basePath . 'orders.php'); ?>" class="nav-link <?php echo $activePage === 'orders' ? 'active' : ''; ?>">
        <div class="nav-icon">
          <i class="fas fa-shopping-cart"></i>
        </div>
        <span class="nav-text">Orders</span>
        <?php if ($activePage === 'orders'): ?>
          <div class="nav-indicator"></div>
        <?php endif; ?>
      </a>
    </div>

    <div class="nav-section">
      <div class="nav-section-title">Analytics</div>
      <a href="<?php echo esc_sidebar($basePath . 'analytics.php'); ?>" class="nav-link <?php echo $activePage === 'analytics' ? 'active' : ''; ?>">
        <div class="nav-icon">
          <i class="fas fa-chart-bar"></i>
        </div>
        <span class="nav-text">Analytics</span>
        <?php if ($activePage === 'analytics'): ?>
          <div class="nav-indicator"></div>
        <?php endif; ?>
      </a>
      <a href="<?php echo esc_sidebar($basePath . 'alerts.php'); ?>" class="nav-link <?php echo $activePage === 'alerts' ? 'active' : ''; ?>">
        <div class="nav-icon">
          <i class="fas fa-exclamation-triangle"></i>
        </div>
        <span class="nav-text">Alerts</span>
        <?php if ($activePage === 'alerts'): ?>
          <div class="nav-indicator"></div>
        <?php endif; ?>
      </a>
    </div>

    <div class="nav-section">
      <div class="nav-section-title">Tools</div>
      <a href="<?php echo esc_sidebar($basePath . 'mock_credit_cards.php'); ?>" class="nav-link <?php echo $activePage === 'mock_credit_cards' ? 'active' : ''; ?>">
        <div class="nav-icon">
          <i class="fas fa-credit-card"></i>
        </div>
        <span class="nav-text">Credit Cards</span>
        <?php if ($activePage === 'mock_credit_cards'): ?>
          <div class="nav-indicator"></div>
        <?php endif; ?>
      </a>
      <a href="<?php echo esc_sidebar($basePath . 'products.php'); ?>" class="nav-link <?php echo $activePage === 'products' ? 'active' : ''; ?>">
        <div class="nav-icon">
          <i class="fas fa-box"></i>
        </div>
        <span class="nav-text">Products</span>
        <?php if ($activePage === 'products'): ?>
          <div class="nav-indicator"></div>
        <?php endif; ?>
      </a>
    </div>

    <div class="nav-divider"></div>

    <div class="nav-section">
      <a href="<?php echo esc_sidebar('../dashboard.php'); ?>" class="nav-link">
        <div class="nav-icon">
          <i class="fas fa-external-link-alt"></i>
        </div>
        <span class="nav-text">User Dashboard</span>
      </a>
      <a href="<?php echo esc_sidebar('../logout.php'); ?>" class="nav-link logout-link">
        <div class="nav-icon">
          <i class="fas fa-sign-out-alt"></i>
        </div>
        <span class="nav-text">Logout</span>
      </a>
    </div>
  </nav>

  <div class="sidebar-footer">
    <div class="sidebar-footer-content">
      <div class="footer-status">
        <div class="status-indicator active"></div>
        <span>System Online</span>
      </div>
      <small class="footer-time">
        <i class="fas fa-clock"></i>
        <?php echo date('H:i'); ?>
      </small>
    </div>
  </div>
</div>

<script>
// Mobile sidebar toggle functionality
document.addEventListener('DOMContentLoaded', function() {
  const sidebar = document.getElementById('sidebar');
  const mobileToggle = document.getElementById('mobileMenuToggle');
  const mobileOverlay = document.getElementById('mobileOverlay');
  const mainContent = document.querySelector('.main-content');

  // Mobile menu toggle
  if (mobileToggle) {
    mobileToggle.addEventListener('click', function() {
      sidebar.classList.toggle('show');
      mobileOverlay.classList.toggle('show');
    });
  }

  // Close sidebar when clicking overlay
  if (mobileOverlay) {
    mobileOverlay.addEventListener('click', function() {
      sidebar.classList.remove('show');
      mobileOverlay.classList.remove('show');
    });
  }

  // Close sidebar when clicking a nav link on mobile
  const navLinks = sidebar.querySelectorAll('.nav-link');
  navLinks.forEach(link => {
    link.addEventListener('click', function() {
      if (window.innerWidth <= 768) {
        sidebar.classList.remove('show');
        mobileOverlay.classList.remove('show');
      }
    });
  });

  // Handle window resize
  window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
      sidebar.classList.remove('show');
      mobileOverlay.classList.remove('show');
    }
  });
});
</script>
