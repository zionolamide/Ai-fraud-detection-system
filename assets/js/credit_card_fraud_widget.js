/**
 * Credit Card Fraud Prevention Widget
 * Provides real-time transaction risk scoring and security indicators
 */

class CreditCardFraudWidget {
  constructor(options = {}) {
    this.options = {
      position: 'bottom-right',
      autoShow: true,
      showSecurityIndicator: true,
      ...options
    };
    
    this.widgetId = 'credit-card-fraud-widget';
    this.element = null;
    this.securityLevel = 'normal'; // low, normal, high
    this.transactionData = null;
    
    this.init();
  }
  
  /**
   * Initialize the widget
   */
  init() {
    // Create widget element
    this.createWidgetElement();
    
    // Register with widget manager
    if (window.widgetManager) {
      window.widgetManager.register(this.widgetId, this.element, {
        position: this.options.position,
        animation: 'fade',
        hidden: !this.options.autoShow
      });
    } else {
      console.error('Widget Manager not found. Make sure to include widget_manager.js before this script.');
    }
    
    // Add event listeners for checkout forms
    this.addCheckoutListeners();
  }
  
  /**
   * Create the widget HTML element
   */
  createWidgetElement() {
    const element = document.createElement('div');
    element.className = 'fraud-widget';
    element.style.width = '320px';
    
    // Widget header
    const header = document.createElement('div');
    header.className = 'fraud-widget-header';
    
    const title = document.createElement('h3');
    title.className = 'fraud-widget-title';
    title.textContent = 'Transaction Security';
    
    const closeBtn = document.createElement('button');
    closeBtn.className = 'fraud-widget-close';
    closeBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';
    closeBtn.addEventListener('click', () => this.hide());
    
    header.appendChild(title);
    header.appendChild(closeBtn);
    
    // Widget body
    const body = document.createElement('div');
    body.className = 'fraud-widget-body';
    
    // Security indicator
    const securityIndicator = document.createElement('div');
    securityIndicator.className = 'security-indicator';
    securityIndicator.innerHTML = `
      <div class="security-level">
        <div class="security-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
        </div>
        <div class="security-text">
          <span class="security-label">Security Level:</span>
          <span class="security-value">Normal</span>
        </div>
      </div>
      <div class="fraud-widget-progress">
        <div class="fraud-widget-progress-bar fraud-widget-progress-bar-success" style="width: 0%"></div>
      </div>
    `;
    
    // Risk factors
    const riskFactors = document.createElement('div');
    riskFactors.className = 'risk-factors';
    riskFactors.innerHTML = `
      <h4>Risk Analysis</h4>
      <div class="factors-list"></div>
    `;
    
    // Action buttons
    const actions = document.createElement('div');
    actions.className = 'fraud-widget-footer';
    
    const proceedBtn = document.createElement('button');
    proceedBtn.className = 'fraud-widget-btn fraud-widget-btn-primary';
    proceedBtn.textContent = 'Proceed';
    proceedBtn.addEventListener('click', () => this.handleProceed());
    
    const cancelBtn = document.createElement('button');
    cancelBtn.className = 'fraud-widget-btn fraud-widget-btn-secondary';
    cancelBtn.textContent = 'Cancel';
    cancelBtn.addEventListener('click', () => this.handleCancel());
    
    actions.appendChild(cancelBtn);
    actions.appendChild(proceedBtn);
    
    // Assemble widget
    body.appendChild(securityIndicator);
    body.appendChild(riskFactors);
    
    element.appendChild(header);
    element.appendChild(body);
    element.appendChild(actions);
    
    // Add custom styles
    this.addCustomStyles(element);
    
    this.element = element;
  }
  
