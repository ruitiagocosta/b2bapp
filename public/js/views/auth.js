// ========================================
// AUTH VIEW - Login/Logout Functionality
// ========================================

class AuthView {
    constructor(eventBus, authManager, apiClient) {
        this.eventBus = eventBus || window.eventBus;
        this.authManager = authManager;
        this.apiClient = apiClient || window.apiClient;
        this.notificationManager = window.notificationManager;

        // View state
        this.state = {
            loggingIn: false,
            loginAttempts: 0,
            maxLoginAttempts: 3,
            lockoutUntil: null
        };

        // Initialize view if login page is active
        if ($('.login-container').length > 0) {
            this.init();
        }
    }

    /**
     * Initialize login view
     */
    init() {
        console.log('AuthView initialized');

        // Setup form handlers
        this.setupLoginForm();

        // Setup password toggle
        this.setupPasswordToggle();

        // Check for existing session
        this.checkExistingSession();

        // Listen for auth events
        this.setupEventListeners();
    }

    /**
     * Setup login form handlers
     */
    setupLoginForm() {
        const $form = $('#login-form');
        const $email = $('#login-email');
        const $password = $('#login-password');

        // Form submission
        $form.on('submit', async (e) => {
            e.preventDefault();

            // Check for lockout
            if (this.isLockedOut()) {
                this.showLockoutMessage();
                return;
            }

            const email = $email.val().trim();
            const password = $password.val();
            const remember = $('#remember-me').is(':checked');

            // Validate input
            if (!this.validateInput(email, password)) {
                return;
            }

            // Attempt login
            await this.login(email, password, remember);
        });

        // Input validation
        $email.on('input', () => {
            this.clearError();
            this.validateEmail($email.val());
        });

        $password.on('input', () => {
            this.clearError();
        });

        // Enter key handling
        $password.on('keypress', (e) => {
            if (e.which === 13) {
                $form.trigger('submit');
            }
        });
    }

    /**
     * Setup password toggle functionality
     */
    setupPasswordToggle() {
        $('#toggle-password').on('click', function() {
            const $password = $('#login-password');
            const $toggle = $(this);

            if ($password.attr('type') === 'password') {
                $password.attr('type', 'text');
                $toggle.text('🙈');
            } else {
                $password.attr('type', 'password');
                $toggle.text('👁️');
            }
        });
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Listen for successful login
        this.eventBus.on('auth:login', (userData) => {
            this.onLoginSuccess(userData);
        });

        // Listen for login errors
        this.eventBus.on('auth:login_error', (error) => {
            this.onLoginError(error);
        });

        // Listen for logout
        this.eventBus.on('auth:logout', () => {
            this.onLogout();
        });
    }

    /**
     * Check for existing session
     */
    checkExistingSession() {
        if (this.authManager && this.authManager.isAuthenticated()) {
            // User is already logged in, redirect to dashboard
            this.notificationManager?.info('You are already logged in');
            setTimeout(() => {
                window.location.hash = '#dashboard';
            }, 1000);
        }
    }

    /**
     * Validate input fields
     * @param {string} email - Email address
     * @param {string} password - Password
     * @returns {boolean} Is valid
     */
    validateInput(email, password) {
        let isValid = true;

        // Validate email
        if (!email || !isValidEmail(email)) {
            this.showError('Please enter a valid email address');
            $('#login-email').addClass('invalid');
            isValid = false;
        }

        // Validate password
        if (!password) {
            this.showError('Please enter your password');
            $('#login-password').addClass('invalid');
            isValid = false;
        } else if (password.length < 6) {
            this.showError('Password must be at least 6 characters');
            $('#login-password').addClass('invalid');
            isValid = false;
        }

        return isValid;
    }

    /**
     * Validate email format
     * @param {string} email - Email address
     * @returns {boolean} Is valid
     */
    validateEmail(email) {
        if (!email) return false;

        const $emailField = $('#login-email');
        const isValid = isValidEmail(email);

        if (!isValid && email.length > 0) {
            $emailField.addClass('invalid');
        } else {
            $emailField.removeClass('invalid');
        }

        return isValid;
    }

    /**
     * Attempt login
     * @param {string} email - User email
     * @param {string} password - User password
     * @param {boolean} remember - Remember me option
     */
    async login(email, password, remember = false) {
        if (this.state.loggingIn) {
            return;
        }

        try {
            this.state.loggingIn = true;
            this.setLoadingState(true);

            // Clear any previous errors
            this.clearError();

            // Attempt login via auth manager
            const userData = await this.authManager.login(email, password);

            // Login successful
            this.state.loginAttempts = 0;
            this.state.loggingIn = false;

            // Show success message
            this.notificationManager?.success(`Welcome back, ${userData.name || userData.email}!`);

            // Redirect to dashboard
            setTimeout(() => {
                window.location.hash = '#dashboard';
            }, 500);

        } catch (error) {
            console.error('Login error:', error);

            this.state.loggingIn = false;
            this.state.loginAttempts++;

            // Handle login error
            this.handleLoginError(error);

        } finally {
            this.setLoadingState(false);
        }
    }

