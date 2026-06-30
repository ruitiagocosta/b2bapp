// ========================================
// B2B APPLICATION - Main Application Orchestrator
// ========================================

class B2BApplication {
    constructor() {
        // Initialize core services
        this.eventBus = window.eventBus || new EventBus();
        this.stateManager = new StateManager();
        this.authManager = new AuthManager(this.eventBus);
        this.apiClient = new ApiClient(this.eventBus, this.authManager);
        this.socketClient = new SocketClient(this.eventBus, this.authManager);
        this.router = new Router(this.eventBus, this.authManager);

        // Notification manager (will be implemented in components)
        this.notification = null;

        // Application state
        this.initialized = false;
        this.destroying = false;
    }

    /**
     * Initialize application
     */
    async init() {
        try {
            console.log('Initializing B2B Application...');

            // Check authentication status
            if (!this.authManager.isAuthenticated()) {
                console.log('User not authenticated - redirecting to login');
                this.router.init();
                this.router.navigate('login');
                this.setupEventListeners();
                this.showApplication();
                this.initialized = true;
                return;
            }

            console.log('User authenticated - initializing services');

            // Setup global error handling first
            this.setupGlobalErrorHandling();

            // Initialize router (this sets up hashchange listener)
            this.router.init();

            // Initialize API client
            this.apiClient.init();

            // Connect to Socket.io server
            const token = this.authManager.getToken();
            if (token) {
                this.socketClient.connect(token);
            }

            // Setup global event listeners (after router to avoid conflicts)
            this.setupEventListeners();

            // Navigate to dashboard (loading will be hidden when route loads)
            this.router.navigate('dashboard');

            // Show main application container
            this.showApplication();

            this.initialized = true;
            console.log('B2B Application initialized successfully');

        } catch (error) {
            console.error('Application initialization failed:', error);
            this.showInitError(error);
        }
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Socket connection events
        this.eventBus.on('socket:connected', () => {
            this.onSocketConnected();
        });

        this.eventBus.on('socket:disconnected', () => {
            this.onSocketDisconnected();
        });

        // Authentication events
        this.eventBus.on('auth:login', (userData) => {
            this.onLogin(userData);
        });

        this.eventBus.on('auth:logout', () => {
            this.onLogout();
        });

        this.eventBus.on('auth:session_expired', () => {
            this.onSessionExpired();
        });

        // Router events
        this.eventBus.on('router:loaded', (routeInfo) => {
            this.onRouteLoaded(routeInfo);
        });

        // API error events
        this.eventBus.on('api:error', (error) => {
            this.handleApiError(error);
        });

        // Network connectivity events
        window.addEventListener('online', () => {
            this.onOnline();
        });

        window.addEventListener('offline', () => {
            this.onOffline();
        });
    }

    /**
     * Setup global error handling
     */
    setupGlobalErrorHandling() {
        // Global error handler
        window.onerror = (message, source, lineno, colno, error) => {
            console.error('Global Error:', { message, source, lineno, colno, error });
            this.handleGlobalError(error || message);
        };

        // Unhandled promise rejection
        window.onunhandledrejection = (event) => {
            console.error('Unhandled Promise Rejection:', event.reason);
            event.preventDefault();
        };

        // Uncaught error in event handlers
        this.eventBus.onAny = (eventName, ...args) => {
            // Log all events for debugging
            if (isDevelopment()) {
                console.log('Event:', eventName, args);
            }
        };
    }

    /**
     * Handle global errors
     * @param {Error} error - Error object
     */
    handleGlobalError(error) {
        this.eventBus.emit('notification:show', {
            type: 'error',
            message: 'An unexpected error occurred. Please refresh the page.',
            actions: [
                { text: 'Refresh', action: () => location.reload() }
            ]
        });
    }

    /**
     * Handle API errors
     * @param {object} error - Error object
     */
    handleApiError(error) {
        switch (error.type) {
            case ERROR_TYPES.NETWORK:
                this.handleNetworkError(error);
                break;
            case ERROR_TYPES.AUTH:
                this.handleAuthError(error);
                break;
            case ERROR_TYPES.VALIDATION:
                this.handleValidationError(error);
                break;
            case ERROR_TYPES.PERMISSION:
                this.handlePermissionError(error);
                break;
            default:
                this.handleGenericError(error);
        }
    }

    /**
     * Handle network errors
     * @param {object} error - Error object
     */
    handleNetworkError(error) {
        this.eventBus.emit('notification:show', {
            type: 'warning',
            message: error.message || 'Network connection lost',
            persistent: true,
            actions: [
                { text: 'Retry', action: () => location.reload() }
            ]
        });
    }

    /**
     * Handle authentication errors
     * @param {object} error - Error object
     */
    handleAuthError(error) {
        // Session expired - logout and redirect to login
        this.authManager.logout();
    }

    /**
     * Handle validation errors
     * @param {object} error - Error object
     */
    handleValidationError(error) {
        this.eventBus.emit('notification:show', {
            type: 'error',
            message: error.message || 'Validation failed',
            duration: 5000
        });
    }

    /**
     * Handle permission errors
     * @param {object} error - Error object
     */
    handlePermissionError(error) {
        this.eventBus.emit('notification:show', {
            type: 'error',
            message: error.message || 'You do not have permission to perform this action',
            actions: [
                { text: 'Go Back', action: () => this.router.goBack() }
            ]
        });
    }

