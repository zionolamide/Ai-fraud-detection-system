class AdminUI {
  constructor() {
    this.init();
  }

  init() {
    this.initModals();
    this.initDropdowns();
    this.initTooltips();
    this.initTabs();
    this.initAccordions();
    this.initNotifications();
    this.initThemeToggle();
    this.initSearch();
    this.initPagination();
    this.initSidebarToggle();
  }

  // Sidebar toggle for mobile
  initSidebarToggle() {
    const mobileToggle = document.getElementById('mobileMenuToggle');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.getElementById('mobileOverlay');
    const mainContent = document.getElementById('mainContent');

    if (!mobileToggle || !sidebar || !overlay || !mainContent) return;

    let isOpen = false;

    const openMenu = () => {
      isOpen = true;
      sidebar.classList.add('show');
      overlay.classList.add('show');
      mobileToggle.setAttribute('aria-expanded', 'true');
      overlay.setAttribute('aria-hidden', 'false');
      mainContent.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = 'hidden';
    };

    const closeMenu = () => {
      isOpen = false;
      sidebar.classList.remove('show');
      overlay.classList.remove('show');
      mobileToggle.setAttribute('aria-expanded', 'false');
      overlay.setAttribute('aria-hidden', 'true');
      mainContent.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = '';
    };

    const toggleMenu = () => {
      if (isOpen) {
        closeMenu();
      } else {
        openMenu();
      }
    };

    mobileToggle.addEventListener('click', toggleMenu);

    mobileToggle.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        toggleMenu();
      }
    });

    overlay.addEventListener('click', closeMenu);

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && isOpen) {
        closeMenu();
      }
    });

    window.addEventListener('resize', () => {
      if (window.innerWidth > 768 && isOpen) {
        closeMenu();
      }
    });
  }

  // Modal Components
  initModals() {
    // Modal triggers
    document.querySelectorAll('[data-toggle="modal"]').forEach(trigger => {
      trigger.addEventListener('click', (e) => {
        e.preventDefault();
        const targetId = trigger.getAttribute('data-target');
        this.showModal(targetId);
      });
    });

    // Modal close buttons
    document.querySelectorAll('.modal-close').forEach(closeBtn => {
      closeBtn.addEventListener('click', () => {
        this.hideModal(closeBtn.closest('.modal'));
      });
    });

    // Close modal on backdrop click
    document.querySelectorAll('.modal').forEach(modal => {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) {
          this.hideModal(modal);
        }
      });
    });

    // Close modal on Escape key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        document.querySelectorAll('.modal.show').forEach(modal => {
          this.hideModal(modal);
        });
      }
    });
  }

  showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.add('show');
      document.body.style.overflow = 'hidden';
    }
  }

  hideModal(modal) {
    modal.classList.remove('show');
    document.body.style.overflow = '';
  }

  // Dropdown Components
  initDropdowns() {
    document.querySelectorAll('.dropdown-toggle').forEach(toggle => {
      toggle.addEventListener('click', (e) => {
        e.stopPropagation();
        const dropdown = toggle.closest('.dropdown');
        this.toggleDropdown(dropdown);
      });
    });

    // Close dropdowns when clicking outside
    document.addEventListener('click', () => {
      document.querySelectorAll('.dropdown.show').forEach(dropdown => {
        dropdown.classList.remove('show');
      });
    });
  }

  toggleDropdown(dropdown) {
    const isOpen = dropdown.classList.contains('show');

    // Close all dropdowns
    document.querySelectorAll('.dropdown.show').forEach(d => {
      d.classList.remove('show');
    });

    // Toggle current dropdown
    if (!isOpen) {
      dropdown.classList.add('show');
    }
  }

  // Tooltip Components
  initTooltips() {
    // Tooltips are handled via CSS hover, but we can add more functionality here
    document.querySelectorAll('.tooltip').forEach(tooltip => {
      tooltip.addEventListener('mouseenter', () => {
        // Add any additional tooltip logic here
      });
    });
  }

  // Tab Components
  initTabs() {
    document.querySelectorAll('.tab-button').forEach(tab => {
      tab.addEventListener('click', () => {
        const tabList = tab.closest('.tab-list');
        const tabContent = tab.closest('.tabs').nextElementSibling;
        const targetTab = tab.getAttribute('data-tab');

        // Remove active class from all tabs
        tabList.querySelectorAll('.tab-button').forEach(t => {
          t.classList.remove('active');
        });

        // Add active class to clicked tab
        tab.classList.add('active');

        // Hide all tab content
        if (tabContent && tabContent.classList.contains('tab-content')) {
          tabContent.querySelectorAll('.tab-pane').forEach(pane => {
            pane.classList.remove('show');
          });

          // Show target tab content
          const targetPane = tabContent.querySelector(`#${targetTab}`);
          if (targetPane) {
            targetPane.classList.add('show');
          }
        }
      });
    });
  }

  // Accordion Components
  initAccordions() {
    document.querySelectorAll('.accordion-button').forEach(button => {
      button.addEventListener('click', () => {
        const accordionItem = button.closest('.accordion-item');
        const accordionBody = accordionItem.querySelector('.accordion-body');

        // Toggle collapsed class
        button.classList.toggle('collapsed');

        // Toggle body visibility
        if (accordionBody.classList.contains('show')) {
          accordionBody.classList.remove('show');
        } else {
          accordionBody.classList.add('show');
        }
      });
    });
  }

  // Notification Components
  initNotifications() {
    // Auto-hide notifications after 5 seconds
    setInterval(() => {
      document.querySelectorAll('.notification.show').forEach(notification => {
        if (!notification.hasAttribute('data-persistent')) {
          this.hideNotification(notification);
        }
      });
    }, 5000);
  }

  showNotification(message, type = 'info', title = '') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
      <div class="notification-header">
        <h4 class="notification-title">${title || this.getNotificationTitle(type)}</h4>
        <button class="notification-close" onclick="adminUI.hideNotification(this.parentElement.parentElement)">
          <i class="fas fa-times"></i>
        </button>
      </div>
      <div class="notification-body">${message}</div>
    `;

    document.body.appendChild(notification);

    // Trigger animation
    setTimeout(() => {
      notification.classList.add('show');
    }, 100);

    // Auto-hide after 5 seconds
    setTimeout(() => {
      if (!notification.hasAttribute('data-persistent')) {
        this.hideNotification(notification);
      }
    }, 5000);

    return notification;
  }

  hideNotification(notification) {
    notification.classList.remove('show');
    setTimeout(() => {
      if (notification.parentElement) {
        notification.parentElement.removeChild(notification);
      }
    }, 300);
  }

  getNotificationTitle(type) {
    const titles = {
      success: 'Success',
      error: 'Error',
      warning: 'Warning',
      info: 'Information'
    };
    return titles[type] || 'Notification';
  }

  // Theme Toggle
  initThemeToggle() {
    const themeToggle = document.querySelector('.theme-toggle');
    if (themeToggle) {
      themeToggle.addEventListener('click', () => {
        this.toggleTheme();
      });
    }

    // Load saved theme
    const savedTheme = localStorage.getItem('admin-theme');
    if (savedTheme) {
      document.documentElement.setAttribute('data-theme', savedTheme);
      this.updateThemeToggle(savedTheme);
    }
  }

  toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';

    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('admin-theme', newTheme);
    this.updateThemeToggle(newTheme);
  }

  updateThemeToggle(theme) {
    const themeToggle = document.querySelector('.theme-toggle i');
    if (themeToggle) {
      themeToggle.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }
  }

  // Search Components
  initSearch() {
    document.querySelectorAll('.search-input').forEach(searchInput => {
      searchInput.addEventListener('input', (e) => {
        const query = e.target.value.toLowerCase();
        const searchContainer = e.target.closest('.search-container');
        const resultsContainer = searchContainer.nextElementSibling;

        if (resultsContainer && resultsContainer.classList.contains('search-results')) {
          this.filterSearchResults(resultsContainer, query);
        }
      });
    });
  }

  filterSearchResults(resultsContainer, query) {
    const items = resultsContainer.querySelectorAll('.search-result-item');

    items.forEach(item => {
      const text = item.textContent.toLowerCase();
      if (text.includes(query)) {
        item.style.display = 'block';
      } else {
        item.style.display = 'none';
      }
    });
  }

  // Pagination Components
  initPagination() {
    document.querySelectorAll('.pagination').forEach(pagination => {
      pagination.addEventListener('click', (e) => {
        if (e.target.classList.contains('page-link') && !e.target.classList.contains('disabled')) {
          e.preventDefault();
          const page = e.target.getAttribute('data-page');
          this.goToPage(pagination, page);
        }
      });
    });
  }

  goToPage(pagination, page) {
    const currentPage = pagination.querySelector('.page-link.active');
    const targetPage = pagination.querySelector(`[data-page="${page}"]`);

    if (currentPage && targetPage) {
      currentPage.classList.remove('active');
      targetPage.classList.add('active');

      // Trigger page change event
      const event = new CustomEvent('pageChange', { detail: { page: page } });
      pagination.dispatchEvent(event);
    }
  }

  // Utility Methods
  showLoading(element, text = 'Loading...') {
    const overlay = document.createElement('div');
    overlay.className = 'loading-overlay';
    overlay.innerHTML = `
      <div class="loading-spinner">
        <i class="fas fa-spinner fa-spin"></i>
        <span>${text}</span>
      </div>
    `;

    element.style.position = 'relative';
    element.appendChild(overlay);

    return overlay;
  }

  hideLoading(element) {
    const overlay = element.querySelector('.loading-overlay');
    if (overlay) {
      overlay.remove();
    }
  }

  showSkeleton(element, type = 'text') {
    const skeleton = document.createElement('div');
    skeleton.className = `loading-skeleton skeleton-${type}`;

    element.appendChild(skeleton);
    return skeleton;
  }

  hideSkeleton(element) {
    const skeletons = element.querySelectorAll('.loading-skeleton');
    skeletons.forEach(skeleton => skeleton.remove());
  }

  // Animation utilities
  animate(element, animation, duration = 300) {
    element.style.animation = `${animation} ${duration}ms ease-out`;

    return new Promise(resolve => {
      setTimeout(() => {
        element.style.animation = '';
        resolve();
      }, duration);
    });
  }
}

// Initialize AdminUI when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
  window.adminUI = new AdminUI();
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
  module.exports = AdminUI;
}