    /**
     * Handle login error
     * @param {Error} error - Login error
     */
    handleLoginError(error) {
        const errorMessage = error.message || 'Login failed. Please try again.';

        // Show error message
        this.showError(errorMessage);

        // Check for lockout
        if (this.state.loginAttempts >= this.state.maxLoginAttempts) {
            this.state.lockoutUntil = Date.now() + (15 * 60 * 1000); // 15 minutes
            this.showLockoutMessage();
        } else if (this.state.loginAttempts >= this.state.maxLoginAttempts - 1) {
            this.notificationManager?.warning(
                `Last login attempt. Account will be locked after ${this.state.maxLoginAttempts} failed attempts.`
            );
        }
    }

    /**
     * Check if account is locked out
     * @returns {boolean} Is locked out
     */
    isLockedOut() {
        if (!this.state.lockoutUntil) {
            return false;
        }

        return Date.now() < this.state.lockoutUntil;
    }

    /**
     * Show lockout message
     */
    showLockoutMessage() {
        const remainingTime = Math.ceil((this.state.lockoutUntil - Date.now()) / 60000);
        this.showError(
            `Account locked due to multiple failed login attempts. Please try again in ${remainingTime} minutes.`
        );

        // Disable form
        $('#login-email').prop('disabled', true);
        $('#login-password').prop('disabled', true);
        $('.btn-login').prop('disabled', true);
    }

    /**
     * Show error message
     * @param {string} message - Error message
     */
    showError(message) {
        const $errors = $('#login-errors');
        const $message = $('#login-error-message');

        $message.text(message);
        $errors.fadeIn();

        // Shake animation for visual feedback
        $('.login-box').addClass('shake');
        setTimeout(() => {
            $('.login-box').removeClass('shake');
        }, 500);
    }

    /**
     * Clear error message
     */
    clearError() {
        const $errors = $('#login-errors');
        $errors.fadeOut();

        // Clear field errors
        $('#login-email').removeClass('invalid');
        $('#login-password').removeClass('invalid');
        $('.field-error').hide();
    }

    /**
     * Set loading state
     * @param {boolean} loading - Loading state
     */
    setLoadingState(loading) {
        const $btn = $('.btn-login');
        const $email = $('#login-email');
        const $password = $('#login-password');

        if (loading) {
            $btn.addClass('loading').prop('disabled', true);
            $email.prop('readonly', true);
            $password.prop('readonly', true);
        } else {
            $btn.removeClass('loading').prop('disabled', false);
            $email.prop('readonly', false);
            $password.prop('readonly', false);
            $password.focus();
        }
    }

    /**
     * Login success handler
     * @param {object} userData - User data
     */
    onLoginSuccess(userData) {
        console.log('Login successful:', userData);

        // Update UI based on role
        if (userData.role === USER_ROLES.ADMIN) {
            $('.admin-only').show();
        }

        // Emit user logged in event
        this.eventBus.emit('user:logged_in', userData);
    }

    /**
     * Login error handler
     * @param {Error} error - Login error
     */
    onLoginError(error) {
        console.error('Login error handler:', error);
        // Error already handled in login method
    }

    /**
     * Logout handler
     */
    onLogout() {
        console.log('User logged out');

        // Reset login form
        this.resetLoginForm();

        // Redirect to login page
        if (window.location.hash !== '#login') {
            window.location.hash = '#login';
        }
    }

    /**
     * Reset login form
     */
    resetLoginForm() {
        const $form = $('#login-form');
        $form[0].reset();

        // Clear errors
        this.clearError();

        // Reset state
        this.state.loginAttempts = 0;
        this.state.lockoutUntil = null;
        this.state.loggingIn = false;

        // Re-enable fields if they were disabled
        $('#login-email').prop('disabled', false);
        $('#login-password').prop('disabled', false);
        $('.btn-login').prop('disabled', false);
    }

    /**
     * Handle forgot password
     */
    handleForgotPassword() {
        this.notificationManager?.info('Password reset functionality will be implemented soon.');
    }

    /**
     * Get login status
     * @returns {object} Login status
     */
    getStatus() {
        return {
            isLoggedIn: this.authManager ? this.authManager.isAuthenticated() : false,
            loginAttempts: this.state.loginAttempts,
            isLockedOut: this.isLockedOut(),
            lockoutRemaining: this.state.lockoutUntil ?
                Math.max(0, Math.ceil((this.state.lockoutUntil - Date.now()) / 60000)) : 0
        };
    }

    /**
     * Cleanup
     */
    destroy() {
        // Remove event listeners
        $('#login-form').off();
        $('#toggle-password').off();

        // Clear state
        this.state = {
            loggingIn: false,
            loginAttempts: 0,
            maxLoginAttempts: 3,
            lockoutUntil: null
        };

        console.log('AuthView destroyed');
    }
}

// Create global auth view instance and register initializer
if (typeof window !== 'undefined') {
    // Store instance for global access
    window.authView = null;

    // Register view initializer
    if (!window.viewInitializers) {
        window.viewInitializers = {};
    }

    window.viewInitializers.auth = function(viewId) {
        window.authView = new AuthView(
            window.eventBus,
            window.app?.authManager,
            window.app?.apiClient
        );

        // Return instance for cleanup
        return window.authView;
    };
}