    /**
     * Handle generic errors
     * @param {object} error - Error object
     */
    handleGenericError(error) {
        this.eventBus.emit('notification:show', {
            type: 'error',
            message: error.message || 'An error occurred',
            duration: 5000
        });
    }

    /**
     * Socket connected handler
     */
    onSocketConnected() {
        console.log('Socket connected');
        $('body').removeClass('offline');
        this.eventBus.emit('notification:show', {
            type: 'success',
            message: 'Real-time updates enabled',
            duration: 3000
        });
    }

    /**
     * Socket disconnected handler
     */
    onSocketDisconnected() {
        console.log('Socket disconnected');
    }

    /**
     * User login handler
     * @param {object} userData - User data
     */
    onLogin(userData) {
        console.log('User logged in:', userData);

        // Connect socket with new token
        const token = this.authManager.getToken();
        if (token) {
            this.socketClient.connect(token);
        }

        // Show nav directly — user is authenticated by definition here,
        // so bypass the isAuthenticated() check in showApplication()
        $('#loading-screen').hide();
        $('#app-container').show();
        $('#main-nav').show();
        if (userData && userData.role === USER_ROLES.ADMIN) {
            $('.admin-only').show();
        }

        // Navigate to dashboard
        this.router.navigate('dashboard');
    }

    /**
     * User logout handler
     */
    onLogout() {
        console.log('User logged out');

        // Disconnect socket
        this.socketClient.disconnect();

        // Clear application state
        this.stateManager.reset();

        // Navigate to login
        this.router.navigate('login');
    }

    /**
     * Session expired handler
     */
    onSessionExpired() {
        console.log('Session expired');

        this.eventBus.emit('notification:show', {
            type: 'warning',
            message: 'Your session has expired. Please login again.',
            duration: 5000
        });

        // Logout and redirect to login
        if (this.authManager) {
            this.authManager.logout();
        }
    }

    /**
     * Route loaded handler
     * @param {object} routeInfo - Route information
     */
    onRouteLoaded(routeInfo) {
        console.log('Route loaded:', routeInfo);

        // Router handles its own loading state by rendering template
        // No need to call hideLoading() here

        // Update application state
        this.stateManager.set('currentRoute', routeInfo.route);
    }

    /**
     * Online handler
     */
    onOnline() {
        console.log('Connection restored');

        $('body').removeClass('offline');

        this.eventBus.emit('notification:show', {
            type: 'success',
            message: 'Connection restored',
            duration: 3000
        });

        // Reconnect socket
        if (this.authManager && this.authManager.isAuthenticated()) {
            const token = this.authManager.getToken();
            if (token) {
                this.socketClient.connect(token);
            }
        }
    }

    /**
     * Offline handler
     */
    onOffline() {
        console.log('Connection lost');

        $('body').addClass('offline');

        this.eventBus.emit('notification:show', {
            type: 'warning',
            message: 'You are offline. Some features may be limited.',
            duration: 5000
        });
    }

    /**
     * Show loading screen
     */
    showLoading() {
        $('#loading-screen').show();
        $('#app-container').hide();
    }

    /**
     * Hide loading screen
     */
    hideLoading() {
        $('#loading-screen').hide();
    }

    /**
     * Show main application
     */
    showApplication() {
        const loadingScreen = $('#loading-screen');
        const appContainer = $('#app-container');
        const mainNav = $('#main-nav');

        loadingScreen.hide();
        appContainer.show();

        // Show/hide navigation based on authentication
        if (this.authManager && this.authManager.isAuthenticated()) {
            mainNav.show();
        } else {
            mainNav.hide();
        }

        // Show/hide admin elements based on role
        if (this.authManager && this.authManager.isAdmin()) {
            $('.admin-only').show();
        } else {
            $('.admin-only').hide();
        }
    }

    /**
     * Show initialization error
     * @param {Error} error - Error object
     */
    showInitError(error) {
        this.hideLoading();

        $('#loading-screen').html(`
            <div class="error-state">
                <h2>Initialization Error</h2>
                <p>Failed to initialize the application. Please refresh the page.</p>
                <p class="error-details">${error.message}</p>
                <button onclick="location.reload()">Refresh Page</button>
            </div>
        `);
    }

    /**
     * Get application status
     * @returns {object} Application status
     */
    getStatus() {
        return {
            initialized: this.initialized,
            authenticated: this.authManager?.isAuthenticated() || false,
            socketConnected: this.socketClient?.isConnected() || false,
            currentRoute: this.router?.getCurrentRoute() || null,
            userRole: this.authManager?.getUserRole() || null
        };
    }

    /**
     * Cleanup and destroy application
     */
    destroy() {
        this.destroying = true;

        console.log('Destroying B2B Application...');

        // Destroy core services
        if (this.socketClient) {
            this.socketClient.destroy();
        }

        if (this.authManager) {
            this.authManager.destroy();
        }

        if (this.router) {
            this.router.destroy();
        }

        if (this.stateManager) {
            this.stateManager.clear();
        }

        if (this.eventBus) {
            this.eventBus.clear();
        }

        this.initialized = false;
        console.log('B2B Application destroyed');
    }
}

// Create global application instance
window.B2BApplication = B2BApplication;