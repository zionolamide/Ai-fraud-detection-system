class Cart {
    static async initialize() {
        this.cartItems = document.getElementById('cartItems');
        this.cartTotal = document.getElementById('cartTotal');
        this.checkoutBtn = document.getElementById('checkoutBtn');

        if (Auth.isAuthenticated()) {
            await this.loadCart();
        }

        this.setupCheckoutButton();
    }

    static async loadCart() {
        try {
            this.cartItems.classList.add('loading');
            const cart = await API.getCart(Auth.currentUser.id);
            this.renderCart(cart);
            await this.updateCartCount();
        } catch (error) {
            Toast.error('Failed to load cart');
            console.error(error);
        } finally {
            this.cartItems.classList.remove('loading');
        }
    }

    static renderCart(cart) {
        if (!cart.items || cart.items.length === 0) {
            this.cartItems.innerHTML = '<p class="text-center">Your cart is empty</p>';
            this.cartTotal.textContent = '0.00';
            this.checkoutBtn.disabled = true;
            return;
        }

        this.cartItems.innerHTML = cart.items.map(item => `
            <div class="cart-item d-flex align-items-center">
                <img src="${item.product.imageUrl}" alt="${item.product.name}" class="me-3">
                <div class="flex-grow-1">
                    <h5>${item.product.name}</h5>
                    <p class="mb-1">$${item.product.price.toFixed(2)}</p>
                    <div class="quantity-controls">
                        <button class="btn btn-sm btn-outline-secondary update-quantity" 
                                data-product-id="${item.product.id}" 
                                data-action="decrease">-</button>
                        <span class="mx-2">${item.quantity}</span>
                        <button class="btn btn-sm btn-outline-secondary update-quantity" 
                                data-product-id="${item.product.id}" 
                                data-action="increase"
                                ${item.quantity >= item.product.stockQuantity ? 'disabled' : ''}>+</button>
                    </div>
                </div>
                <button class="btn btn-danger ms-3 remove-item" 
                        data-product-id="${item.product.id}">Remove</button>
            </div>
        `).join('');

        this.cartTotal.textContent = cart.total.toFixed(2);
        this.checkoutBtn.disabled = false;

        this.setupCartControls();
    }

    static setupCartControls() {
        // Setup quantity update buttons
        const quantityButtons = this.cartItems.querySelectorAll('.update-quantity');
        quantityButtons.forEach(button => {
            button.addEventListener('click', async () => {
                const productId = button.dataset.productId;
                const action = button.dataset.action;
                const currentQuantity = parseInt(button.parentElement.querySelector('span').textContent);
                
                let newQuantity = action === 'increase' ? currentQuantity + 1 : currentQuantity - 1;
                if (newQuantity < 1) newQuantity = 1;

                try {
                    await API.addToCart(Auth.currentUser.id, productId, newQuantity);
                    await this.loadCart();
                } catch (error) {
                    Toast.error('Failed to update quantity');
                    console.error(error);
                }
            });
        });

        // Setup remove buttons
        const removeButtons = this.cartItems.querySelectorAll('.remove-item');
        removeButtons.forEach(button => {
            button.addEventListener('click', async () => {
                const productId = button.dataset.productId;
                try {
                    await API.addToCart(Auth.currentUser.id, productId, 0);
                    await this.loadCart();
                    Toast.success('Item removed from cart');
                } catch (error) {
                    Toast.error('Failed to remove item');
                    console.error(error);
                }
            });
        });
    }

    static setupCheckoutButton() {
        this.checkoutBtn.addEventListener('click', async () => {
            if (!Auth.requireAuth()) return;

            try {
                const cart = await API.getCart(Auth.currentUser.id);
                if (!cart.items || cart.items.length === 0) {
                    Toast.error('Your cart is empty');
                    return;
                }

                // Check if user has sufficient balance
                const accountBalance = await API.getAccountBalance(Auth.currentUser.id);
                if (accountBalance < cart.total) {
                    Toast.error('Insufficient balance');
                    return;
                }

                const orderData = {
                    userId: Auth.currentUser.id,
                    cartItems: cart.items,
                    total: cart.total
                };

                await API.createOrder(orderData);
                Toast.success('Order placed successfully!');
                await this.loadCart(); // Refresh cart after order
                Router.navigate('orders');
            } catch (error) {
                Toast.error('Failed to place order');
                console.error(error);
            }
        });
    }

    static async updateCartCount() {
        if (!Auth.isAuthenticated()) return;

        try {
            const cart = await API.getCart(Auth.currentUser.id);
            const count = cart.items ? cart.items.length : 0;
            const cartLink = document.querySelector('a[data-page="cart"]');
            cartLink.innerHTML = `Cart ${count > 0 ? `<span class="badge bg-danger">${count}</span>` : ''}`;
        } catch (error) {
            console.error('Failed to update cart count:', error);
        }
    }
}