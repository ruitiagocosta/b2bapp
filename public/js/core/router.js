// ========================================
// ROUTER - Hash-based Routing & View Management
// ========================================

class Router {
    constructor(eventBus, authManager) {
        this.eventBus = eventBus || window.eventBus;
        this.authManager = authManager;
        this.routes = {};
        this.protectedRoutes = {};
        this.currentRoute = null;
        this.currentRouteId = null;
        this.currentRouteAction = null;
        this.previousRoute = null;
        this.defaultRoute = 'dashboard';
    }

    /**
     * Initialize router
     */
    init() {
        this.setupRoutes();
        this.setupEventListeners();
        console.log('Router initialized');
    }

    /**
     * Setup routes configuration
     */
    setupRoutes() {
        // Public routes
        this.routes.login = {
            path: 'login',
            view: 'auth',
            title: 'Login',
            public: true
        };

        this.routes.dashboard = {
            path: 'dashboard',
            view: 'dashboard',
            title: 'Dashboard',
            roles: [USER_ROLES.ADMIN, USER_ROLES.CUSTOMER]
        };

        this.routes.orders = {
            path: 'orders',
            view: 'orders',
            title: 'Orders',
            roles: [USER_ROLES.ADMIN, USER_ROLES.CUSTOMER]
        };

        this.routes.products = {
            path: 'products',
            view: 'products',
            title: 'Products',
            roles: [USER_ROLES.ADMIN, USER_ROLES.CUSTOMER]
        };

        this.routes.customers = {
            path: 'customers',
            view: 'customers',
            title: 'Customers',
            roles: [USER_ROLES.ADMIN] // Admin only
        };

        // Define protected routes
        this.protectedRoutes = {
            'dashboard': [USER_ROLES.ADMIN, USER_ROLES.CUSTOMER],
            'orders': [USER_ROLES.ADMIN, USER_ROLES.CUSTOMER],
            'products': [USER_ROLES.ADMIN, USER_ROLES.CUSTOMER],
            'customers': [USER_ROLES.ADMIN],
            'stock': [USER_ROLES.ADMIN],
            'reports': [USER_ROLES.ADMIN]
        };
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Listen for hash changes
        window.addEventListener('hashchange', () => {
            this.handleHashChange();
        });

        // Listen for route changes from other components
        this.eventBus.on('router:navigate', (route) => {
            this.navigate(route);
        });

        // Listen for authentication changes
        this.eventBus.on('auth:login', () => {
            this.handleAuthChange();
        });

        this.eventBus.on('auth:logout', () => {
            this.handleAuthChange();
        });

        this.eventBus.on('auth:session_expired', () => {
            this.navigate('login');
        });
    }

    /**
     * Handle hash change
     */
    handleHashChange() {
        console.log('Router.handleHashChange called');
        const hash = window.location.hash.slice(1); // Remove #
        const parts = (hash || this.defaultRoute).split('/');
        const routeName = parts[0];
        const routeId = parts[1] || null;
        const routeAction = parts[2] || null;

        console.log('Route:', routeName, 'ID:', routeId, 'Action:', routeAction);

        if (routeName !== this.currentRoute || routeId !== this.currentRouteId || routeAction !== this.currentRouteAction) {
            this.loadRoute(routeName, routeId, routeAction);
        } else {
            console.log('Route already loaded, skipping');
        }
    }

    /**
     * Navigate to route
     * @param {string} route - Route name
     * @param {object} params - Route parameters
     */
    navigate(route, params = {}) {
        if (!route) {
            route = this.defaultRoute;
        }

        // Check if route exists
        if (!this.routes[route]) {
            console.error('Route not found:', route);
            this.navigate('dashboard');
            return;
        }

        // Check if route is protected
        if (this.isProtectedRoute(route)) {
            // Check authentication
            if (!this.authManager || !this.authManager.isAuthenticated()) {
                this.navigate('login');
                return;
            }

            // Check authorization
            if (!this.isAuthorized(route)) {
                this.showAccessDenied();
                return;
            }
        }

        // Store the target route
        let targetHash = `#${route}`;
        if (params.id) targetHash += `/${params.id}`;
        if (params.action) targetHash += `/${params.action}`;
        const currentHash = window.location.hash;

        // Update hash
        window.location.hash = targetHash;

        // If hash didn't change (already at target), manually load the route
        if (currentHash === targetHash) {
            this.loadRoute(route, params.id || null, params.action || null);
        }
    }

    /**
     * Load route
     * @param {string} routeName - Route name
     * @param {string} routeId - Route ID (optional)
     */
    async loadRoute(routeName, routeId = null, routeAction = null) {
        const route = this.routes[routeName];
        if (!route) {
            console.error('Route not found:', routeName);
            return;
        }

        // Store previous route
        this.previousRoute = this.currentRoute;
        this.currentRoute = routeName;
        this.currentRouteId = routeId;
        this.currentRouteAction = routeAction;

        // Update document title
        document.title = `${route.title} - B2B Portal`;

        // Show loading state
        this.showLoading();

        // Update active navigation
        this.updateNavigation(routeName);

        try {
            // Load HTML template
            const template = await this.loadTemplate(route.view);

            // Render template
            this.renderTemplate(template);

            // Initialize view
            this.initializeView(route.view, routeId, routeAction);

            // Emit route loaded event
            this.eventBus.emit('router:loaded', {
                route: routeName,
                view: route.view,
                id: routeId
            });

            console.log('Route loaded:', routeName);

        } catch (error) {
            console.error('Error loading route:', error);
            this.showError('Failed to load page. Please try again.');
        }
    }

