class Orders {
    static async initialize() {
        this.ordersList = document.getElementById('ordersList');
        
        if (Auth.isAuthenticated()) {
            await this.loadOrders();
        }
        
        // Initialize the account protection widget for return fraud detection
        if (window.AccountProtectionWidget) {
            this.accountProtectionWidget = window.AccountProtectionWidget.getInstance();
        }    
    }

    static async loadOrders() {
        try {
            this.ordersList.classList.add('loading');
            // In a real implementation, this would fetch orders from the API
            // For now, we'll simulate some orders
            const orders = [
                {
                    id: 1,
                    date: new Date().toLocaleDateString(),
                    total: 129.99,
                    status: 'Completed',
                    items: [
                        { name: 'Smartphone', price: 99.99, quantity: 1 },
                        { name: 'Phone Case', price: 15.00, quantity: 2 }
                    ]
                },
                {
                    id: 2,
                    date: new Date(Date.now() - 86400000).toLocaleDateString(),
                    total: 49.99,
                    status: 'Processing',
                    items: [
                        { name: 'Wireless Earbuds', price: 49.99, quantity: 1 }
                    ]
                }
            ];
            
            this.renderOrders(orders);
        } catch (error) {
            Toast.error('Failed to load orders');
            console.error(error);
        } finally {
            this.ordersList.classList.remove('loading');
        }
    }

    static renderOrders(orders) {
        if (!orders || orders.length === 0) {
            this.ordersList.innerHTML = '<p class="text-center">You have no orders yet</p>';
            return;
        }

        this.ordersList.innerHTML = orders.map(order => `
            <div class="card order-card">
                <div class="card-header d-flex justify-content-between">
                    <span>Order #${order.id}</span>
                    <span>${order.date}</span>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <span>Status: <span class="badge ${this.getStatusBadgeClass(order.status)}">${order.status}</span></span>
                        <span>Total: $${order.total.toFixed(2)}</span>
                    </div>
                    <h6>Items:</h6>
                    <ul class="list-group order-items">
                        ${order.items.map(item => `
                            <li class="list-group-item d-flex justify-content-between">
                                <span>${item.name} x ${item.quantity}</span>
                                <span>$${(item.price * item.quantity).toFixed(2)}</span>
                            </li>
                        `).join('')}
                    </ul>
                    ${order.status.toLowerCase() === 'completed' ? `
                    <div class="mt-3">
                        <button class="btn btn-outline-secondary btn-sm return-btn" data-order-id="${order.id}">Request Return</button>
                    </div>
                    ` : ''}
                </div>
            </div>
        `).join('');
        
        // Add event listeners to return buttons
        document.querySelectorAll('.return-btn').forEach(button => {
            button.addEventListener('click', (e) => {
                const orderId = e.target.getAttribute('data-order-id');
                this.showReturnModal(orderId);
            });
        });
    }

    static getStatusBadgeClass(status) {
        switch (status.toLowerCase()) {
            case 'completed':
                return 'bg-success';
            case 'processing':
                return 'bg-warning';
            case 'cancelled':
                return 'bg-danger';
            case 'returned':
                return 'bg-info';
            default:
                return 'bg-secondary';
        }
    }
    
    static showReturnModal(orderId) {
        // Create modal if it doesn't exist
        if (!document.getElementById('returnModal')) {
            const modalHTML = `
            <div class="modal fade" id="returnModal" tabindex="-1" aria-labelledby="returnModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="returnModalLabel">Request Return</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form id="returnForm">
                                <input type="hidden" id="return-order-id">
                                <div class="mb-3">
                                    <label for="return-reason" class="form-label">Reason for Return</label>
                                    <textarea class="form-control" id="return-reason" rows="3" required></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="return-image" class="form-label">Upload Product Image (Optional)</label>
                                    <input type="file" class="form-control" id="return-image" accept="image/*">
                                    <small class="text-muted">Providing an image helps verify the product condition</small>
                                </div>
                                <div class="alert alert-info">
                                    <i class="fas fa-shield-alt me-2"></i> Our AI-powered fraud detection system will analyze your return request to ensure fair processing.
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-primary" id="submit-return">Submit Return Request</button>
                        </div>
                    </div>
                </div>
            </div>`;
            
            const modalContainer = document.createElement('div');
            modalContainer.innerHTML = modalHTML;
            document.body.appendChild(modalContainer.firstChild);
            
            // Add event listener to the submit button
            document.getElementById('submit-return').addEventListener('click', () => this.processReturnRequest());
        }
        
        // Set the order ID in the modal
        document.getElementById('return-order-id').value = orderId;
        
        // Show the modal
        const returnModal = new bootstrap.Modal(document.getElementById('returnModal'));
        returnModal.show();
    }
    
    static async processReturnRequest() {
        const orderId = document.getElementById('return-order-id').value;
        const reasonText = document.getElementById('return-reason').value;
        const imageInput = document.getElementById('return-image');
        
        if (!reasonText) {
            alert('Please provide a reason for your return');
            return;
        }
        
        // Show loading state
        const submitBtn = document.getElementById('submit-return');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...';
        submitBtn.disabled = true;
        
        try {
            // Calculate image match score (in a real app, this would be done server-side)
            let imageMatchScore = 0.8; // Default good match
            if (imageInput.files && imageInput.files[0]) {
                // Simulate image analysis (in a real app, this would be done with computer vision)
                imageMatchScore = Math.random() * 0.5 + 0.5; // Random score between 0.5 and 1.0
            }
            
            // Get user data (in a real app, this would come from the user profile)
            const userId = Auth.getUserId();
            const userReturnRate = Math.random() * 0.3; // Simulate return rate between 0-30%
            const itemCategoryRisk = Math.random() * 0.4; // Simulate category risk between 0-40%
            const daysSincePurchase = Math.floor(Math.random() * 30) + 1; // Random days 1-30
            
            // Prepare return data
            const returnData = {
                userId: userId,
                transactionId: orderId,
                reasonText: reasonText,
                userReturnRate: userReturnRate,
                itemCategoryRisk: itemCategoryRisk,
                daysSincePurchase: daysSincePurchase,
                imageMatchScore: imageMatchScore
            };
            
            // Use the account protection widget if available
            if (this.accountProtectionWidget) {
                this.accountProtectionWidget.analyzeReturnAttempt(returnData);
            }
            
            // Call the return API
            const response = await fetch('/api/return.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(returnData)
            });
            
            if (!response.ok) {
                throw new Error('Return request failed');
            }
            
            const result = await response.json();
            
            // Close the modal
            bootstrap.Modal.getInstance(document.getElementById('returnModal')).hide();
            
            // Show result based on AI decision
            if (result.action === 'approve') {
                this.showNotification('success', 'Return request approved! Please check your email for return instructions.');
            } else if (result.action === 'review') {
                this.showNotification('warning', 'Your return request requires additional review. Our team will contact you shortly.');
            } else {
                this.showNotification('danger', 'Return request denied. Please contact customer support for assistance.');
            }
            
            // In a real app, we would update the order status in the UI
            
        } catch (error) {
            console.error('Error processing return:', error);
            this.showNotification('danger', 'An error occurred while processing your return request.');
        } finally {
            // Reset button state
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    }
    
    static showNotification(type, message) {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3`;
        alertDiv.setAttribute('role', 'alert');
        alertDiv.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        
        document.body.appendChild(alertDiv);
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            alertDiv.classList.remove('show');
            setTimeout(() => alertDiv.remove(), 300);
        }, 5000);
    }
}