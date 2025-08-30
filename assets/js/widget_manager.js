/**
 * Widget Manager for Fraud Detection System
 * Controls visibility, positioning, and behavior of fraud detection widgets
 */

class WidgetManager {
  constructor() {
    this.widgets = {};
    this.defaultSettings = {
      position: 'bottom-right',
      theme: 'auto', // auto, light, dark
      animation: 'fade', // fade, slide, none
      autoHide: false,
      autoHideDelay: 5000, // ms
      zIndex: 9999
    };
    
    // Initialize theme based on user preference
    this.initTheme();
    
    // Create container for widgets
    this.createWidgetContainer();
  }
  
  /**
   * Initialize theme based on user preference or system setting
   */
  initTheme() {
    const savedTheme = localStorage.getItem('fraud-widget-theme');
    if (savedTheme) {
      this.currentTheme = savedTheme;
    } else {
      // Default to system preference
      this.currentTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    
    // Add theme class to body
    document.body.classList.add(`fraud-widget-${this.currentTheme}`);
    
    // Listen for system theme changes
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
      if (this.defaultSettings.theme === 'auto') {
        this.setTheme(e.matches ? 'dark' : 'light');
      }
    });
  }
  
  /**
   * Set theme for all widgets
   * @param {string} theme - 'light', 'dark', or 'auto'
   */
  setTheme(theme) {
    if (theme === 'auto') {
      theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    
    document.body.classList.remove('fraud-widget-light', 'fraud-widget-dark');
    document.body.classList.add(`fraud-widget-${theme}`);
    this.currentTheme = theme;
    localStorage.setItem('fraud-widget-theme', theme);
  }
  
  /**
   * Create container for all widgets
   */
  createWidgetContainer() {
    const container = document.createElement('div');
    container.id = 'fraud-widget-container';
    container.style.position = 'fixed';
    container.style.pointerEvents = 'none'; // Container doesn't block clicks
    container.style.width = '100%';
    container.style.height = '100%';
    container.style.top = '0';
    container.style.left = '0';
    container.style.zIndex = this.defaultSettings.zIndex;
    document.body.appendChild(container);
    
    this.container = container;
    
    // Add global styles
    this.addGlobalStyles();
  }
  
  /**
   * Add global styles for widgets
   */
  addGlobalStyles() {
    if (document.getElementById('fraud-widget-styles')) return;
    
    const style = document.createElement('style');
    style.id = 'fraud-widget-styles';
    style.textContent = `
      .fraud-widget {
        position: absolute;
        pointer-events: auto;
        font-family: 'Poppins', sans-serif;
        font-size: 14px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        overflow: hidden;
        transition: all 0.3s ease;
        background: #fff;
        color: #333;
      }
      
      body.fraud-widget-dark .fraud-widget {
        background: #1e293b;
        color: #f8fafc;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
      }
      
      .fraud-widget-top-left {
        top: 20px;
        left: 20px;
      }
      
      .fraud-widget-top-right {
        top: 20px;
        right: 20px;
      }
      
      .fraud-widget-bottom-left {
        bottom: 20px;
        left: 20px;
      }
      
      .fraud-widget-bottom-right {
        bottom: 20px;
        right: 20px;
      }
      
      .fraud-widget-top-center {
        top: 20px;
        left: 50%;
        transform: translateX(-50%);
      }
      
      .fraud-widget-bottom-center {
        bottom: 20px;
        left: 50%;
        transform: translateX(-50%);
      }
      
      /* Animation classes */
      .fraud-widget-fade-in {
        opacity: 1;
      }
      
      .fraud-widget-fade-out {
        opacity: 0;
      }
      
      .fraud-widget-slide-in-right {
        transform: translateX(0);
      }
      
      .fraud-widget-slide-out-right {
        transform: translateX(100%);
      }
      
      .fraud-widget-slide-in-left {
        transform: translateX(0);
      }
      
      .fraud-widget-slide-out-left {
        transform: translateX(-100%);
      }
    `;
    
    document.head.appendChild(style);
  }
  
  /**
   * Register a new widget
   * @param {string} id - Unique identifier for the widget
   * @param {HTMLElement} element - The widget element
   * @param {Object} settings - Widget settings
   * @returns {HTMLElement} - The registered widget element
   */
  register(id, element, settings = {}) {
    if (this.widgets[id]) {
      console.warn(`Widget with ID ${id} already exists. Replacing.`);
      this.remove(id);
    }
    
    // Merge settings with defaults
    const widgetSettings = { ...this.defaultSettings, ...settings };
    
    // Add widget classes
    element.classList.add('fraud-widget');
    element.classList.add(`fraud-widget-${widgetSettings.position}`);
    element.dataset.widgetId = id;
    
    // Set initial state
    if (widgetSettings.hidden) {
      element.style.display = 'none';
    }
    
    // Store widget reference
    this.widgets[id] = {
      element,
      settings: widgetSettings,
      visible: !widgetSettings.hidden,
      autoHideTimer: null
    };
    
    // Add to container
    this.container.appendChild(element);
    
    return element;
  }
  
  /**
   * Show a widget with animation
   * @param {string} id - Widget ID
   */
  show(id) {
    const widget = this.widgets[id];
    if (!widget) return;
    
    const { element, settings } = widget;
    
    // Clear any existing auto-hide timer
    if (widget.autoHideTimer) {
      clearTimeout(widget.autoHideTimer);
      widget.autoHideTimer = null;
    }
    
    // Show the element
    element.style.display = 'block';
    
    // Apply animation
    setTimeout(() => {
      if (settings.animation === 'fade') {
        element.classList.add('fraud-widget-fade-in');
        element.classList.remove('fraud-widget-fade-out');
      } else if (settings.animation === 'slide') {
        if (settings.position.includes('right')) {
          element.classList.add('fraud-widget-slide-in-right');
          element.classList.remove('fraud-widget-slide-out-right');
        } else {
          element.classList.add('fraud-widget-slide-in-left');
          element.classList.remove('fraud-widget-slide-out-left');
        }
      }
    }, 10);
    
    widget.visible = true;
    
    // Set auto-hide timer if enabled
    if (settings.autoHide) {
      widget.autoHideTimer = setTimeout(() => {
        this.hide(id);
      }, settings.autoHideDelay);
    }
  }
  
  /**
   * Hide a widget with animation
   * @param {string} id - Widget ID
   */
  hide(id) {
    const widget = this.widgets[id];
    if (!widget || !widget.visible) return;
    
    const { element, settings } = widget;
    
    // Apply animation
    if (settings.animation === 'fade') {
      element.classList.remove('fraud-widget-fade-in');
      element.classList.add('fraud-widget-fade-out');
    } else if (settings.animation === 'slide') {
      if (settings.position.includes('right')) {
        element.classList.remove('fraud-widget-slide-in-right');
        element.classList.add('fraud-widget-slide-out-right');
      } else {
        element.classList.remove('fraud-widget-slide-in-left');
        element.classList.add('fraud-widget-slide-out-left');
      }
    }
    
    // Hide after animation completes
    setTimeout(() => {
      element.style.display = 'none';
    }, 300);
    
    widget.visible = false;
  }
  
  /**
   * Toggle widget visibility
   * @param {string} id - Widget ID
   */
  toggle(id) {
    const widget = this.widgets[id];
    if (!widget) return;
    
    if (widget.visible) {
      this.hide(id);
    } else {
      this.show(id);
    }
  }
  
  /**
   * Update widget settings
   * @param {string} id - Widget ID
   * @param {Object} settings - New settings
   */
  updateSettings(id, settings) {
    const widget = this.widgets[id];
    if (!widget) return;
    
    // Update position if changed
    if (settings.position && settings.position !== widget.settings.position) {
      widget.element.classList.remove(`fraud-widget-${widget.settings.position}`);
      widget.element.classList.add(`fraud-widget-${settings.position}`);
    }
    
    // Merge settings
    widget.settings = { ...widget.settings, ...settings };
  }
  
  /**
   * Remove a widget
   * @param {string} id - Widget ID
   */
  remove(id) {
    const widget = this.widgets[id];
    if (!widget) return;
    
    // Clear any auto-hide timer
    if (widget.autoHideTimer) {
      clearTimeout(widget.autoHideTimer);
    }
    
    // Remove from DOM
    this.container.removeChild(widget.element);
    
    // Remove from registry
    delete this.widgets[id];
  }
  
  /**
   * Remove all widgets
   */
  removeAll() {
    Object.keys(this.widgets).forEach(id => {
      this.remove(id);
    });
  }
}

// Create global instance
const widgetManager = new WidgetManager();

// Export for use in other modules
window.widgetManager = widgetManager;