  /**
   * Add custom styles specific to this widget
   */
  addCustomStyles(element) {
    const style = document.createElement('style');
    style.textContent = `
      .security-indicator {
        margin-bottom: 16px;
      }
      
      .security-level {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 8px;
      }
      
      .security-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: rgba(16, 185, 129, 0.1);
        color: var(--widget-success-light);
      }
      
      body.fraud-widget-dark .security-icon {
        color: var(--widget-success-dark);
      }
      
      .security-icon.warning {
        background-color: rgba(245, 158, 11, 0.1);
        color: var(--widget-warning-light);
      }
      
      body.fraud-widget-dark .security-icon.warning {
        color: var(--widget-warning-dark);
      }
      
      .security-icon.danger {
        background-color: rgba(239, 68, 68, 0.1);
        color: var(--widget-danger-light);
      }
      
      body.fraud-widget-dark .security-icon.danger {
        color: var(--widget-danger-dark);
      }
      
      .security-text {
        display: flex;
        flex-direction: column;
      }
      
      .security-label {
        font-size: 12px;
        opacity: 0.7;
      }
      
      .security-value {
        font-weight: 600;
        font-size: 16px;
      }
      
      .risk-factors h4 {
        margin: 0 0 12px 0;
        font-size: 15px;
        font-weight: 600;
      }
      
      .factors-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
      }
      
      .factor-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px;
        border-radius: 6px;
        background-color: rgba(0, 0, 0, 0.03);
      }
      
      body.fraud-widget-dark .factor-item {
        background-color: rgba(255, 255, 255, 0.05);
      }
      
      .factor-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background-color: rgba(6, 182, 212, 0.1);
        color: var(--widget-info-light);
      }
      
      body.fraud-widget-dark .factor-icon {
        color: var(--widget-info-dark);
      }
      
      .factor-text {
        flex: 1;
        font-size: 13px;
      }
      
      .factor-impact {
        font-size: 12px;
        font-weight: 600;
        padding: 2px 6px;
        border-radius: 999px;
        background-color: rgba(6, 182, 212, 0.1);
        color: var(--widget-info-light);
      }
      
      body.fraud-widget-dark .factor-impact {
        color: var(--widget-info-dark);
      }
      
      .factor-impact.high {
        background-color: rgba(239, 68, 68, 0.1);
        color: var(--widget-danger-light);
      }
      
      body.fraud-widget-dark .factor-impact.high {
        color: var(--widget-danger-dark);
      }
      
      .factor-impact.medium {
        background-color: rgba(245, 158, 11, 0.1);
        color: var(--widget-warning-light);
      }
      
      body.fraud-widget-dark .factor-impact.medium {
        color: var(--widget-warning-dark);
      }
      
      .factor-impact.low {
        background-color: rgba(16, 185, 129, 0.1);
        color: var(--widget-success-light);
      }
      
      body.fraud-widget-dark .factor-impact.low {
        color: var(--widget-success-dark);
      }
    `;
    
    element.appendChild(style);
  }
  
  /**
   * Add event listeners to checkout forms
   */
  addCheckoutListeners() {
    // Listen for form submissions
    document.addEventListener('submit', (event) => {
      const form = event.target;
      
      // Check if this is a checkout form
      if (this.isCheckoutForm(form)) {
        event.preventDefault();
        
        // Extract transaction data from form
        const transactionData = this.extractTransactionData(form);
        
        // Score the transaction
        this.scoreTransaction(transactionData);
      }
    });
    
    // Listen for custom checkout events
    document.addEventListener('checkout:payment', (event) => {
      if (event.detail && event.detail.transaction) {
        this.scoreTransaction(event.detail.transaction);
      }
    });
  }
  
  /**
   * Check if a form is a checkout form
   * @param {HTMLFormElement} form - The form to check
   * @returns {boolean} - True if it's a checkout form
   */
  isCheckoutForm(form) {
    // Check form action, ID, or class
    const action = form.getAttribute('action') || '';
    const id = form.getAttribute('id') || '';
    const className = form.className || '';
    
    return (
      action.includes('checkout') ||
      action.includes('payment') ||
      id.includes('checkout') ||
      id.includes('payment') ||
      className.includes('checkout') ||
      className.includes('payment') ||
      form.querySelector('[name="card_number"]') ||
      form.querySelector('[name="credit_card"]') ||
      form.querySelector('[name="cc-number"]')
    );
  }
  
  /**
   * Extract transaction data from a form
   * @param {HTMLFormElement} form - The checkout form
   * @returns {Object} - Transaction data
   */
  extractTransactionData(form) {
    // Get device fingerprint
    const deviceFingerprint = localStorage.getItem('device_fingerprint') || this.generateDeviceFingerprint();
    
    // Extract amount
    let amount = 0;
    const amountElement = form.querySelector('[name="amount"], [name="total"], .cart-total, .order-total');
    if (amountElement) {
      const amountText = amountElement.value || amountElement.textContent;
      amount = parseFloat(amountText.replace(/[^0-9.]/g, '')) || 0;
    }
    
    // Extract user ID
    let userId = 'guest';
    const userIdElement = form.querySelector('[name="user_id"], [name="customer_id"]');
    if (userIdElement) {
      userId = userIdElement.value;
    } else if (localStorage.getItem('user_id')) {
      userId = localStorage.getItem('user_id');
    }
    
    // Build transaction data
    return {
      userId,
      amount,
      currency: 'USD',
      deviceFingerprint,
      ip: '',  // Will be set by server
      country: 'US',
      cvvMatch: 1,
      avsMatch: 1,
      velocity10m: 0,
      velocity30m: 0,
      binCountry: 'US',
      userMedianAmount: this.getUserMedianAmount(),
      hourOfDay: new Date().getHours(),
      isNewDevice: this.isNewDevice(deviceFingerprint) ? 1 : 0
    };
  }
  
