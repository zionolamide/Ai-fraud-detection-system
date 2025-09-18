// Consolidated Main JavaScript for FraudGuard AI E-commerce Platform
// Combines functionality from main_enhanced_v2.js, script.js, and theme.js

'use strict';

// ==========================================
// MODAL FUNCTIONALITY
// ==========================================

// modal variables
const modal = document.querySelector('[data-modal]');
const modalCloseBtn = document.querySelector('[data-modal-close]');
const modalCloseOverlay = document.querySelector('[data-modal-overlay]');

// modal function
const modalCloseFunc = function () { modal.classList.add('closed') }

// modal eventListener
modalCloseOverlay.addEventListener('click', modalCloseFunc);
modalCloseBtn.addEventListener('click', modalCloseFunc);

// ==========================================
// NOTIFICATION TOAST FUNCTIONALITY
// ==========================================

// notification toast variables
const notificationToast = document.querySelector('[data-toast]');
const toastCloseBtn = document.querySelector('[data-toast-close]');

// notification toast eventListener
toastCloseBtn.addEventListener('click', function () {
  notificationToast.classList.add('closed');
});

// ==========================================
// MOBILE MENU FUNCTIONALITY
// ==========================================

// mobile menu variables
const mobileMenuOpenBtn = document.querySelectorAll('[data-mobile-menu-open-btn]');
const mobileMenu = document.querySelectorAll('[data-mobile-menu]');
const mobileMenuCloseBtn = document.querySelectorAll('[data-mobile-menu-close-btn]');
const overlay = document.querySelector('[data-overlay]');

for (let i = 0; i < mobileMenuOpenBtn.length; i++) {

  // mobile menu function
  const mobileMenuCloseFunc = function () {
    mobileMenu[i].classList.remove('active');
    overlay.classList.remove('active');
  }

  mobileMenuOpenBtn[i].addEventListener('click', function () {
    mobileMenu[i].classList.add('active');
    overlay.classList.add('active');
  });

  mobileMenuCloseBtn[i].addEventListener('click', mobileMenuCloseFunc);
  overlay.addEventListener('click', mobileMenuCloseFunc);

}

// ==========================================
// ACCORDION FUNCTIONALITY
// ==========================================

// accordion variables
const accordionBtn = document.querySelectorAll('[data-accordion-btn]');
const accordion = document.querySelectorAll('[data-accordion]');

for (let i = 0; i < accordionBtn.length; i++) {

  accordionBtn[i].addEventListener('click', function () {

    const clickedBtn = this.nextElementSibling.classList.contains('active');

    for (let i = 0; i < accordion.length; i++) {

      if (clickedBtn) break;

      if (accordion[i].classList.contains('active')) {

        accordion[i].classList.remove('active');
        accordionBtn[i].classList.remove('active');

      }

    }

    this.nextElementSibling.classList.toggle('active');
    this.classList.toggle('active');

  });

}

// ==========================================
// THEME TOGGLE FUNCTIONALITY
// ==========================================

// Function to toggle between light and dark themes
function toggleTheme() {
    const body = document.body;

    // Toggle the theme class
    if (body.classList.contains('light-theme')) {
        body.classList.remove('light-theme');
        localStorage.setItem('theme', 'dark');

        // Update icon visibility
        document.querySelector('.theme-toggle .sun-icon').style.display = 'none';
        document.querySelector('.theme-toggle .moon-icon').style.display = 'block';
    } else {
        body.classList.add('light-theme');
        localStorage.setItem('theme', 'light');

        // Update icon visibility
        document.querySelector('.theme-toggle .sun-icon').style.display = 'block';
        document.querySelector('.theme-toggle .moon-icon').style.display = 'none';
    }
}

// Function to set the initial theme based on localStorage
function setInitialTheme() {
    const savedTheme = localStorage.getItem('theme');

    if (savedTheme === 'light') {
        document.body.classList.add('light-theme');

        // Update icon visibility for light theme
        if (document.querySelector('.theme-toggle')) {
            document.querySelector('.theme-toggle .sun-icon').style.display = 'block';
            document.querySelector('.theme-toggle .moon-icon').style.display = 'none';
        }
    } else {
        // Default is dark theme
        if (document.querySelector('.theme-toggle')) {
            document.querySelector('.theme-toggle .sun-icon').style.display = 'none';
            document.querySelector('.theme-toggle .moon-icon').style.display = 'block';
        }
    }
}

// ==========================================
// ENHANCED UI INTERACTIONS
// ==========================================

// Enhanced cart functionality
function updateCartBadge(count) {
    const badge = document.querySelector('.navbar .badge');
    if (badge) {
        badge.textContent = count;
        if (count > 0) {
            badge.style.display = 'inline-block';
        } else {
            badge.style.display = 'none';
        }
    }
}

// Enhanced notification system
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} notification`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        ${message}
        <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
    `;

    document.body.appendChild(notification);

    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

// Enhanced loading states
function showLoading(element, show = true) {
    if (show) {
        element.classList.add('loading');
        element.innerHTML = '<div class="spinner"></div> Loading...';
    } else {
        element.classList.remove('loading');
    }
}

// Enhanced form validation
function validateForm(form) {
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    let isValid = true;

    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('is-invalid');
            isValid = false;
        } else {
            input.classList.remove('is-invalid');
        }
    });

    return isValid;
}

// ==========================================
// AI FRAUD DETECTION INTEGRATION
// ==========================================

