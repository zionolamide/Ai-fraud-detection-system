/**
 * Risk Indicators for Fraud Detection System
 * Provides visual indicators for different risk levels
 */

class RiskIndicator {
  constructor(options = {}) {
    this.options = {
      container: document.body,
      position: 'inline', // inline, toast, or badge
      autoHide: true,
      hideDelay: 5000, // 5 seconds
      showIcon: true,
      showScore: true,
      showFactors: true,
      maxFactors: 3,
      ...options
    };
    
    this.element = null;
    this.toastElement = null;
    this.hideTimeout = null;
  }
  
  /**
   * Show a risk indicator
   * @param {Object} riskData - The risk data to display
   * @param {number} riskData.score - The risk score (0-100)
   * @param {string} riskData.level - The risk level (low, medium, high)
   * @param {string} riskData.message - The risk message
   * @param {Array} riskData.factors - The risk factors
   * @param {string} riskData.action - The recommended action
   */
  show(riskData) {
    // Clear any existing timeout
    if (this.hideTimeout) {
      clearTimeout(this.hideTimeout);
      this.hideTimeout = null;
    }
    
    // Determine risk level if not provided
    if (!riskData.level) {
      if (riskData.score < 30) {
        riskData.level = 'low';
      } else if (riskData.score < 70) {
        riskData.level = 'medium';
      } else {
        riskData.level = 'high';
      }
    }
    
    // Create or update the indicator based on position
    switch (this.options.position) {
      case 'toast':
        this.showToast(riskData);
        break;
      case 'badge':
        this.showBadge(riskData);
        break;
      case 'inline':
      default:
        this.showInline(riskData);
        break;
    }
    
    // Auto-hide if enabled
    if (this.options.autoHide) {
      this.hideTimeout = setTimeout(() => {
        this.hide();
      }, this.options.hideDelay);
    }
    
    return this;
  }
  
  /**
   * Show an inline risk indicator
   * @param {Object} riskData - The risk data to display
   */
  showInline(riskData) {
    // Create element if it doesn't exist
    if (!this.element) {
      this.element = document.createElement('div');
      this.options.container.appendChild(this.element);
    }
    
    // Set classes
    this.element.className = `risk-indicator risk-indicator-${riskData.level}`;
    
    // Build content
    let content = '';
    
    // Add icon if enabled
    if (this.options.showIcon) {
      content += this.getRiskIcon(riskData.level);
    }
    
    // Add score if enabled
    if (this.options.showScore && riskData.score !== undefined) {
      content += `<div class="risk-score risk-score-${riskData.level}">${Math.round(riskData.score)}</div>`;
    }
    
    // Add message
    content += `<div class="risk-message">${riskData.message || this.getDefaultMessage(riskData.level)}</div>`;
    
    // Add factors if enabled
    if (this.options.showFactors && riskData.factors && riskData.factors.length > 0) {
      content += this.buildFactorsList(riskData.factors);
    }
    
    // Set content
    this.element.innerHTML = content;
  }
  
  /**
   * Show a toast risk indicator
   * @param {Object} riskData - The risk data to display
   */
  showToast(riskData) {
    // Remove existing toast if it exists
    if (this.toastElement) {
      document.body.removeChild(this.toastElement);
    }
    
    // Create new toast
    this.toastElement = document.createElement('div');
    this.toastElement.className = `risk-toast risk-toast-${riskData.level}`;
    
    // Build content
    let content = '';
    
    // Add icon
    content += `<div class="risk-toast-icon">${this.getRiskIcon(riskData.level)}</div>`;
    
    // Add content
    content += `
      <div class="risk-toast-content">
        <div class="risk-toast-title">${this.getRiskTitle(riskData.level)}</div>
        <div class="risk-toast-message">${riskData.message || this.getDefaultMessage(riskData.level)}</div>
      </div>
    `;
    
    // Add close button
    content += `
      <button class="risk-toast-close">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    `;
    
    // Set content
    this.toastElement.innerHTML = content;
    
    // Add event listener for close button
    const closeBtn = this.toastElement.querySelector('.risk-toast-close');
    if (closeBtn) {
      closeBtn.addEventListener('click', () => this.hideToast());
    }
    
    // Add to document
    document.body.appendChild(this.toastElement);
  }
  