  /**
   * Generate a device fingerprint
   * @returns {string} - Device fingerprint
   */
  generateDeviceFingerprint() {
    const fingerprint = 'df_' + Math.random().toString(36).slice(2) + Date.now().toString(36);
    localStorage.setItem('device_fingerprint', fingerprint);
    localStorage.setItem('first_seen_ts', String(Date.now()));
    return fingerprint;
  }
  
  /**
   * Check if this is a new device
   * @param {string} fingerprint - Device fingerprint
   * @returns {boolean} - True if it's a new device
   */
  isNewDevice(fingerprint) {
    const firstSeen = localStorage.getItem('first_seen_ts');
    if (!firstSeen) {
      return true;
    }
    
    // Consider a device new if it's less than 24 hours old
    const firstSeenTime = parseInt(firstSeen, 10);
    const now = Date.now();
    return (now - firstSeenTime) < 24 * 60 * 60 * 1000;
  }
  
  /**
   * Get user's median transaction amount
   * @returns {number} - Median amount
   */
  getUserMedianAmount() {
    const amounts = JSON.parse(localStorage.getItem('txn_amounts') || '[]');
    if (amounts.length === 0) return 50.0;
    
    const sorted = amounts.slice().sort((a, b) => a - b);
    const mid = Math.floor(sorted.length / 2);
    return sorted.length % 2 ? sorted[mid] : (sorted[mid - 1] + sorted[mid]) / 2;
  }
  
