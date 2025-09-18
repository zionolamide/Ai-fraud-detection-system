class Banking {
    static async initialize() {
        this.accountBalance = document.getElementById('accountBalance');
        this.createAccountBtn = document.getElementById('createAccountBtn');
        
        if (Auth.isAuthenticated()) {
            await this.loadAccountInfo();
            this.setupCreateAccountButton();
        }
    }

    static async loadAccountInfo() {
        try {
            // In a real implementation, this would fetch account info from the API
            // For now, we'll simulate an account
            const balance = 1250.75;
            this.updateBalanceDisplay(balance);
        } catch (error) {
            Toast.error('Failed to load account information');
            console.error(error);
        }
    }

    static updateBalanceDisplay(balance) {
        this.accountBalance.textContent = balance.toFixed(2);
    }

    static setupCreateAccountButton() {
        this.createAccountBtn.addEventListener('click', async () => {
            if (!Auth.requireAuth()) return;

            try {
                this.createAccountBtn.disabled = true;
                // In a real implementation, this would call the API to create an account
                // For now, we'll simulate account creation
                setTimeout(() => {
                    Toast.success('Virtual account created successfully!');
                    this.updateBalanceDisplay(1000.00); // Default starting balance
                    this.createAccountBtn.disabled = false;
                }, 1000);
            } catch (error) {
                Toast.error('Failed to create account');
                console.error(error);
                this.createAccountBtn.disabled = false;
            }
        });
    }

    static async depositFunds(amount) {
        if (!Auth.requireAuth()) return false;

        try {
            // In a real implementation, this would call the API to deposit funds
            // For now, we'll simulate a deposit
            const currentBalance = parseFloat(this.accountBalance.textContent);
            const newBalance = currentBalance + amount;
            this.updateBalanceDisplay(newBalance);
            Toast.success(`$${amount.toFixed(2)} deposited successfully!`);
            return true;
        } catch (error) {
            Toast.error('Failed to deposit funds');
            console.error(error);
            return false;
        }
    }

    static async withdrawFunds(amount) {
        if (!Auth.requireAuth()) return false;

        try {
            const currentBalance = parseFloat(this.accountBalance.textContent);
            if (amount > currentBalance) {
                Toast.error('Insufficient funds');
                return false;
            }

            // In a real implementation, this would call the API to withdraw funds
            // For now, we'll simulate a withdrawal
            const newBalance = currentBalance - amount;
            this.updateBalanceDisplay(newBalance);
            Toast.success(`$${amount.toFixed(2)} withdrawn successfully!`);
            return true;
        } catch (error) {
            Toast.error('Failed to withdraw funds');
            console.error(error);
            return false;
        }
    }
}