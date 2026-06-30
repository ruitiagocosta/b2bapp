// ========================================
// ORDER DETAIL COMPONENT - Single Order View
// ========================================

class OrderDetailComponent {
    constructor(options) {
        const defaults = {
            selector: '',
            orderId: null,
            apiClient: window.apiClient,
            eventBus: window.eventBus,
            onStatusChange: null
        };

        this.options = { ...defaults, ...options };

        // Order state
        this.state = {
            order: null,
            loading: false,
            error: null
        };

        this.init();
    }

    /**
     * Initialize order detail view
     */
    async init() {
        console.log('OrderDetailComponent initialized for order:', this.options.orderId);

        if (this.options.orderId) {
            await this.loadOrderDetail();
        }

        this.setupEventListeners();
    }

    /**
     * Load order detail
     */
    async loadOrderDetail() {
        try {
            this.state.loading = true;
            this.showLoading();

            const response = await this.options.apiClient.get(`/orders/${this.options.orderId}`);
            this.state.order = response.data;

            this.renderOrderDetail();

        } catch (error) {
            console.error('Error loading order detail:', error);
            this.state.error = error;
            this.showError(error);
        } finally {
            this.state.loading = false;
        }
    }

    /**
     * Render order detail
     */
    renderOrderDetail() {
        const $container = $(this.options.selector);
        const order = this.state.order;

        if (!order) {
            this.showError({ message: 'Order not found' });
            return;
        }

        const html = `
            <div class="order-detail-view">
                <!-- Order Header -->
                <div class="order-detail-header">
                    <div>
                        <h2 class="order-detail-number">${formatOrderNumber(order.order_number)}</h2>
                        <div class="order-detail-meta">
                            <span>Created: ${formatDate(order.created_at, 'display')}</span>
                            <span>•</span>
                            <span>Last Updated: ${formatDate(order.updated_at, 'display')}</span>
                        </div>
                    </div>
                    <div class="order-detail-status">
                        ${formatStatusBadge(order.status)}
                        ${this.getStatusActions(order)}
                    </div>
                </div>

                <!-- Customer Information -->
                <div class="order-detail-section">
                    <h3 class="order-detail-section-title">Customer Information</h3>
                    <div class="customer-info-card">
                        <div class="customer-info-item">
                            <strong>Name:</strong> ${this.escapeHTML(order.customer?.name || 'N/A')}
                        </div>
                        <div class="customer-info-item">
                            <strong>Email:</strong> ${this.escapeHTML(order.customer?.email || 'N/A')}
                        </div>
                        <div class="customer-info-item">
                            <strong>Company:</strong> ${this.escapeHTML(order.customer?.company || 'N/A')}
                        </div>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="order-detail-section">
                    <h3 class="order-detail-section-title">Order Items (${order.items?.length || 0})</h3>
                    <div class="order-items-table-wrapper">
                        <table class="data-table order-items-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>SKU</th>
                                    <th>Unit Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${(order.items || []).map(item => `
                                    <tr>
                                        <td>
                                            <div class="item-product-name">${this.escapeHTML(item.product?.name || 'N/A')}</div>
                                        </td>
                                        <td>${this.escapeHTML(item.product?.sku || 'N/A')}</td>
                                        <td>${formatCurrency(item.unit_price)}</td>
                                        <td>${item.quantity}</td>
                                        <td>${formatCurrency(item.subtotal)}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Order Totals -->
                <div class="order-detail-section">
                    <h3 class="order-detail-section-title">Order Summary</h3>
                    <div class="order-totals">
                        <table class="order-totals-table">
                            <tr>
                                <td>Subtotal:</td>
                                <td class="text-right">${formatCurrency(order.subtotal)}</td>
                            </tr>
                            <tr>
                                <td>Tax (21%):</td>
                                <td class="text-right">${formatCurrency(order.tax)}</td>
                            </tr>
                            <tr class="total-row">
                                <td><strong>Total:</strong></td>
                                <td class="text-right"><strong>${formatCurrency(order.total)}</strong></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Order Notes -->
                ${order.notes ? `
                <div class="order-detail-section">
                    <h3 class="order-detail-section-title">Notes</h3>
                    <div class="order-notes">
                        ${this.escapeHTML(order.notes)}
                    </div>
                </div>
                ` : ''}

                <!-- Order Timeline -->
                <div class="order-detail-section">
                    <h3 class="order-detail-section-title">Order History</h3>
                    <div class="status-timeline">
                        ${(order.history || []).map((event, index) => `
                            <div class="status-timeline-item ${index === 0 ? 'active' : ''}">
                                <div class="status-timeline-date">${formatDate(event.created_at, 'display')}</div>
                                <div class="status-timeline-status">${event.status}</div>
                                ${event.reason ? `<div class="status-timeline-reason">"${this.escapeHTML(event.reason)}"</div>` : ''}
                                <div class="status-timeline-user">by ${event.user?.name || 'System'}</div>
                            </div>
                        `).join('')}
                    </div>
                </div>

                <!-- Actions -->
                <div class="order-detail-section">
                    <div class="order-actions">
                        <button class="btn-secondary" onclick="window.location.hash='#orders'">
                            ← Back to Orders
                        </button>
                        ${this.canEditOrder(order) ? `
                            <button class="btn-primary" onclick="window.location.hash='#orders/${order.id}/edit'">
                                Edit Order
                            </button>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;

        $container.html(html);
    }

    /**
     * Get status change actions
     * @param {object} order - Order data
     * @returns {string} HTML string
     */
    getStatusActions(order) {
        const authManager = window.app?.authManager;
        if (!authManager || !authManager.isAdmin()) {
            return '';
        }

        const allowedTransitions = ORDER_STATUS_FLOW[order.status] || [];

        if (allowedTransitions.length === 0) {
            return '';
        }

        let actions = '<div class="status-actions">';
        actions += '<select class="status-change-select" data-order-id="' + order.id + '">';
        actions += '<option value="">Change Status...</option>';

        allowedTransitions.forEach(status => {
            actions += `<option value="${status}">${status.charAt(0).toUpperCase() + status.slice(1)}</option>`;
        });

        actions += '</select>';
        actions += '</div>';

        return actions;
    }

    /**
     * Check if order can be edited
     * @param {object} order - Order data
     * @returns {boolean} Can edit
     */
    canEditOrder(order) {
        const editableStatuses = [ORDER_STATUS.DRAFT, ORDER_STATUS.SUBMITTED];
        return editableStatuses.includes(order.status);
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Status change
        $(this.options.selector).on('change', '.status-change-select', async (e) => {
            const newStatus = $(e.target).val();
            if (newStatus) {
                await this.changeOrderStatus(newStatus);
            }
        });

        // Listen for real-time updates
        this.options.eventBus.on('order:status_changed', (data) => {
            if (data.order_id === parseInt(this.options.orderId)) {
                console.log('Order status changed:', data);
                this.loadOrderDetail(); // Reload to get updated data
            }
        });
    }

    /**
     * Change order status
     * @param {string} newStatus - New status
     */
    async changeOrderStatus(newStatus) {
        try {
            // Show confirmation dialog
            const result = await this.showStatusChangeConfirm(newStatus);

            if (!result) {
                // Reset select and return
                $('.status-change-select').val('');
                return;
            }

            // Change status
            await this.options.apiClient.patch(`/orders/${this.options.orderId}/status`, {
                status: newStatus,
                reason: result.reason || ''
            });

            this.options.eventBus.emit('notification:show', {
                type: 'success',
                message: `Order status changed to ${newStatus}`
            });

            // Reload order detail
            await this.loadOrderDetail();

            if (this.options.onStatusChange) {
                this.options.onStatusChange(newStatus);
            }

        } catch (error) {
            console.error('Error changing order status:', error);
            this.options.eventBus.emit('notification:show', {
                type: 'error',
                message: error.message || 'Failed to change order status'
            });
        }
    }

    /**
     * Show status change confirmation dialog
     * @param {string} newStatus - New status
     * @returns {Promise<object>} Confirmation result
     */
    showStatusChangeConfirm(newStatus) {
        return new Promise((resolve) => {
            this.options.eventBus.emit('modal:show', {
                title: 'Confirm Status Change',
                content: `
                    <div class="status-change-confirm">
                        <p>Are you sure you want to change the order status to <strong>${newStatus}</strong>?</p>
                        <div class="form-group">
                            <label for="status-reason">Reason (optional):</label>
                            <textarea id="status-reason" rows="3" placeholder="Enter reason for status change..."></textarea>
                        </div>
                    </div>
                `,
                buttons: [
                    {
                        text: 'Cancel',
                        class: 'btn-secondary',
                        onClick: () => {
                            this.options.eventBus.emit('modal:hide');
                            resolve(false);
                        }
                    },
                    {
                        text: 'Confirm',
                        class: 'btn-primary',
                        onClick: () => {
                            const reason = $('#status-reason').val();
                            this.options.eventBus.emit('modal:hide');
                            resolve({ reason });
                        }
                    }
                ]
            });
        });
    }

    /**
     * Show loading state
     */
    showLoading() {
        const $container = $(this.options.selector);
        $container.html(`
            <div class="loading-container">
                <div class="loading-spinner"></div>
                <p>Loading order details...</p>
            </div>
        `);
    }

    /**
     * Show error state
     * @param {Error} error - Error object
     */
    showError(error) {
        const $container = $(this.options.selector);
        $container.html(`
            <div class="error-state">
                <div class="error-state-icon">⚠️</div>
                <div class="error-state-title">Error Loading Order</div>
                <div class="error-state-message">${this.escapeHTML(error.message)}</div>
                <button class="btn-primary" onclick="window.location.hash='#orders'">Back to Orders</button>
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
     * Get order data
     * @returns {object|null} Order data
     */
    getOrder() {
        return this.state.order;
    }

    /**
     * Cleanup
     */
    destroy() {
        $(this.options.selector).off();
        this.state.order = null;
        console.log('OrderDetailComponent destroyed');
    }
}