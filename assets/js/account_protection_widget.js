// Minimal stub for AccountProtectionWidget to prevent JS errors

class AccountProtectionWidget {
  constructor(options) {
    this.position = options.position || 'top-right';
    this.autoShow = options.autoShow || false;
    this.silentVerification = options.silentVerification || false;
    if (this.autoShow) {
      this.show();
    }
  }

  show() {
    console.log('AccountProtectionWidget shown at position:', this.position);
    // Implement UI or notification display here if needed
  }

  hide() {
    console.log('AccountProtectionWidget hidden');
    // Implement hide logic here if needed
  }
}

// Export globally
window.AccountProtectionWidget = AccountProtectionWidget;
