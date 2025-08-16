// Admin Login JavaScript
class AdminLogin {
    constructor() {
        this.init();
    }

    init() {
        this.bindEvents();
        this.setupFormValidation();
        this.checkRememberedUser();
    }

    bindEvents() {
        const form = document.getElementById('adminLoginForm');
        const togglePassword = document.getElementById('togglePassword');

        form.addEventListener('submit', (e) => this.handleLogin(e));
        togglePassword.addEventListener('click', () => this.togglePasswordVisibility());
    }

    setupFormValidation() {
        const forms = document.querySelectorAll('.needs-validation');
        
        Array.from(forms).forEach(form => {
            form.addEventListener('submit', event => {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }

    togglePasswordVisibility() {
        const passwordInput = document.getElementById('password');
        const icon = document.querySelector('#togglePassword i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    async handleLogin(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const loginData = {
            username: formData.get('username'),
            password: formData.get('password'),
            rememberMe: document.getElementById('rememberMe').checked
        };

        this.showLoading(true);
        this.hideAlert();

        try {
            const response = await fetch('api/admin-login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(loginData)
            });

            const result = await response.json();

            if (result.success) {
                this.handleLoginSuccess(result, loginData);
            } else {
                this.showAlert(result.message || 'Login gagal. Silakan coba lagi.');
            }
        } catch (error) {
            console.error('Login error:', error);
            this.showAlert('Terjadi kesalahan. Silakan coba lagi.');
        } finally {
            this.showLoading(false);
        }
    }

    handleLoginSuccess(result, loginData) {
        // Store session token
        sessionStorage.setItem('adminToken', result.token);
        
        // Handle remember me
        if (loginData.rememberMe) {
            localStorage.setItem('rememberedUsername', loginData.username);
        } else {
            localStorage.removeItem('rememberedUsername');
        }

        // Redirect to admin dashboard
        window.location.href = 'admin-dashboard.html';
    }

    checkRememberedUser() {
        const rememberedUsername = localStorage.getItem('rememberedUsername');
        if (rememberedUsername) {
            document.getElementById('username').value = rememberedUsername;
            document.getElementById('rememberMe').checked = true;
            document.getElementById('password').focus();
        } else {
            document.getElementById('username').focus();
        }
    }

    showLoading(show) {
        const button = document.querySelector('button[type="submit"]');
        const originalText = button.innerHTML;
        
        if (show) {
            button.innerHTML = '<span class="loading"></span> Loading...';
            button.disabled = true;
        } else {
            button.innerHTML = originalText;
            button.disabled = false;
        }
    }

    showAlert(message) {
        const alert = document.getElementById('loginAlert');
        const alertMessage = document.getElementById('alertMessage');
        
        alertMessage.textContent = message;
        alert.style.display = 'block';
        alert.classList.add('fade-in');
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            this.hideAlert();
        }, 5000);
    }

    hideAlert() {
        const alert = document.getElementById('loginAlert');
        alert.style.display = 'none';
        alert.classList.remove('fade-in');
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new AdminLogin();
});

// Utility functions for admin authentication
class AuthGuard {
    static checkAuth() {
        const token = sessionStorage.getItem('adminToken');
        if (!token) {
            window.location.href = 'admin-login.html';
            return false;
        }
        return true;
    }

    static logout() {
        sessionStorage.removeItem('adminToken');
        localStorage.removeItem('rememberedUsername');
        window.location.href = 'admin-login.html';
    }

    static async validateToken() {
        try {
            const response = await fetch('api/validate-token.php', {
                headers: {
                    'Authorization': `Bearer ${sessionStorage.getItem('adminToken')}`
                }
            });
            
            const result = await response.json();
            return result.valid;
        } catch (error) {
            console.error('Token validation error:', error);
            return false;
        }
    }
}

// Export for use in other files
window.AuthGuard = AuthGuard;
