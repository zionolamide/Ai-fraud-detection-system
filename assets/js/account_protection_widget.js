/**
 * Account Protection Widget
 * Provides silent device verification and account protection features
 * Integrated with the e-commerce platform for enhanced security
 */

class AccountProtectionWidget {
  constructor(options = {}) {
    this.options = {
      position: 'top-right',
      autoShow: false, // Only show when suspicious activity detected
      silentVerification: true, // Verify devices without user interaction
      ...options
    };
    
    this.widgetId = 'account-protection-widget';
    this.element = null;
    this.loginData = null;
    this.deviceTrusted = false;
    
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
        hidden: true // Start hidden
      });
    } else {
      console.error('Widget Manager not found. Make sure to include widget_manager.js before this script.');
    }
    
    // Add event listeners for login forms
    this.addLoginListeners();
    
    // Add event listeners for e-commerce specific actions
    this.addEcommerceListeners();
    
    // Perform silent device verification if enabled
    if (this.options.silentVerification) {
      this.performSilentVerification();
    }
  }
  
  /**
   * Add event listeners for e-commerce specific actions
   */
  addEcommerceListeners() {
    // Listen for checkout button clicks
    document.addEventListener('click', (e) => {
      if (e.target && e.target.id === 'checkoutBtn') {
        this.analyzeCheckoutAttempt();
      }
    });
    
    // Listen for add to cart actions
    document.addEventListener('click', (e) => {
      if (e.target && e.target.classList.contains('add-to-cart')) {
        const productId = e.target.dataset.productId;
        if (productId) {
          this.analyzeAddToCartAction(productId);
        }
      }
    });
    
    // Listen for banking actions
    document.addEventListener('click', (e) => {
      if (e.target && e.target.id === 'createAccountBtn') {
        this.analyzeBankingAction('create_account');
      }
    });
  }
  
  /**
   * Analyze a checkout attempt for potential fraud
   */
  analyzeCheckoutAttempt() {
    // Get cart data from the page if available
    let cartTotal = 0;
    const cartTotalElement = document.getElementById('cartTotal');
    if (cartTotalElement) {
      cartTotal = parseFloat(cartTotalElement.textContent);
    }
    
    // Prepare data for AI analysis
    const data = {
      event_type: 'checkout',
      user_id: this.getUserId(),
      amount: cartTotal,
      device: this.getDeviceInfo(),
      timestamp: new Date().toISOString()
    };
    
    // Send to AI service
    this.sendToAIService(data);
  }
  
  /**
   * Analyze an add to cart action for potential fraud
   * @param {string} productId - The ID of the product being added
   */
  analyzeAddToCartAction(productId) {
    // Prepare data for AI analysis
    const data = {
      event_type: 'add_to_cart',
      user_id: this.getUserId(),
      product_id: productId,
      device: this.getDeviceInfo(),
      timestamp: new Date().toISOString()
    };
    
    // Send to AI service
    this.sendToAIService(data);
  }
  
  /**
   * Analyze a banking action for potential fraud
   * @param {string} actionType - The type of banking action
   */
  analyzeBankingAction(actionType) {
    // Prepare data for AI analysis
    const data = {
      event_type: 'banking',
      action_type: actionType,
      user_id: this.getUserId(),
      device: this.getDeviceInfo(),
      timestamp: new Date().toISOString()
    };
    
    // Send to AI service
    this.sendToAIService(data);
  }
  
  /**
 * Analyze a return request for potential fraud
 * @param {Object} returnData - The return request data
 */
