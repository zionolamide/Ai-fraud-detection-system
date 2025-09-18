// Router class to handle page navigation
class Router {
    static currentPage = null;

    static initialize() {
        // Set up navigation links
        document.querySelectorAll('a[data-page]').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const page = link.dataset.page;
                this.navigate(page);
            });
        });

        // Handle initial page based on URL hash or default to products
        const initialPage = window.location.hash.substring(1) || 'products';
        this.navigate(initialPage);

        // Listen for hash changes
        window.addEventListener('hashchange', () => {
            const page = window.location.hash.substring(1) || 'products';
            this.navigate(page);
        });
    }

    static navigate(page) {
        // Check authentication for protected pages
        const protectedPages = ['cart', 'orders', 'banking'];
        if (protectedPages.includes(page) && !Auth.isAuthenticated()) {
            page = 'login';
            Toast.error('Please login to access this page');
        }

        // Hide all pages
        document.querySelectorAll('.page').forEach(p => {
            p.classList.remove('active');
        });

        // Show selected page
        const pageElement = document.getElementById(`${page}Page`);
        if (pageElement) {
            pageElement.classList.add('active');
            this.currentPage = page;
            window.location.hash = page;

            // Update active nav link
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            const activeLink = document.querySelector(`.nav-link[data-page="${page}"]`);
            if (activeLink) activeLink.classList.add('active');

            // Initialize page-specific content
            this.initializePage(page);
        } else {
            console.error(`Page ${page} not found`);
            this.navigate('products'); // Fallback to products page
        }
    }

    static initializePage(page) {
        switch (page) {
            case 'products':
                Products.initialize();
                break;
            case 'cart':
                Cart.initialize();
                break;
            case 'orders':
                Orders.initialize();
                break;
            case 'banking':
                Banking.initialize();
                break;
        }
    }
}

// Initialize the application when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    // Initialize authentication
    Auth.initialize();
    
    // Initialize router
    Router.initialize();
    
    // Update cart count if user is authenticated
    if (Auth.isAuthenticated()) {
        Cart.updateCartCount();
    }
});