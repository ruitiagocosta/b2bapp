// ========================================
// DASHBOARD VIEW - Main Dashboard
// ========================================

class DashboardView {
    constructor(eventBus, apiClient) {
        this.eventBus = eventBus || window.eventBus;
        this.apiClient = apiClient || window.apiClient;
        this.initialized = false;
    }

    /**
     * Initialize dashboard view
     */
    async init() {
        if (this.initialized) return;

        console.log('DashboardView initialized');

        // Load dashboard widgets
        await this.loadDashboard();

        // Setup event listeners
        this.setupEventListeners();

        this.initialized = true;
    }

    /**
     * Load dashboard content
     */
    async loadDashboard() {
        try {
            const $container = $('.dashboard-widgets');

            // Show loading state
            $container.html(`
                <div class="loading-spinner"></div>
                <p>Loading dashboard...</p>
            `);

            // Load dashboard data
            const response = await this.apiClient.get('/dashboard/stats');

            // Render dashboard widgets
            this.renderDashboard(response.data);

        } catch (error) {
            console.error('Error loading dashboard:', error);
            this.showDashboardError(error instanceof Error ? error : new Error(error?.message || 'Unexpected error'));
        }
    }

    /**
     * Render dashboard widgets
     * @param {object} data - Dashboard data
     */
    renderDashboard(data) {
        const $container = $('.dashboard-widgets');

        const html = `
            <div class="dashboard-container">
                ${this.createStatsWidgets(data)}
                ${this.createRecentActivity(data)}
                ${this.createQuickActions(data)}
            </div>
        `;

        $container.html(html);
    }

    /**
     * Create statistics widgets
     * @param {object} data - Dashboard data
     * @returns {string} HTML string
     */
    createStatsWidgets(data) {
        const stats = [
            {
                title: 'Total Orders',
                value: data.total_orders || 0,
                change: data.orders_change || '+0%',
                positive: (data.orders_change || '').startsWith('+')
            },
            {
                title: 'Revenue',
                value: formatCurrency(data.revenue || 0),
                change: data.revenue_change || '+0%',
                positive: (data.revenue_change || '').startsWith('+')
            },
            {
                title: 'Active Products',
                value: data.active_products || 0,
                change: data.products_change || '+0%',
                positive: (data.products_change || '').startsWith('+')
            },
            {
                title: 'Pending Orders',
                value: data.pending_orders || 0,
                change: 'Requires attention',
                positive: false
            }
        ];

        return `
            <div class="dashboard-grid">
                ${stats.map(stat => `
                    <div class="stats-widget">
                        <div class="stats-widget-title">${stat.title}</div>
                        <div class="stats-widget-value">${stat.value}</div>
                        <div class="stats-widget-change ${stat.positive ? 'positive' : 'negative'}">
                            ${stat.change}
                        </div>
                    </div>
                `).join('')}
            </div>
        `;
    }

    /**
     * Create recent activity section
     * @param {object} data - Dashboard data
     * @returns {string} HTML string
     */
    createRecentActivity(data) {
        const activities = data.recent_activity || [];

        return `
            <div class="dashboard-main">
                <div class="dashboard-section">
                    <h2 class="dashboard-section-title">Recent Activity</h2>
                    ${activities.length > 0 ? `
                        <div class="activity-list">
                            ${activities.map(activity => `
                                <div class="activity-item">
                                    <div class="activity-icon">${activity.icon || '📄'}</div>
                                    <div class="activity-content">
                                        <div class="activity-title">${activity.title}</div>
                                        <div class="activity-time">${formatDate(activity.created_at, 'relative')}</div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    ` : `
                        <div class="empty-state">
                            <div class="empty-state-icon">📭</div>
                            <div class="empty-state-title">No recent activity</div>
                            <div class="empty-state-message">Activity will appear here as you use the platform</div>
                        </div>
                    `}
                </div>
            </div>
        `;
    }

    /**
     * Create quick actions section
     * @param {object} data - Dashboard data
     * @returns {string} HTML string
     */
    createQuickActions(data) {
        return `
            <div class="dashboard-main">
                <div class="dashboard-section">
                    <h2 class="dashboard-section-title">Quick Actions</h2>
                    <div class="quick-actions">
                        <button class="btn-secondary" onclick="window.location.hash='#orders'">
                            📋 View Orders
                        </button>
                        <button class="btn-secondary" onclick="window.location.hash='#products'">
                            📦 Browse Products
                        </button>
                        ${data.user_role === USER_ROLES.ADMIN ? `
                            <button class="btn-secondary" onclick="window.location.hash='#customers'">
                                👥 Manage Customers
                            </button>
                        ` : ''}
                        <button class="btn-primary" onclick="window.location.hash='#orders'">
                            ➕ Create New Order
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Listen for real-time updates
        this.eventBus.on('order:created', (data) => {
            console.log('New order created:', data);
            this.refreshDashboard();
        });

        this.eventBus.on('order:status_changed', (data) => {
            console.log('Order status changed:', data);
            this.refreshDashboard();
        });
    }

    /**
     * Refresh dashboard data
     */
    async refreshDashboard() {
        await this.loadDashboard();
    }

    /**
     * Show dashboard error
     * @param {Error} error - Error object
     */
    showDashboardError(error) {
        const $container = $('.dashboard-widgets');
        $container.html(`
            <div class="error-state">
                <div class="error-state-icon">⚠️</div>
                <div class="error-state-title">Error Loading Dashboard</div>
                <div class="error-state-message">${this.escapeHTML(error.message)}</div>
                <button class="btn-primary" onclick="location.reload()">Retry</button>
            </div>
        `);
    }

    /**
     * Escape HTML to prevent XSS
     * @param {string} text - Text to escape
     * @returns {string} Escaped text
     */
    escapeHTML(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Cleanup
     */
    destroy() {
        this.initialized = false;
        console.log('DashboardView destroyed');
    }
}

// Register view initializer
if (typeof window !== 'undefined') {
    if (!window.viewInitializers) {
        window.viewInitializers = {};
    }

    window.viewInitializers.dashboard = function(viewId) {
        const view = new DashboardView(
            window.eventBus,
            window.app?.apiClient
        );

        // Initialize view
        view.init();

        return view;
    };
}