analyzeReturnAttempt(returnData) {
  // Prepare data for AI analysis
  const data = {
    event_type: 'return',
    user_id: returnData.userId || this.getUserId(),
    transaction_id: returnData.transactionId,
    reason_text: returnData.reasonText,
    user_return_rate: returnData.userReturnRate,
    item_category_risk: returnData.itemCategoryRisk,
    days_since_purchase: returnData.daysSincePurchase,
    image_match_score: returnData.imageMatchScore,
    device: this.getDeviceInfo(),
    timestamp: new Date().toISOString()
  };
  
  // Log the return attempt for debugging
  console.log('Analyzing return attempt:', data);
  
  // Send to AI service
  this.sendToAIService(data);
}
  
  /**
   * Send data to AI service for analysis
   * @param {Object} data - The data to send
   */
  sendToAIService(data) {
    // In a real implementation, this would send data to an AI service
    // For demo purposes, we'll just log it
    console.log('Sending data to AI service:', data);
    
    // Simulate AI response
    setTimeout(() => {
      const riskScore = Math.random() * 100;
      console.log(`AI Risk Score: ${riskScore}`);
      
      // Determine risk level and factors
      let riskLevel, riskFactors;
      
      if (riskScore < 30) {
        riskLevel = 'low';
        riskFactors = ['Normal usage pattern', 'Known device', 'Typical transaction amount'];
      } else if (riskScore < 70) {
        riskLevel = 'medium';
        riskFactors = ['Unusual location', 'Higher than average amount', 'Recent account changes'];
      } else {
        riskLevel = 'high';
        riskFactors = ['Suspicious IP address', 'Unusual time of transaction', 'Multiple failed attempts'];
      }
      
      // Show risk indicator
      this.showRiskIndicator({
        score: riskScore,
        level: riskLevel,
        factors: riskFactors,
        event_type: data.event_type
      });
      
      // Show widget if risk is high
      if (riskScore > 70) {
        this.showRiskAlert(riskScore, riskFactors);
      }
    }, 1000);
  }
  
  /**
   * Show a risk indicator based on AI analysis
   * @param {Object} riskData - The risk data
   */
  showRiskIndicator(riskData) {
    // Check if RiskIndicator is available
    if (!window.RiskIndicator) {
      console.error('RiskIndicator not found. Make sure to include risk_indicators.js before this script.');
      return;
    }
    
    // Determine container based on event type
    let container;
    let position = 'inline';
    
    switch (riskData.event_type) {
      case 'checkout':
        container = document.querySelector('#checkoutContainer') || document.body;
        position = 'toast';
        break;
      case 'login':
        container = document.querySelector('#loginForm') || document.body;
        break;
      case 'banking':
        container = document.querySelector('#bankingActions') || document.body;
        break;
      case 'add_to_cart':
        container = document.querySelector('#cartContainer') || document.body;
        position = 'badge';
        break;
      case 'return':
        container = document.querySelector('#returnRequestForm') || document.body;
        break;
      default:
        container = document.body;
        position = 'toast';
    }
    
    // Create message based on risk level
    let message;
    switch (riskData.level) {
      case 'low':
        message = `This ${riskData.event_type} appears safe with a low risk score of ${Math.round(riskData.score)}.`;
        break;
      case 'medium':
        message = `This ${riskData.event_type} has some risk factors with a score of ${Math.round(riskData.score)}. Additional verification may be required.`;
        break;
      case 'high':
        message = `This ${riskData.event_type} has been flagged as high risk with a score of ${Math.round(riskData.score)}. Verification required.`;
        break;
      default:
        message = `Risk assessment completed for this ${riskData.event_type}.`;
    }
    
    // Create risk indicator
    const riskIndicator = new RiskIndicator({
      container: container,
      position: position,
      autoHide: position === 'toast',
      hideDelay: 5000,
      showFactors: riskData.level !== 'low'
    });
    
    // Show risk indicator
    riskIndicator.show({
      score: riskData.score,
      level: riskData.level,
      message: message,
      factors: riskData.factors
    });
    
    return riskIndicator;
  }
  
  /**
   * Show a risk alert in the widget
   * @param {number} riskScore - The risk score
   * @param {Array} riskFactors - The risk factors
   */
  showRiskAlert(riskScore, riskFactors) {
    // Create widget if it doesn't exist
    if (!this.element) {
      this.createWidgetElement();
    }
    
    // Update widget content
    const body = this.element.querySelector('.fraud-widget-body');
    if (body) {
      body.innerHTML = `
        <div class="account-status">
          <div class="status-icon danger">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="7.86 2 16.14 2 22 7.86 22 16.14 16.14 22 7.86 22 2 16.14 2 7.86 7.86 2"></polygon><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
          </div>
          <div class="status-text">
            <span class="status-label">Risk Detected</span>
            <span class="status-value">High Risk (${Math.round(riskScore)}%)</span>
          </div>
        </div>
        
        <div class="risk-indicator risk-indicator-high">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polygon points="7.86 2 16.14 2 22 7.86 22 16.14 16.14 22 7.86 22 2 16.14 2 7.86 7.86 2"></polygon>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <div class="risk-message">We've detected unusual activity on your account. Please verify your identity to continue.</div>
        </div>
        
        <div class="risk-factors">
          <div class="risk-factors-title">Risk Factors:</div>
          ${riskFactors.map(factor => `
            <div class="risk-factor-item">
              <div class="risk-factor-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
              </div>
              <div class="risk-factor-text">${factor}</div>
            </div>
          `).join('')}
        </div>
        
        <div class="verification-form">
          <h4>Verify your identity</h4>
          <div class="verification-options">
            <div class="verification-option">
              <div class="option-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
              </div>
              <div class="option-text">
                <div class="option-title">SMS Verification</div>
                <div class="option-desc">Receive a code via text message</div>
              </div>
            </div>
            <div class="verification-option">
              <div class="option-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
              </div>
              <div class="option-text">
                <div class="option-title">Email Verification</div>
                <div class="option-desc">Receive a code via email</div>
              </div>
            </div>
          </div>
        </div>
      `;
      
      // Add event listeners to verification options
      const options = body.querySelectorAll('.verification-option');
      options.forEach(option => {
        option.addEventListener('click', () => {
          options.forEach(o => o.classList.remove('selected'));
          option.classList.add('selected');
          
          // Add a verify button if not already present
          if (!body.querySelector('.verify-btn')) {
            const verifyBtn = document.createElement('button');
            verifyBtn.className = 'fraud-widget-btn fraud-widget-btn-primary';
            verifyBtn.textContent = 'Send Verification Code';
            verifyBtn.addEventListener('click', () => this.sendVerificationCode());
            body.appendChild(verifyBtn);
          }
        });
      });
    }
    
    // Show the widget
    this.show();
  }
  
  /**
   * Get the current user ID from the page
   * @returns {string} The user ID or 'unknown' if not found
   */
  getUserId() {
    // Try to get user ID from Auth class if available
    if (window.Auth && window.Auth.currentUser) {
      return window.Auth.currentUser.id;
    }
    return 'unknown';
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
    title.textContent = 'Account Security';
    
    const closeBtn = document.createElement('button');
    closeBtn.className = 'fraud-widget-close';
    closeBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';
    closeBtn.addEventListener('click', () => this.hide());
    
    header.appendChild(title);
    header.appendChild(closeBtn);
    
    // Widget body (default content - will be updated based on state)
    const body = document.createElement('div');
    body.className = 'fraud-widget-body';
    body.innerHTML = `
      <div class="account-status">
        <div class="status-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
        </div>
        <div class="status-text">
          <span class="status-label">Account Status:</span>
          <span class="status-value">Secure</span>
        </div>
      </div>
    `;
    
    // Widget footer
    const footer = document.createElement('div');
    footer.className = 'fraud-widget-footer';
    
    const dismissBtn = document.createElement('button');
    dismissBtn.className = 'fraud-widget-btn fraud-widget-btn-primary';
    dismissBtn.textContent = 'Dismiss';
    dismissBtn.addEventListener('click', () => this.hide());
    
    footer.appendChild(dismissBtn);
    
    // Assemble widget
    element.appendChild(header);
    element.appendChild(body);
    element.appendChild(footer);
    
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
      .account-status {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
      }
      
      .status-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: rgba(16, 185, 129, 0.1);
        color: var(--widget-success-light);
      }
      
      body.fraud-widget-dark .status-icon {
        color: var(--widget-success-dark);
      }
      
      .status-icon.warning {
        background-color: rgba(245, 158, 11, 0.1);
        color: var(--widget-warning-light);
      }
      
      body.fraud-widget-dark .status-icon.warning {
        color: var(--widget-warning-dark);
      }
      
      .status-icon.danger {
        background-color: rgba(239, 68, 68, 0.1);
        color: var(--widget-danger-light);
      }
      
      body.fraud-widget-dark .status-icon.danger {
        color: var(--widget-danger-dark);
      }
      
      .status-text {
        display: flex;
        flex-direction: column;
      }
      
      .status-label {
        font-size: 12px;
        opacity: 0.7;
      }
      
      .status-value {
        font-weight: 600;
        font-size: 16px;
      }
      
      .device-info {
        margin-top: 16px;
        padding: 12px;
        border-radius: 8px;
        background-color: rgba(0, 0, 0, 0.03);
      }
      
      body.fraud-widget-dark .device-info {
        background-color: rgba(255, 255, 255, 0.05);
      }
      
      .device-info h4 {
        margin: 0 0 8px 0;
        font-size: 14px;
        font-weight: 600;
      }
      
      .device-details {
        display: flex;
        flex-direction: column;
        gap: 6px;
        font-size: 13px;
      }
      
      .device-detail {
        display: flex;
        justify-content: space-between;
      }
      
      .detail-label {
        opacity: 0.7;
      }
      
      .verification-form {
        margin-top: 16px;
      }
      
      .verification-form h4 {
        margin: 0 0 12px 0;
        font-size: 15px;
        font-weight: 600;
      }
      
      .verification-options {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-bottom: 16px;
      }
      
      .verification-option {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px;
        border-radius: 8px;
        border: 1px solid var(--widget-border-light);
        cursor: pointer;
        transition: all 0.2s ease;
      }
      
      body.fraud-widget-dark .verification-option {
        border-color: var(--widget-border-dark);
      }
      
      .verification-option:hover {
        background-color: rgba(0, 0, 0, 0.02);
      }
      
      body.fraud-widget-dark .verification-option:hover {
        background-color: rgba(255, 255, 255, 0.05);
      }
      
      .verification-option.selected {
        border-color: var(--widget-primary-light);
        background-color: rgba(59, 130, 246, 0.05);
      }
      
      body.fraud-widget-dark .verification-option.selected {
        border-color: var(--widget-primary-dark);
        background-color: rgba(96, 165, 250, 0.05);
      }
      
      .option-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background-color: rgba(59, 130, 246, 0.1);
        color: var(--widget-primary-light);
      }
      
      body.fraud-widget-dark .option-icon {
        color: var(--widget-primary-dark);
      }
      
      .option-text {
        flex: 1;
      }
      
      .option-title {
        font-weight: 500;
        font-size: 14px;
        margin-bottom: 2px;
      }
      
      .option-description {
        font-size: 12px;
        opacity: 0.7;
      }
      
      .account-lockdown {
        margin-top: 16px;
        padding: 16px;
        border-radius: 8px;
        background-color: rgba(239, 68, 68, 0.1);
        color: var(--widget-danger-light);
        text-align: center;
      }
      
      body.fraud-widget-dark .account-lockdown {
        color: var(--widget-danger-dark);
      }
      
      .lockdown-icon {
        margin-bottom: 12px;
      }
      
      .lockdown-title {
        font-weight: 600;
        font-size: 16px;
        margin-bottom: 8px;
      }
      
      .lockdown-description {
        font-size: 14px;
        margin-bottom: 16px;
      }
      
      .lockdown-timer {
        font-size: 13px;
        opacity: 0.8;
        margin-top: 12px;
      }
    `;
    
    element.appendChild(style);
  }
  
  /**
   * Add event listeners to login forms
   */
  addLoginListeners() {
    // Listen for form submissions
    document.addEventListener('submit', (event) => {
      const form = event.target;
      
      // Check if this is a login form
      if (this.isLoginForm(form)) {
        event.preventDefault();
        
        // Extract login data from form
        const loginData = this.extractLoginData(form);
        
        // Score the login attempt
        this.scoreLogin(loginData);
      }
    });
    
    // Listen for custom login events
    document.addEventListener('user:login', (event) => {
      if (event.detail && event.detail.login) {
        this.scoreLogin(event.detail.login);
      }
    });
  }
  
  /**
   * Check if a form is a login form
   * @param {HTMLFormElement} form - The form to check
   * @returns {boolean} - True if it's a login form
   */
  isLoginForm(form) {
    // Check form action, ID, or class
    const action = form.getAttribute('action') || '';
    const id = form.getAttribute('id') || '';
    const className = form.className || '';
    
    return (
      action.includes('login') ||
      action.includes('signin') ||
      id.includes('login') ||
      id.includes('signin') ||
      className.includes('login') ||
      className.includes('signin') ||
      form.querySelector('[name="username"]') ||
      form.querySelector('[name="email"]') ||
      form.querySelector('[name="password"]')
    );
  }
  
  /**
   * Extract login data from a form
   * @param {HTMLFormElement} form - The login form
   * @returns {Object} - Login data
   */
  extractLoginData(form) {
    // Get device fingerprint
    const deviceFingerprint = localStorage.getItem('device_fingerprint') || this.generateDeviceFingerprint();
    
    // Extract user ID (username or email)
    let userId = '';
    const userIdElement = form.querySelector('[name="username"], [name="email"], [name="user_id"]');
    if (userIdElement) {
      userId = userIdElement.value;
    }
    
    // Build login data
    return {
      userId,
      deviceFingerprint,
      ip: '',  // Will be set by server
      country: 'US',
      failedAttempts: this.getFailedAttempts(),
      newDevice: this.isNewDevice(deviceFingerprint) ? 1 : 0,
      geoDistanceKm: 0, // Will be calculated by server
      loginVelocity1h: this.getLoginVelocity(),
      behaviorDeviation: 0 // Will be calculated by server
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
   * Get number of failed login attempts
   * @returns {number} - Number of failed attempts
   */
  getFailedAttempts() {
    const attempts = parseInt(localStorage.getItem('failed_login_attempts') || '0', 10);
    return attempts;
  }
  
  /**
   * Increment failed login attempts
   */
  incrementFailedAttempts() {
    const attempts = this.getFailedAttempts() + 1;
    localStorage.setItem('failed_login_attempts', String(attempts));
    return attempts;
  }
  
  /**
   * Reset failed login attempts
   */
  resetFailedAttempts() {
    localStorage.setItem('failed_login_attempts', '0');
  }
  
  /**
   * Get login velocity (logins in the last hour)
   * @returns {number} - Login velocity
   */
  getLoginVelocity() {
    const now = Date.now();
    const key = 'login_timestamps';
    const timestamps = JSON.parse(localStorage.getItem(key) || '[]');
    
    // Filter to last hour
    const recentTimestamps = timestamps.filter(ts => now - ts < 60 * 60 * 1000);
    
    // Update timestamps
    recentTimestamps.push(now);
    localStorage.setItem(key, JSON.stringify(recentTimestamps));
    
    return recentTimestamps.length;
  }
  
  /**
   * Perform silent device verification
   */
  performSilentVerification() {
    // Check if device is already trusted
    const isTrusted = localStorage.getItem('device_trusted') === 'true';
    if (isTrusted) {
      this.deviceTrusted = true;
      return;
    }
    
    // Get device fingerprint
    const deviceFingerprint = localStorage.getItem('device_fingerprint') || this.generateDeviceFingerprint();
    
    // Check if this is a new device
    if (!this.isNewDevice(deviceFingerprint)) {
      // Device has been seen before, mark as trusted
      localStorage.setItem('device_trusted', 'true');
      this.deviceTrusted = true;
    }
  }
  
  /**
   * Score a login attempt using the API
   * @param {Object} loginData - Login data
   */
  scoreLogin(loginData) {
    this.loginData = loginData;
    
    // Call the login API
    fetch('/Ai-fraud-detection-system/api/login.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(loginData)
    })
    .then(response => response.json())
    .then(data => {
      this.handleLoginResponse(data);
    })
    .catch(error => {
      console.error('Error scoring login:', error);
      
      // Fallback to local scoring for demo
      const score = this.localLoginScoring(loginData);
      this.handleLoginResponse({
        score: score,
        action: score > 0.7 ? 'lock' : (score > 0.4 ? 'mfa' : 'allow'),
        topFactors: [
          { feature: 'new_device', contribution: loginData.newDevice ? 0.3 : 0 },
          { feature: 'failed_attempts', contribution: loginData.failedAttempts > 0 ? 0.2 : 0 },
          { feature: 'login_velocity', contribution: loginData.loginVelocity1h > 3 ? 0.25 : 0 }
        ]
      });
    });
  }
  
  /**
   * Local login scoring for demo/fallback
   * @param {Object} loginData - Login data
   * @returns {number} - Risk score (0-1)
   */
  localLoginScoring(loginData) {
    let score = 0;
    
    // New device is suspicious
    if (loginData.newDevice) {
      score += 0.3;
    }
    
    // Failed attempts increase risk
    score += Math.min(0.4, loginData.failedAttempts * 0.1);
    
    // High login velocity is suspicious
    if (loginData.loginVelocity1h > 3) {
      score += 0.25;
    }
    
    return Math.min(1, score);
  }
  
  /**
   * Handle login response from API
   * @param {Object} response - API response
   */
  handleLoginResponse(response) {
    const score = response.score || 0;
    const action = response.action || 'allow';
    
    // Update widget based on action
    if (action === 'allow') {
      // Login allowed, no need to show widget
      this.resetFailedAttempts();
      this.handleLoginSuccess();
    } else if (action === 'mfa') {
      // Step-up authentication required
      this.showMfaVerification();
    } else if (action === 'lock') {
      // Account lockdown
      this.showAccountLockdown();
    }
  }
  
  /**
   * Handle successful login
   */
  handleLoginSuccess() {
    // Mark device as trusted
    localStorage.setItem('device_trusted', 'true');
    this.deviceTrusted = true;
    
    // Dispatch login success event
    const event = new CustomEvent('login:success', {
      detail: {
        login: this.loginData
      }
    });
    document.dispatchEvent(event);
  }
  
  /**
   * Show MFA verification form
   */
  showMfaVerification() {
    // Update widget content
    const body = this.element.querySelector('.fraud-widget-body');
    body.innerHTML = `
      <div class="account-status">
        <div class="status-icon warning">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
        </div>
        <div class="status-text">
          <span class="status-label">Verification Required</span>
          <span class="status-value">Additional verification needed</span>
        </div>
      </div>
      
      <div class="device-info">
        <h4>Login Attempt Details</h4>
        <div class="device-details">
          <div class="device-detail">
            <span class="detail-label">Device:</span>
            <span class="detail-value">${this.isNewDevice(this.loginData.deviceFingerprint) ? 'New Device' : 'Known Device'}</span>
          </div>
          <div class="device-detail">
            <span class="detail-label">Location:</span>
            <span class="detail-value">${this.loginData.country || 'Unknown'}</span>
          </div>
          <div class="device-detail">
            <span class="detail-label">Time:</span>
            <span class="detail-value">${new Date().toLocaleTimeString()}</span>
          </div>
        </div>
      </div>
      
      <div class="verification-form">
        <h4>Verify Your Identity</h4>
        <div class="verification-options">
          <div class="verification-option" data-method="email">
            <div class="option-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
            </div>
            <div class="option-text">
              <div class="option-title">Email Verification</div>
              <div class="option-description">Receive a code via email</div>
            </div>
          </div>
          
          <div class="verification-option" data-method="sms">
            <div class="option-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
            </div>
            <div class="option-text">
              <div class="option-title">SMS Verification</div>
              <div class="option-description">Receive a code via SMS</div>
            </div>
          </div>
          
          <div class="verification-option" data-method="app">
            <div class="option-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>
            </div>
            <div class="option-text">
              <div class="option-title">Authenticator App</div>
              <div class="option-description">Use your authenticator app</div>
            </div>
          </div>
        </div>
      </div>
    `;
    
    // Update footer buttons
    const footer = this.element.querySelector('.fraud-widget-footer');
    footer.innerHTML = `
      <button class="fraud-widget-btn fraud-widget-btn-secondary">Cancel</button>
      <button class="fraud-widget-btn fraud-widget-btn-primary" disabled>Continue</button>
    `;
    
    // Add event listeners
    const options = body.querySelectorAll('.verification-option');
    options.forEach(option => {
      option.addEventListener('click', () => {
        // Remove selected class from all options
        options.forEach(opt => opt.classList.remove('selected'));
        
        // Add selected class to clicked option
        option.classList.add('selected');
        
        // Enable continue button
        footer.querySelector('.fraud-widget-btn-primary').disabled = false;
      });
    });
    
    // Add continue button listener
    footer.querySelector('.fraud-widget-btn-primary').addEventListener('click', () => {
      const selectedOption = body.querySelector('.verification-option.selected');
      if (selectedOption) {
        const method = selectedOption.dataset.method;
        this.showVerificationCode(method);
      }
    });
    
    // Add cancel button listener
    footer.querySelector('.fraud-widget-btn-secondary').addEventListener('click', () => {
      this.incrementFailedAttempts();
      this.hide();
    });
    
    // Show the widget
    this.show();
  }
  
  /**
   * Show verification code input
   * @param {string} method - Verification method
   */
  showVerificationCode(method) {
    // Update widget content
    const body = this.element.querySelector('.fraud-widget-body');
    
    let methodTitle, methodDescription;
    if (method === 'email') {
      methodTitle = 'Email Verification';
      methodDescription = 'Enter the code sent to your email';
    } else if (method === 'sms') {
      methodTitle = 'SMS Verification';
      methodDescription = 'Enter the code sent to your phone';
    } else {
      methodTitle = 'Authenticator App';
      methodDescription = 'Enter the code from your authenticator app';
    }
    
    body.innerHTML = `
      <div class="account-status">
        <div class="status-icon warning">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
        </div>
        <div class="status-text">
          <span class="status-label">${methodTitle}</span>
          <span class="status-value">${methodDescription}</span>
        </div>
      </div>
      
      <div class="fraud-widget-form-group">
        <label class="fraud-widget-label">Verification Code</label>
        <input type="text" class="fraud-widget-input" id="verification-code" placeholder="Enter verification code">
      </div>
      
      <div class="verification-timer">
        <div class="timer-text">Code expires in: <span id="timer-countdown">5:00</span></div>
        <button class="resend-btn">Resend Code</button>
      </div>
    `;
    
    // Update footer buttons
    const footer = this.element.querySelector('.fraud-widget-footer');
    footer.innerHTML = `
      <button class="fraud-widget-btn fraud-widget-btn-secondary">Cancel</button>
      <button class="fraud-widget-btn fraud-widget-btn-primary">Verify</button>
    `;
    
    // Add verification form styles if not already added
    if (!document.getElementById('verification-timer-style')) {
      const style = document.createElement('style');
      style.id = 'verification-timer-style';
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
      document.head.appendChild(style);
    }
    
    // Add event listeners
    footer.querySelector('.fraud-widget-btn-secondary').addEventListener('click', () => {
      this.incrementFailedAttempts();
      this.hide();
    });
    
    footer.querySelector('.fraud-widget-btn-primary').addEventListener('click', () => {
      const code = document.getElementById('verification-code').value;
      if (code) {
        // Simulate verification success
        this.handleVerificationSuccess();
      } else {
        alert('Please enter the verification code.');
      }
    });
    
    document.querySelector('.resend-btn').addEventListener('click', () => {
      alert(`A new verification code has been sent via ${method}.`);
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
    
    let timeLeft = 300; // 5 minutes in seconds
    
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
    
    // Reset failed attempts
    this.resetFailedAttempts();
    
    // Mark device as trusted
    localStorage.setItem('device_trusted', 'true');
    this.deviceTrusted = true;
    
    // Update widget content to show success
    const body = this.element.querySelector('.fraud-widget-body');
    body.innerHTML = `
      <div class="account-status">
        <div class="status-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
        </div>
        <div class="status-text">
          <span class="status-label">Verification Successful</span>
          <span class="status-value">Your identity has been verified</span>
        </div>
      </div>
      
      <p>You will be redirected to your account shortly.</p>
    `;
    
    // Update footer buttons
    const footer = this.element.querySelector('.fraud-widget-footer');
    footer.innerHTML = `
      <button class="fraud-widget-btn fraud-widget-btn-primary">Continue</button>
    `;
    
    // Add continue button listener
    footer.querySelector('.fraud-widget-btn-primary').addEventListener('click', () => {
      this.hide();
      
      // Dispatch login success event
      const event = new CustomEvent('login:success', {
        detail: {
          login: this.loginData,
          verified: true
        }
      });
      document.dispatchEvent(event);
    });
    
    // Auto-hide after 3 seconds
    setTimeout(() => {
      footer.querySelector('.fraud-widget-btn-primary').click();
    }, 3000);
  }
  
  /**
   * Show account lockdown screen
   */
  showAccountLockdown() {
    // Update widget content
    const body = this.element.querySelector('.fraud-widget-body');
    body.innerHTML = `
      <div class="account-lockdown">
        <div class="lockdown-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
        </div>
        <div class="lockdown-title">Account Temporarily Locked</div>
        <div class="lockdown-description">For your security, we've temporarily locked your account due to suspicious login activity.</div>
        <div class="lockdown-timer">Account will be unlocked in: <span id="lockdown-timer">30:00</span></div>
      </div>
    `;
    
    // Update footer buttons
    const footer = this.element.querySelector('.fraud-widget-footer');
    footer.innerHTML = `
      <button class="fraud-widget-btn fraud-widget-btn-secondary">Contact Support</button>
      <button class="fraud-widget-btn fraud-widget-btn-primary">Verify Identity</button>
    `;
    
    // Add event listeners
    footer.querySelector('.fraud-widget-btn-secondary').addEventListener('click', () => {
      alert('Please contact our support team for assistance with your account.');
    });
    
    footer.querySelector('.fraud-widget-btn-primary').addEventListener('click', () => {
      this.showMfaVerification();
    });
    
    // Start lockdown timer
    this.startLockdownTimer();
    
    // Show the widget
    this.show();
  }
  
  /**
   * Start lockdown countdown timer
   */
  startLockdownTimer() {
    const timerElement = document.getElementById('lockdown-timer');
    if (!timerElement) return;
    
    let timeLeft = 1800; // 30 minutes in seconds
    
    const updateTimer = () => {
      const minutes = Math.floor(timeLeft / 60);
      const seconds = timeLeft % 60;
      timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
      
      if (timeLeft <= 0) {
        clearInterval(timer);
        timerElement.textContent = '0:00';
        
        // Auto-unlock after timer expires
        this.resetFailedAttempts();
        this.showMfaVerification();
      } else {
        timeLeft--;
      }
    };
    
    // Initial update
    updateTimer();
    
    // Clear any existing timer
    if (this.lockdownTimer) {
      clearInterval(this.lockdownTimer);
    }
    
    // Start new timer
    this.lockdownTimer = setInterval(updateTimer, 1000);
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
  window.accountProtectionWidget = new AccountProtectionWidget();
});