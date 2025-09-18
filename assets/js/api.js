const API_BASE_URL = '/api';

class API {
    static async request(endpoint, options = {}) {
        const url = `${API_BASE_URL}/${endpoint}`;
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'include',
        };

        try {
            const response = await fetch(url, { ...defaultOptions, ...options });
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.error || 'An error occurred');
            }

            return data.data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }

    // Auth endpoints
    static async register(userData) {
        return this.request('register', {
            method: 'POST',
            body: JSON.stringify(userData)
        });
    }

    static async login(credentials) {
        return this.request('login', {
            method: 'POST',
            body: JSON.stringify(credentials)
        });
    }

    // Product endpoints
    static async getProducts(categoryId = null, limit = 10, offset = 0) {
        const params = new URLSearchParams({
            limit: limit.toString(),
            offset: offset.toString()
        });
        if (categoryId) params.append('categoryId', categoryId);
        
        return this.request(`products?${params.toString()}`);
    }

    static async createProduct(productData) {
        return this.request('products', {
            method: 'POST',
            body: JSON.stringify(productData)
        });
    }

    // Cart endpoints
    static async getCart(userId) {
        return this.request(`cart?userId=${userId}`);
    }

    static async addToCart(userId, productId, quantity) {
        return this.request('cart', {
            method: 'POST',
            body: JSON.stringify({ userId, productId, quantity })
        });
    }

    // Order endpoints
    static async createOrder(orderData) {
        return this.request('orders', {
            method: 'POST',
            body: JSON.stringify(orderData)
        });
    }

    // Fraud detection endpoints
    static async scoreTransaction(transactionData) {
        return this.request('fraud_detection', {
            method: 'POST',
            body: JSON.stringify({ transaction: transactionData })
        });
    }

    static async scoreLogin(loginData) {
        return this.request('fraud_detection', {
            method: 'POST',
            body: JSON.stringify({ login: loginData })
        });
    }

    static async scoreReturn(returnData) {
        return this.request('fraud_detection', {
            method: 'POST',
            body: JSON.stringify({ return: returnData })
        });
    }

    // Alerts endpoints
    static async createAlert(userId, message) {
        return this.request('alerts', {
            method: 'POST',
            body: JSON.stringify({ userId, message })
        });
    }

    static async getAlerts(userId) {
        return this.request(`alerts?userId=${userId}`);
    }

    // Behavioral analysis endpoints
    static async analyzeBehavior(userId, behaviorData) {
        return this.request('behavioral_analysis', {
            method: 'POST',
            body: JSON.stringify({ userId, behaviorData })
        });
    }

    // Notifications endpoints
    static async createNotification(userId, message) {
        return this.request('notifications', {
            method: 'POST',
            body: JSON.stringify({ userId, message })
        });
    }

    static async getNotifications(userId) {
        return this.request(`notifications?userId=${userId}`);
    }

    // Real-time monitoring endpoints
    static async monitorEvent(eventType, eventData) {
        return this.request('realtime_monitoring', {
            method: 'POST',
            body: JSON.stringify({ eventType, eventData })
        });
    }

    // Banking endpoints
    static async createBankAccount(userId, accountType) {
        return this.request('bank/accounts', {
            method: 'POST',
            body: JSON.stringify({ userId, accountType })
        });
    }

    static async getAccountBalance(userId, accountNumber) {
        return this.request(`bank/accounts?userId=${userId}&accountNumber=${accountNumber}`);
    }
}

// Toast notification utility
class Toast {
    static show(message, type = 'success') {
        const toastContainer = document.querySelector('.toast-container') ||
            document.body.appendChild(document.createElement('div'));
        toastContainer.className = 'toast-container';

        const toast = document.createElement('div');
        toast.className = `toast bg-${type} text-white`;
        toast.textContent = message;

        toastContainer.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    static success(message) {
        this.show(message, 'success');
    }

    static error(message) {
        this.show(message, 'danger');
    }
}