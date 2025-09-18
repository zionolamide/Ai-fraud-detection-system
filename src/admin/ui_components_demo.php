<?php
// UI Components Demo Page
// This page demonstrates all the new admin UI components
$activePage = 'ui_demo';
include __DIR__ . '/includes/layout.php';
?>

<!-- Page Content -->
<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <h5><i class="fas fa-palette"></i> UI Components Demo</h5>
        <p class="mb-0 text-muted">Showcase of all available admin UI components</p>
      </div>
      <div class="card-body">
        <!-- Buttons Section -->
        <section class="mb-5">
          <h4 class="mb-3">Buttons</h4>
          <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-primary">Primary Button</button>
            <button class="btn btn-success">Success Button</button>
            <button class="btn btn-danger">Danger Button</button>
            <button class="btn btn-warning">Warning Button</button>
            <button class="btn btn-info">Info Button</button>
            <button class="btn btn-outline-primary">Outline Primary</button>
            <button class="btn btn-sm btn-primary">Small Button</button>
            <button class="btn btn-primary" disabled>Disabled Button</button>
          </div>
        </section>

        <!-- Modals Section -->
        <section class="mb-5">
          <h4 class="mb-3">Modals</h4>
          <button class="btn btn-primary" data-toggle="modal" data-target="demoModal">
            <i class="fas fa-external-link-alt"></i> Open Modal
          </button>
          <button class="btn btn-success" data-toggle="modal" data-target="confirmModal">
            <i class="fas fa-check"></i> Confirmation Modal
          </button>
        </section>

        <!-- Dropdowns Section -->
        <section class="mb-5">
          <h4 class="mb-3">Dropdowns</h4>
          <div class="d-flex gap-3">
            <div class="dropdown">
              <button class="dropdown-toggle">
                <i class="fas fa-cog"></i> Settings
                <i class="fas fa-chevron-down"></i>
              </button>
              <div class="dropdown-menu">
                <a href="#" class="dropdown-item">
                  <i class="fas fa-user"></i> Profile
                </a>
                <a href="#" class="dropdown-item">
                  <i class="fas fa-key"></i> Change Password
                </a>
                <div class="dropdown-divider"></div>
                <a href="#" class="dropdown-item">
                  <i class="fas fa-sign-out-alt"></i> Logout
                </a>
              </div>
            </div>

            <div class="dropdown">
              <button class="dropdown-toggle">
                <i class="fas fa-bell"></i> Notifications
                <i class="fas fa-chevron-down"></i>
              </button>
              <div class="dropdown-menu">
                <a href="#" class="dropdown-item">
                  <i class="fas fa-envelope"></i> New Message
                </a>
                <a href="#" class="dropdown-item">
                  <i class="fas fa-exclamation-triangle"></i> System Alert
                </a>
              </div>
            </div>
          </div>
        </section>

        <!-- Tooltips Section -->
        <section class="mb-5">
          <h4 class="mb-3">Tooltips</h4>
          <div class="d-flex gap-3">
            <span class="tooltip">
              <button class="btn btn-outline-primary">
                <i class="fas fa-info-circle"></i> Hover me
              </button>
              <span class="tooltip-content">This is a tooltip with helpful information</span>
            </span>

            <span class="tooltip">
              <button class="btn btn-outline-success">
                <i class="fas fa-question-circle"></i> Help
              </button>
              <span class="tooltip-content">Click here for help documentation</span>
            </span>
          </div>
        </section>

        <!-- Tabs Section -->
        <section class="mb-5">
          <h4 class="mb-3">Tabs</h4>
          <div class="tabs">
            <div class="tab-list">
              <button class="tab-button active" data-tab="tab1">Overview</button>
              <button class="tab-button" data-tab="tab2">Analytics</button>
              <button class="tab-button" data-tab="tab3">Settings</button>
            </div>
          </div>
          <div class="tab-content">
            <div id="tab1" class="tab-pane show">
              <div class="card">
                <div class="card-body">
                  <h5>Overview Tab</h5>
                  <p>This is the overview section with general information and statistics.</p>
                  <div class="stats-grid">
                    <div class="stats-card">
                      <div class="stat-icon">
                        <i class="fas fa-users"></i>
                      </div>
                      <div class="stat-value">1,234</div>
                      <div class="stat-title">Total Users</div>
                      <div class="stat-subtitle">Active accounts</div>
                    </div>
                    <div class="stats-card success">
                      <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                      </div>
                      <div class="stat-value">567</div>
                      <div class="stat-title">Orders</div>
                      <div class="stat-subtitle">This month</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div id="tab2" class="tab-pane">
              <div class="card">
                <div class="card-body">
                  <h5>Analytics Tab</h5>
                  <p>Detailed analytics and performance metrics would be displayed here.</p>
                  <div class="alert alert-info">
                    <i class="fas fa-chart-line"></i> Analytics data loading...
                  </div>
                </div>
              </div>
            </div>
            <div id="tab3" class="tab-pane">
              <div class="card">
                <div class="card-body">
                  <h5>Settings Tab</h5>
                  <p>Configuration options and preferences.</p>
                  <div class="form-group">
                    <label class="form-label">Theme Preference</label>
                    <select class="form-select">
                      <option>Light</option>
                      <option>Dark</option>
                      <option>Auto</option>
                    </select>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Accordion Section -->
        <section class="mb-5">
          <h4 class="mb-3">Accordion</h4>
          <div class="accordion">
            <div class="accordion-item">
              <div class="accordion-header">
                <button class="accordion-button">
                  <i class="fas fa-cog"></i> System Configuration
                </button>
              </div>
              <div class="accordion-body">
                <p>Configure system-wide settings and preferences.</p>
                <div class="form-group">
                  <label class="form-label">Site Name</label>
                  <input type="text" class="form-control" value="AI Fraud Detection">
                </div>
              </div>
            </div>
            <div class="accordion-item">
              <div class="accordion-header">
                <button class="accordion-button collapsed">
                  <i class="fas fa-shield-alt"></i> Security Settings
                </button>
              </div>
              <div class="accordion-body">
                <p>Manage security configurations and access controls.</p>
                <div class="alert alert-warning">
                  <i class="fas fa-exclamation-triangle"></i> Two-factor authentication is recommended
                </div>
              </div>
            </div>
            <div class="accordion-item">
              <div class="accordion-header">
                <button class="accordion-button collapsed">
                  <i class="fas fa-envelope"></i> Email Notifications
                </button>
              </div>
              <div class="accordion-body">
                <p>Configure email notification preferences.</p>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" checked>
                  <label class="form-check-label">Send fraud alerts</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" checked>
                  <label class="form-check-label">Send system updates</label>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Search Section -->
        <section class="mb-5">
          <h4 class="mb-3">Search Component</h4>
          <div class="search-container">
            <input type="text" class="search-input" placeholder="Search users, orders, alerts...">
            <i class="fas fa-search search-icon"></i>
          </div>
          <div class="search-results mt-3">
            <div class="search-result-item">
              <i class="fas fa-user"></i> John Doe - User ID: 12345
            </div>
            <div class="search-result-item">
              <i class="fas fa-shopping-cart"></i> Order #ORD-001 - $299.99
            </div>
            <div class="search-result-item">
              <i class="fas fa-exclamation-triangle"></i> Fraud Alert - Suspicious activity detected
            </div>
          </div>
        </section>

        <!-- Pagination Section -->
        <section class="mb-5">
          <h4 class="mb-3">Pagination</h4>
          <div class="pagination">
            <a href="#" class="page-link disabled">
              <i class="fas fa-chevron-left"></i>
            </a>
            <a href="#" class="page-link active" data-page="1">1</a>
            <a href="#" class="page-link" data-page="2">2</a>
            <a href="#" class="page-link" data-page="3">3</a>
            <a href="#" class="page-link" data-page="4">4</a>
            <a href="#" class="page-link" data-page="5">5</a>
            <a href="#" class="page-link">
              <i class="fas fa-chevron-right"></i>
            </a>
          </div>
        </section>

        <!-- Loading States Section -->
        <section class="mb-5">
          <h4 class="mb-3">Loading States</h4>
          <div class="d-flex gap-3">
            <button class="btn btn-primary" onclick="showLoadingDemo()">
              <i class="fas fa-spinner"></i> Show Loading
            </button>
            <button class="btn btn-success" onclick="showSkeletonDemo()">
              <i class="fas fa-bone"></i> Show Skeleton
            </button>
          </div>
          <div id="loadingDemo" class="mt-3" style="height: 100px; border: 1px solid var(--admin-gray-200); border-radius: var(--admin-border-radius);"></div>
        </section>

        <!-- Theme Toggle Section -->
        <section class="mb-5">
          <h4 class="mb-3">Theme Toggle</h4>
          <button class="theme-toggle">
            <i class="fas fa-moon"></i>
          </button>
          <p class="text-muted mt-2">Click to toggle between light and dark themes</p>
        </section>

        <!-- Animations Section -->
        <section class="mb-5">
          <h4 class="mb-3">Animations</h4>
          <div class="d-flex gap-3">
            <button class="btn btn-primary animate-fade-in" onclick="triggerAnimation(this, 'fadeIn')">
              <i class="fas fa-magic"></i> Fade In
            </button>
            <button class="btn btn-success" onclick="triggerAnimation(this, 'slideInRight')">
              <i class="fas fa-arrow-right"></i> Slide In
            </button>
            <button class="btn btn-warning animate-pulse" onclick="togglePulse(this)">
              <i class="fas fa-heartbeat"></i> Pulse
            </button>
            <button class="btn btn-danger" onclick="triggerAnimation(this, 'bounce')">
              <i class="fas fa-bounce"></i> Bounce
            </button>
          </div>
        </section>

        <!-- Alerts Section -->
        <section class="mb-5">
          <h4 class="mb-3">Alerts</h4>
          <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-success" onclick="showAlert('success', 'Success!', 'Operation completed successfully.')">
              <i class="fas fa-check"></i> Success Alert
            </button>
            <button class="btn btn-danger" onclick="showAlert('error', 'Error!', 'Something went wrong.')">
              <i class="fas fa-times"></i> Error Alert
            </button>
            <button class="btn btn-warning" onclick="showAlert('warning', 'Warning!', 'Please check your input.')">
              <i class="fas fa-exclamation-triangle"></i> Warning Alert
            </button>
            <button class="btn btn-info" onclick="showAlert('info', 'Info', 'Here is some information.')">
              <i class="fas fa-info"></i> Info Alert
            </button>
          </div>
        </section>

        <!-- Badges and Chips Section -->
        <section class="mb-5">
          <h4 class="mb-3">Badges & Chips</h4>
          <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="badge">Default</span>
            <span class="badge bg-success">Success</span>
            <span class="badge bg-danger">Danger</span>
            <span class="badge bg-warning">Warning</span>
            <span class="badge bg-info">Info</span>

            <span class="chip">
              <i class="fas fa-tag"></i> Tag
            </span>
            <span class="chip">
              <i class="fas fa-user"></i> User
            </span>
            <span class="chip">
              <i class="fas fa-star"></i> Premium
            </span>
          </div>
        </section>

        <!-- Progress Bars Section -->
        <section class="mb-5">
          <h4 class="mb-3">Progress Bars</h4>
          <div class="progress mb-2">
            <div class="progress-bar" style="width: 75%"></div>
          </div>
          <small class="text-muted">75% Complete</small>
        </section>

        <!-- Empty States Section -->
        <section class="mb-5">
          <h4 class="mb-3">Empty States</h4>
          <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h3>No Data Available</h3>
            <p>There are no items to display at this time.</p>
            <button class="btn btn-primary">
              <i class="fas fa-plus"></i> Add New Item
            </button>
          </div>
        </section>
      </div>
    </div>
  </div>