// Function to analyze transaction for fraud
async function analyzeTransaction(transactionData) {
    try {
        const response = await fetch('/api/fraud_detection.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(transactionData)
        });

        const result = await response.json();
        return result;
    } catch (error) {
        console.error('Fraud analysis failed:', error);
        return { score: 0.5, action: 'review' };
    }
}

// Function to analyze login attempt
async function analyzeLogin(loginData) {
    try {
        const response = await fetch('/api/login_enhanced.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(loginData)
        });

        const result = await response.json();
        return result;
    } catch (error) {
        console.error('Login analysis failed:', error);
        return { score: 0.3, action: 'allow' };
    }
}

// ==========================================
// BANKING OPERATIONS HANDLERS
// ==========================================

document.getElementById('fundAccountBtn')?.addEventListener('click', async function() {
    const form = document.getElementById('fundAccountForm');
    if (!validateForm(form)) {
        showNotification('Please fill in all required fields', 'error');
        return;
    }
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    data.csrf_token = formData.get('csrf_token') || '';

    this.disabled = true;
    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Funding...';

    try {
        const response = await fetch('api/fund_account.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        if (result.success) {
            showNotification('Account funded successfully!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showNotification('Error: ' + result.error, 'error');
        }
    } catch (error) {
        console.error('Error funding account:', error);
        showNotification('An error occurred while funding your account.', 'error');
    } finally {
        this.disabled = false;
        this.innerHTML = '<i class="fas fa-plus me-2"></i>Fund Account';
    }
});

document.getElementById('transferBtn')?.addEventListener('click', async function() {
    const form = document.getElementById('transferForm');
    if (!validateForm(form)) {
        showNotification('Please fill in all required fields', 'error');
        return;
    }
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    data.csrf_token = formData.get('csrf_token') || '';

    this.disabled = true;
    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Transferring...';

    try {
        const response = await fetch('api/transfer_money.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        if (result.success) {
            showNotification('Money transferred successfully!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showNotification('Error: ' + result.error, 'error');
        }
    } catch (error) {
        console.error('Error transferring money:', error);
        showNotification('An error occurred while transferring money.', 'error');
    } finally {
        this.disabled = false;
        this.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Send Money';
    }
});

document.getElementById('addCardBtn')?.addEventListener('click', async function() {
    const form = document.getElementById('addCardForm');
    if (!validateForm(form)) {
        showNotification('Please fill in all required fields', 'error');
        return;
    }
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    data.csrf_token = formData.get('csrf_token') || '';

    this.disabled = true;
    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Adding...';

    try {
        const response = await fetch('api/add_credit_card.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        if (result.success) {
            showNotification('Credit card added successfully!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showNotification('Error: ' + result.error, 'error');
        }
    } catch (error) {
        console.error('Error adding credit card:', error);
        showNotification('An error occurred while adding the credit card.', 'error');
    } finally {
        this.disabled = false;
        this.innerHTML = '<i class="fas fa-plus me-2"></i>Add Card';
    }
});

document.getElementById('payBillsBtn')?.addEventListener('click', async function() {
    const form = document.getElementById('payBillsForm');
    if (!validateForm(form)) {
        showNotification('Please fill in all required fields', 'error');
        return;
    }
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    data.csrf_token = formData.get('csrf_token') || '';

    this.disabled = true;
    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Paying...';

    try {
        const response = await fetch('api/pay_bills.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        if (result.success) {
            showNotification('Bill paid successfully!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showNotification('Error: ' + result.error, 'error');
        }
    } catch (error) {
        console.error('Error paying bill:', error);
        showNotification('An error occurred while paying the bill.', 'error');
    } finally {
        this.disabled = false;
        this.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Pay Bill';
    }
});

// ==========================================
// UTILITY FUNCTIONS
// ==========================================

// Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

// Format date
function formatDate(date) {
    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    }).format(new Date(date));
}

// Debounce function for search
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// ==========================================
// INITIALIZATION
// ==========================================

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Set initial theme
    setInitialTheme();

    // Add event listener to theme toggle button
    const themeToggle = document.querySelector('.theme-toggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', toggleTheme);
    }

    // Initialize cart badge
    updateCartBadge(0);

    // Add form validation to all forms
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(form)) {
                e.preventDefault();
                showNotification('Please fill in all required fields', 'error');
            }
        });
    });

    // Add loading states to buttons
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('click', function() {
            if (this.classList.contains('btn-primary') || this.classList.contains('btn-success')) {
                showLoading(this, true);
            }
        });
    });
    
    // Add to cart functionality
    document.querySelectorAll('.add-to-cart, .add-to-cart-btn').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;
            const productName = this.dataset.productName;
            const productPrice = this.dataset.productPrice;
            
            // Show loading state
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Adding...';
            this.disabled = true;
            
            // Get CSRF token
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            
            // Add to cart via AJAX
            fetch('../api/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                    action: 'add',
                    product_id: productId,
                    quantity: 1
                }),
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Product added to cart!', 'success');
                    updateCartBadge(document.querySelectorAll('.cart-item').length + 1);
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.error || 'Error adding product to cart', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error adding product to cart', 'error');
            })
            .finally(() => {
                // Restore button state
                this.innerHTML = originalText;
                this.disabled = false;
            });
        });
    });

    console.log('FraudGuard AI E-commerce Platform initialized successfully');
});

// ==========================================
// EXPORT FUNCTIONS FOR GLOBAL USE
// ==========================================

window.FraudGuard = {
    showNotification,
    showLoading,
    updateCartBadge,
    analyzeTransaction,
    analyzeLogin,
    formatCurrency,
    formatDate,
    validateForm
};
