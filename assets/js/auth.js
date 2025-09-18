class Auth {
    static currentUser = null;

    static async initialize() {
        const storedUser = localStorage.getItem('user');
        if (storedUser) {
            this.currentUser = JSON.parse(storedUser);
            this.updateUI();
        }

        // Set up form listeners
        this.setupLoginForm();
        this.setupRegisterForm();
    }

    static setupLoginForm() {
        const form = document.getElementById('loginForm');
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!form.checkValidity()) {
                e.stopPropagation();
                form.classList.add('was-validated');
                return;
            }

            try {
                const email = document.getElementById('loginEmail').value;
                const password = document.getElementById('loginPassword').value;

                const user = await API.login({ email, password });
                this.setCurrentUser(user);
                Toast.success('Login successful!');
                Router.navigate('products');
            } catch (error) {
                Toast.error(error.message);
            }
        });
    }

    static setupRegisterForm() {
        const form = document.getElementById('registerForm');
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!form.checkValidity()) {
                e.stopPropagation();
                form.classList.add('was-validated');
                return;
            }

            try {
                const userData = {
                    email: document.getElementById('registerEmail').value,
                    password: document.getElementById('registerPassword').value,
                    firstName: document.getElementById('registerFirstName').value,
                    lastName: document.getElementById('registerLastName').value,
                    phone: document.getElementById('registerPhone').value
                };

                const user = await API.register(userData);
                this.setCurrentUser(user);
                Toast.success('Registration successful!');
                Router.navigate('products');
            } catch (error) {
                Toast.error(error.message);
            }
        });
    }

    static setCurrentUser(user) {
        this.currentUser = user;
        localStorage.setItem('user', JSON.stringify(user));
        this.updateUI();
    }

    static logout() {
        this.currentUser = null;
        localStorage.removeItem('user');
        this.updateUI();
        Router.navigate('login');
        Toast.success('Logged out successfully!');
    }

    static updateUI() {
        const authNav = document.getElementById('authNav');
        if (this.currentUser) {
            authNav.innerHTML = `
                <span class="nav-link text-light">${this.currentUser.firstName} ${this.currentUser.lastName}</span>
                <a class="nav-link" href="#" id="logoutBtn">Logout</a>
            `;
            document.getElementById('logoutBtn').addEventListener('click', (e) => {
                e.preventDefault();
                this.logout();
            });
        } else {
            authNav.innerHTML = `
                <a class="nav-link" href="#" data-page="login">Login</a>
                <a class="nav-link" href="#" data-page="register">Register</a>
            `;
        }
    }

    static isAuthenticated() {
        return !!this.currentUser;
    }

    static requireAuth() {
        if (!this.isAuthenticated()) {
            Router.navigate('login');
            Toast.error('Please login to continue.');
            return false;
        }
        return true;
    }
}