  /**
   * Score a transaction using the API
   * @param {Object} transactionData - Transaction data
   */
  scoreTransaction(transactionData) {
    this.transactionData = transactionData;
    
    // Show loading state
    this.showLoading();
    
    // Call the transaction API
    fetch('/Ai-fraud-detection-system/api/transaction.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(transactionData)
    })
    .then(response => response.json())
    .then(data => {
      this.handleTransactionResponse(data);
    })
    .catch(error => {
      console.error('Error scoring transaction:', error);
      this.showError('Failed to analyze transaction security. Please try again.');
    });
  }
  
  /**
   * Show loading state
   */
  showLoading() {
    // Show the widget
    this.show();
    
    // Update content to show loading
    const factorsList = this.element.querySelector('.factors-list');
    factorsList.innerHTML = `
      <div class="loading-indicator">
        <div class="loading-spinner"></div>
        <div class="loading-text">Analyzing transaction security...</div>
      </div>
    `;
    
    // Add loading spinner style if not already added
    if (!document.getElementById('loading-spinner-style')) {
      const style = document.createElement('style');
      style.id = 'loading-spinner-style';
      style.textContent = `
        .loading-indicator {
          display: flex;
          flex-direction: column;
          align-items: center;
          gap: 12px;
          padding: 16px;
        }
        
        .loading-spinner {
          width: 30px;
          height: 30px;
          border: 3px solid rgba(0, 0, 0, 0.1);
          border-radius: 50%;
          border-top-color: var(--widget-primary-light);
          animation: spin 1s ease-in-out infinite;
        }
        
        body.fraud-widget-dark .loading-spinner {
          border-color: rgba(255, 255, 255, 0.1);
          border-top-color: var(--widget-primary-dark);
        }
        
        .loading-text {
          font-size: 14px;
          opacity: 0.8;
        }
        
        @keyframes spin {
          to { transform: rotate(360deg); }
        }
      `;
      document.head.appendChild(style);
    }
  }
  
  /**
   * Handle transaction response from API
   * @param {Object} response - API response
   */
  handleTransactionResponse(response) {
    // Update security level based on score
    const score = response.aiScore || 0;
    let securityLevel, progressBarClass, iconClass;
    
    if (score < 0.3) {
      securityLevel = 'high';
      progressBarClass = 'fraud-widget-progress-bar-success';
      iconClass = '';
    } else if (score < 0.7) {
      securityLevel = 'medium';
      progressBarClass = 'fraud-widget-progress-bar-warning';
      iconClass = 'warning';
    } else {
      securityLevel = 'low';
      progressBarClass = 'fraud-widget-progress-bar-danger';
      iconClass = 'danger';
    }
    
    // Update security indicator
    const securityIcon = this.element.querySelector('.security-icon');
    securityIcon.className = 'security-icon';
    if (iconClass) {
      securityIcon.classList.add(iconClass);
    }
    
    const securityValue = this.element.querySelector('.security-value');
    securityValue.textContent = securityLevel.charAt(0).toUpperCase() + securityLevel.slice(1);
    
    // Update progress bar
    const progressBar = this.element.querySelector('.fraud-widget-progress-bar');
    progressBar.className = 'fraud-widget-progress-bar ' + progressBarClass;
    progressBar.style.width = `${(1 - score) * 100}%`;
    
    // Update risk factors
    const factorsList = this.element.querySelector('.factors-list');
    factorsList.innerHTML = '';
    
    if (response.topFactors && response.topFactors.length > 0) {
      response.topFactors.forEach(factor => {
        const factorItem = document.createElement('div');
        factorItem.className = 'factor-item';
        
        // Determine impact level
        const contribution = Math.abs(factor.contribution || 0);
        let impactLevel = 'low';
        if (contribution > 0.3) {
          impactLevel = 'high';
        } else if (contribution > 0.1) {
          impactLevel = 'medium';
        }
        
        // Format factor name for display
        const featureName = factor.feature || '';
        const displayName = featureName
          .replace(/_/g, ' ')
          .replace(/\b\w/g, l => l.toUpperCase());
        
        factorItem.innerHTML = `
          <div class="factor-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
          </div>
          <div class="factor-text">${displayName}</div>
          <div class="factor-impact ${impactLevel}">${impactLevel}</div>
        `;
        
        factorsList.appendChild(factorItem);
      });
    } else {
      factorsList.innerHTML = '<div class="no-factors">No significant risk factors detected.</div>';
    }
    
    // Store security level
    this.securityLevel = securityLevel;
    
    // Update action button based on recommended action
    const proceedBtn = this.element.querySelector('.fraud-widget-btn-primary');
    if (response.action === 'block') {
      proceedBtn.textContent = 'Contact Support';
      proceedBtn.dataset.action = 'contact';
    } else if (response.action === 'step_up') {
      proceedBtn.textContent = 'Verify & Proceed';
      proceedBtn.dataset.action = 'verify';
    } else {
      proceedBtn.textContent = 'Proceed';
      proceedBtn.dataset.action = 'proceed';
    }
  }
  
  /**
   * Show error message
   * @param {string} message - Error message
   */
  showError(message) {
    const factorsList = this.element.querySelector('.factors-list');
    factorsList.innerHTML = `
      <div class="error-message">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        <p>${message}</p>
      </div>
    `;
    
    // Add error message style if not already added
    if (!document.getElementById('error-message-style')) {
      const style = document.createElement('style');
      style.id = 'error-message-style';
      style.textContent = `
        .error-message {
          display: flex;
          flex-direction: column;
          align-items: center;
          gap: 12px;
          padding: 16px;
          text-align: center;
          color: var(--widget-danger-light);
        }
        
        body.fraud-widget-dark .error-message {
          color: var(--widget-danger-dark);
        }
        
        .error-message svg {
          color: var(--widget-danger-light);
        }
        
        body.fraud-widget-dark .error-message svg {
          color: var(--widget-danger-dark);
        }
        
        .error-message p {
          margin: 0;
          font-size: 14px;
        }
      `;
      document.head.appendChild(style);
    }
  }
  
  /**
   * Handle proceed button click
   */
  handleProceed() {
    const proceedBtn = this.element.querySelector('.fraud-widget-btn-primary');
    const action = proceedBtn.dataset.action || 'proceed';
    
    if (action === 'verify') {
      // Show verification form
      this.showVerificationForm();
    } else if (action === 'contact') {
      // Show contact support message
      alert('This transaction has been flagged as high risk. Please contact customer support for assistance.');
    } else {
      // Proceed with transaction
      this.hide();
      
      // Dispatch event for successful transaction
      const event = new CustomEvent('transaction:approved', {
        detail: {
          transaction: this.transactionData,
          securityLevel: this.securityLevel
        }
      });
      document.dispatchEvent(event);
      
      // Show success message
      alert('Transaction approved!');
    }
  }
  
  /**
   * Show verification form for step-up authentication
   */
  showVerificationForm() {
    const body = this.element.querySelector('.fraud-widget-body');
    body.innerHTML = `
      <h4>Additional Verification Required</h4>
      <p>For your security, we need to verify this transaction.</p>
      
      <div class="fraud-widget-form-group">
        <label class="fraud-widget-label">Verification Code</label>
        <input type="text" class="fraud-widget-input" id="verification-code" placeholder="Enter code sent to your device">
      </div>
      
      <div class="verification-timer">
        <div class="timer-text">Code expires in: <span id="timer-countdown">2:00</span></div>
        <button class="resend-btn">Resend Code</button>
      </div>
    `;
    
    // Update footer buttons
    const footer = this.element.querySelector('.fraud-widget-footer');
    footer.innerHTML = `
      <button class="fraud-widget-btn fraud-widget-btn-secondary" id="cancel-verification">Cancel</button>
      <button class="fraud-widget-btn fraud-widget-btn-primary" id="submit-verification">Verify</button>
    `;
    
    // Add verification form styles
    const style = document.createElement('style');
    style.textContent = `
      .verification-timer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 16px;
        font-size: 13px;
      }
      
      .timer-text {
        opacity: 0.8;
      }
      
      .resend-btn {
        background: none;
        border: none;
        color: var(--widget-primary-light);
        cursor: pointer;
        font-size: 13px;
        padding: 0;
      }
      
      body.fraud-widget-dark .resend-btn {
        color: var(--widget-primary-dark);
      }
    `;
    this.element.appendChild(style);
    
    // Add event listeners
    document.getElementById('cancel-verification').addEventListener('click', () => {
      this.handleCancel();
    });
    
    document.getElementById('submit-verification').addEventListener('click', () => {
      const code = document.getElementById('verification-code').value;
      if (code) {
        // Simulate verification success
        this.handleVerificationSuccess();
      } else {
        alert('Please enter the verification code.');
      }
    });
    
    document.querySelector('.resend-btn').addEventListener('click', () => {
      alert('A new verification code has been sent.');
      this.startVerificationTimer();
    });
    
    // Start countdown timer
    this.startVerificationTimer();
  }
  
  /**
   * Start verification countdown timer
   */
  startVerificationTimer() {
    const timerElement = document.getElementById('timer-countdown');
    if (!timerElement) return;
    
    let timeLeft = 120; // 2 minutes in seconds
    
    const updateTimer = () => {
      const minutes = Math.floor(timeLeft / 60);
      const seconds = timeLeft % 60;
      timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
      
      if (timeLeft <= 0) {
        clearInterval(timer);
        timerElement.textContent = '0:00';
      } else {
        timeLeft--;
      }
    };
    
    // Initial update
    updateTimer();
    
    // Clear any existing timer
    if (this.verificationTimer) {
      clearInterval(this.verificationTimer);
    }
    
    // Start new timer
    this.verificationTimer = setInterval(updateTimer, 1000);
  }
  
  /**
   * Handle verification success
   */
  handleVerificationSuccess() {
    // Clear verification timer
    if (this.verificationTimer) {
      clearInterval(this.verificationTimer);
      this.verificationTimer = null;
    }
    
    // Hide widget
    this.hide();
    
    // Dispatch event for successful verification
    const event = new CustomEvent('transaction:verified', {
      detail: {
        transaction: this.transactionData,
        securityLevel: this.securityLevel
      }
    });
    document.dispatchEvent(event);
    
    // Show success message
    alert('Verification successful! Transaction approved.');
  }
  
  /**
   * Handle cancel button click
   */
  handleCancel() {
    // Hide widget
    this.hide();
    
    // Dispatch event for cancelled transaction
    const event = new CustomEvent('transaction:cancelled', {
      detail: {
        transaction: this.transactionData,
        securityLevel: this.securityLevel
      }
    });
    document.dispatchEvent(event);
  }
  
  /**
   * Show the widget
   */
  show() {
    if (window.widgetManager) {
      window.widgetManager.show(this.widgetId);
    } else {
      this.element.style.display = 'block';
    }
  }
  
  /**
   * Hide the widget
   */
  hide() {
    if (window.widgetManager) {
      window.widgetManager.hide(this.widgetId);
    } else {
      this.element.style.display = 'none';
    }
  }
}

// Create global instance
window.addEventListener('DOMContentLoaded', () => {
  window.creditCardFraudWidget = new CreditCardFraudWidget();
});