    /**
     * Load HTML template
     * @param {string} viewName - View name
     * @returns {Promise<string>} Template HTML
     */
    async loadTemplate(viewName) {
        try {
            const response = await fetch(`/pages/${viewName}.html`);
            if (!response.ok) {
                throw new Error(`Template not found: ${viewName}`);
            }
            return response.text();
        } catch (error) {
            console.error('Error loading template:', error);
            // Return default template if not found
            return this.getDefaultTemplate(viewName);
        }
    }

    /**
     * Get default template
     * @param {string} viewName - View name
     * @returns {string} Default HTML template
     */
    getDefaultTemplate(viewName) {
        return `
            <div class="view-container view-${viewName}">
                <div class="view-header">
                    <h1>${viewName.charAt(0).toUpperCase() + viewName.slice(1)}</h1>
                </div>
                <div class="view-content">
                    <div class="empty-state">
                        <div class="empty-state-icon">📄</div>
                        <div class="empty-state-title">Page Under Construction</div>
                        <div class="empty-state-message">The ${viewName} page is being built.</div>
                    </div>
                </div>
            </div>
        `;
    }

    /**
     * Render template
     * @param {string} template - Template HTML
     */
    renderTemplate(template) {
        const mainContent = document.getElementById('main-content');
        if (mainContent) {
            mainContent.innerHTML = template;
        }
    }

    /**
     * Initialize view
     * @param {string} viewName - View name
     * @param {string} viewId - View ID (optional)
     */
    initializeView(viewName, viewId, viewAction = null) {
        // Check if view initializer exists
        const viewInit = window.viewInitializers?.[viewName];
        if (viewInit && typeof viewInit === 'function') {
            try {
                viewInit(viewId, viewAction);
            } catch (error) {
                console.error('Error initializing view:', error);
            }
        }
    }

    /**
     * Check if route is protected
     * @param {string} route - Route name
     * @returns {boolean} Is protected
     */
    isProtectedRoute(route) {
        return this.protectedRoutes.hasOwnProperty(route);
    }

    /**
     * Check if user is authorized for route
     * @param {string} route - Route name
     * @returns {boolean} Is authorized
     */
    isAuthorized(route) {
        if (!this.authManager) {
            return false;
        }

        const allowedRoles = this.protectedRoutes[route];
        if (!allowedRoles) {
            return true;
        }

        const userRole = this.authManager.getUserRole();
        return allowedRoles.includes(userRole);
    }

    /**
     * Show access denied message
     */
    showAccessDenied() {
        this.eventBus.emit('notification:show', {
            type: 'error',
            message: 'You do not have permission to access this page',
            duration: 5000
        });

        // Redirect to dashboard
        this.navigate('dashboard');
    }

    /**
     * Show loading state
     */
    showLoading() {
        const mainContent = document.getElementById('main-content');
        if (mainContent) {
            mainContent.innerHTML = `
                <div class="loading-container">
                    <div class="loading-spinner"></div>
                    <p>Loading...</p>
                </div>
            `;
        }
    }

    /**
     * Show error state
     * @param {string} message - Error message
     */
    showError(message) {
        const mainContent = document.getElementById('main-content');
        if (mainContent) {
            mainContent.innerHTML = `
                <div class="error-state">
                    <h2>Error</h2>
                    <p>${message}</p>
                    <button onclick="location.reload()">Refresh Page</button>
                </div>
            `;
        }
    }

    /**
     * Update navigation active state
     * @param {string} routeName - Current route name
     */
    updateNavigation(routeName) {
        // Remove active class from all nav links
        $('.nav-link').removeClass('active');

        // Add active class to current route
        $(`a[href="#${routeName}"]`).addClass('active');

        // Show/hide admin-only elements
        if (this.authManager && this.authManager.isAdmin()) {
            $('.admin-only').show();
        } else {
            $('.admin-only').hide();
        }
    }

    /**
     * Handle authentication changes
     */
    handleAuthChange() {
        if (this.authManager && this.authManager.isAuthenticated()) {
            // User logged in - redirect to dashboard
            this.navigate('dashboard');
        } else {
            // User logged out - redirect to login
            this.navigate('login');
        }
    }

    /**
     * Get current route
     * @returns {string|null} Current route name
     */
    getCurrentRoute() {
        return this.currentRoute;
    }

    /**
     * Get previous route
     * @returns {string|null} Previous route name
     */
    getPreviousRoute() {
        return this.previousRoute;
    }

    /**
     * Go back to previous route
     */
    goBack() {
        if (this.previousRoute) {
            this.navigate(this.previousRoute);
        } else {
            this.navigate('dashboard');
        }
    }

    /**
     * Get route URL
     * @param {string} routeName - Route name
     * @param {string|number} id - Route ID
     * @returns {string} Route URL
     */
    getRouteUrl(routeName, id = null) {
        const hash = id ? `#${routeName}/${id}` : `#${routeName}`;
        return window.location.origin + window.location.pathname + hash;
    }

    /**
     * Cleanup
     */
    destroy() {
        window.removeEventListener('hashchange', this.handleHashChange);
        this.routes = {};
        this.protectedRoutes = {};
        this.currentRoute = null;
        this.previousRoute = null;
    }
}