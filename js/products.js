class Products {
    static async initialize() {
        this.productsList = document.getElementById('productsList');
        await this.loadProducts();
    }

    static async loadProducts() {
        try {
            this.productsList.classList.add('loading');
            const products = await API.getProducts();
            this.renderProducts(products);
        } catch (error) {
            Toast.error('Failed to load products');
            console.error(error);
        } finally {
            this.productsList.classList.remove('loading');
        }
    }

    static renderProducts(products) {
        this.productsList.innerHTML = products.map(product => `
            <div class="col-md-4 col-sm-6">
                <div class="card product-card">
                    <img src="${product.imageUrl}" class="card-img-top" alt="${product.name}">
                    <div class="card-body">
                        <h5 class="card-title">${product.name}</h5>
                        <p class="card-text">${product.description}</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="h5 mb-0">$${product.price.toFixed(2)}</span>
                            <button class="btn btn-primary add-to-cart" 
                                    data-product-id="${product.id}"
                                    ${product.stockQuantity <= 0 ? 'disabled' : ''}>
                                ${product.stockQuantity <= 0 ? 'Out of Stock' : 'Add to Cart'}
                            </button>
                        </div>
                        <small class="text-muted">${product.stockQuantity} in stock</small>
                    </div>
                </div>
            </div>
        `).join('');

        this.setupAddToCartButtons();
    }

    static setupAddToCartButtons() {
        const buttons = this.productsList.querySelectorAll('.add-to-cart');
        buttons.forEach(button => {
            button.addEventListener('click', async (e) => {
                e.preventDefault();
                if (!Auth.requireAuth()) return;

                const productId = button.dataset.productId;
                try {
                    button.disabled = true;
                    await API.addToCart(Auth.currentUser.id, productId, 1);
                    Toast.success('Product added to cart');
                    await Cart.updateCartCount();
                } catch (error) {
                    Toast.error('Failed to add product to cart');
                    console.error(error);
                } finally {
                    button.disabled = false;
                }
            });
        });
    }

    static async searchProducts(query) {
        try {
            this.productsList.classList.add('loading');
            const products = await API.getProducts(null, 10, 0, query);
            this.renderProducts(products);
        } catch (error) {
            Toast.error('Failed to search products');
            console.error(error);
        } finally {
            this.productsList.classList.remove('loading');
        }
    }

    static async filterByCategory(categoryId) {
        try {
            this.productsList.classList.add('loading');
            const products = await API.getProducts(categoryId);
            this.renderProducts(products);
        } catch (error) {
            Toast.error('Failed to filter products');
            console.error(error);
        } finally {
            this.productsList.classList.remove('loading');
        }
    }
}