  /**
   * Show a badge risk indicator
   * @param {Object} riskData - The risk data to display
   */
  showBadge(riskData) {
    // Create element if it doesn't exist
    if (!this.element) {
      this.element = document.createElement('div');
      this.element.className = 'risk-badge';
      this.options.container.appendChild(this.element);
    }
    
    // Set classes
    this.element.className = `risk-score risk-score-${riskData.level} risk-pulse`;
    
    // Set content
    this.element.innerHTML = Math.round(riskData.score || 0);
    
    // Add tooltip with message
    this.element.title = riskData.message || this.getDefaultMessage(riskData.level);
  }
  
  /**
   * Hide the risk indicator
   */
  hide() {
    if (this.element) {
      this.element.classList.add('risk-fade-out');
      setTimeout(() => {
        if (this.element && this.element.parentNode) {
          this.element.parentNode.removeChild(this.element);
        }
        this.element = null;
      }, 300);
    }
    
    this.hideToast();
  }
  
  /**
   * Hide the toast
   */
  hideToast() {
    if (this.toastElement) {
      this.toastElement.style.animation = 'toastSlideOut 0.3s forwards';
      setTimeout(() => {
        if (this.toastElement && this.toastElement.parentNode) {
          this.toastElement.parentNode.removeChild(this.toastElement);
        }
        this.toastElement = null;
      }, 300);
    }
  }
  
  /**
   * Build the risk factors list HTML
   * @param {Array} factors - The risk factors
   * @returns {string} The HTML for the risk factors list
   */
  buildFactorsList(factors) {
    // Limit factors to max
    const limitedFactors = factors.slice(0, this.options.maxFactors);
    
    let html = '<div class="risk-factors">';
    html += '<div class="risk-factors-title">Risk Factors:</div>';
    
    // Add each factor
    limitedFactors.forEach(factor => {
      html += `
        <div class="risk-factor-item">
          <div class="risk-factor-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
          </div>
          <div class="risk-factor-text">${factor}</div>
        </div>
      `;
    });
    
    html += '</div>';
    return html;
  }
  
  /**
   * Get the risk icon based on level
   * @param {string} level - The risk level
   * @returns {string} The HTML for the risk icon
   */
  getRiskIcon(level) {
    switch (level) {
      case 'low':
        return `
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
          </svg>
        `;
      case 'medium':
        return `
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
        `;
      case 'high':
        return `
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polygon points="7.86 2 16.14 2 22 7.86 22 16.14 16.14 22 7.86 22 2 16.14 2 7.86 7.86 2"></polygon>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
        `;
      default:
        return '';
    }
  }
  
  /**
   * Get the default message based on risk level
   * @param {string} level - The risk level
   * @returns {string} The default message
   */
  getDefaultMessage(level) {
    switch (level) {
      case 'low':
        return 'Low risk detected. Transaction appears safe.';
      case 'medium':
        return 'Medium risk detected. Additional verification recommended.';
      case 'high':
        return 'High risk detected. Action blocked for your protection.';
      default:
        return 'Risk assessment completed.';
    }
  }
  
  /**
   * Get the risk title based on level
   * @param {string} level - The risk level
   * @returns {string} The risk title
   */
  getRiskTitle(level) {
    switch (level) {
      case 'low':
        return 'Low Risk';
      case 'medium':
        return 'Medium Risk';
      case 'high':
        return 'High Risk';
      default:
        return 'Risk Assessment';
    }
  }
}

// Make available globally
window.RiskIndicator = RiskIndicator;