</div>

<!-- Demo Modal -->
<div id="demoModal" class="modal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h5 class="modal-title">Demo Modal</h5>
      <button class="modal-close">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="modal-body">
      <p>This is a demonstration of the modal component. You can put any content here including forms, images, or other components.</p>
      <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> Modal content can be customized with different layouts and components.
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline-secondary modal-close">Close</button>
      <button class="btn btn-primary">Save Changes</button>
    </div>
  </div>
</div>

<!-- Confirmation Modal -->
<div id="confirmModal" class="modal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h5 class="modal-title">Confirm Action</h5>
      <button class="modal-close">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="modal-body">
      <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i> Are you sure you want to proceed with this action?
      </div>
      <p>This action cannot be undone. Please confirm your decision.</p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline-secondary modal-close">Cancel</button>
      <button class="btn btn-danger">Confirm</button>
    </div>
  </div>
</div>

<script>
// Demo functions for interactive components
function showLoadingDemo() {
  const demoElement = document.getElementById('loadingDemo');
  const overlay = adminUI.showLoading(demoElement, 'Processing...');

  setTimeout(() => {
    adminUI.hideLoading(demoElement);
  }, 3000);
}

function showSkeletonDemo() {
  const demoElement = document.getElementById('loadingDemo');
  demoElement.innerHTML = '';

  // Add skeleton elements
  adminUI.showSkeleton(demoElement, 'text');
  adminUI.showSkeleton(demoElement, 'text');
  adminUI.showSkeleton(demoElement, 'text');

  setTimeout(() => {
    adminUI.hideSkeleton(demoElement);
    demoElement.innerHTML = '<p class="text-success"><i class="fas fa-check"></i> Content loaded successfully!</p>';
  }, 3000);
}

function triggerAnimation(element, animation) {
  adminUI.animate(element, animation);
}

function togglePulse(element) {
  element.classList.toggle('animate-pulse');
}

function showAlert(type, title, message) {
  adminUI.showNotification(message, type, title);
}

// Add search functionality demo
document.querySelector('.search-input').addEventListener('input', function() {
  const query = this.value.toLowerCase();
  const results = document.querySelectorAll('.search-result-item');

  results.forEach(result => {
    const text = result.textContent.toLowerCase();
    if (text.includes(query) || query === '') {
      result.style.display = 'block';
    } else {
      result.style.display = 'none';
    }
  });
});

// Add pagination demo
document.querySelector('.pagination').addEventListener('pageChange', function(e) {
  console.log('Page changed to:', e.detail.page);
  adminUI.showNotification(`Switched to page ${e.detail.page}`, 'info');
});
</script>

<?php include __DIR__ . '/includes/layout.php'; ?>
