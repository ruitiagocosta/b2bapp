// ========================================
// ORDERS VIEW - Order Management
// ========================================

class OrdersView {
    constructor(eventBus, apiClient) {
        this.eventBus = eventBus || window.eventBus;
        this.apiClient = apiClient || window.apiClient;
        this.orderTable = null;
    }

    /**
     * Initialize orders view
     */
    async init(orderId, action) {
        console.log('OrdersView initialized');

        if (orderId) {
            if (action === 'edit') {
                await this.showOrderEdit(orderId);
            } else {
                await this.showOrderDetail(orderId);
            }
        } else {
            await this.showOrderList();
        }

        this.setupEventListeners();
    }

    /**
     * Show order list
     */
    async showOrderList() {
        const $container = $('#orders-table-container');

        try {
            // Initialize data table
            this.orderTable = new DataTable({
                selector: '#orders-table-container',
                columns: [
                    {
                        field: 'order_number',
                        label: 'Order #',
                        sortable: true,
                        renderer: (value, row) => `<a href="#orders/${row.id}" class="order-link">${formatOrderNumber(value)}</a>`
                    },
                    {
                        field: 'customer_name',
                        label: 'Customer',
                        sortable: true,
                        renderer: (value, row) => row.customer?.company_name || 'Unknown'
                    },
                    {
                        field: 'status',
                        label: 'Status',
                        sortable: true,
                        filterable: true,
                        filterOptions: Object.values(ORDER_STATUS).map(status => ({
                            value: status,
                            label: status.charAt(0).toUpperCase() + status.slice(1)
                        })),
                        renderer: (value) => formatStatusBadge(value)
                    },
                    {
                        field: 'total_amount',
                        label: 'Total',
                        sortable: true,
                        renderer: (value) => formatCurrency(value)
                    },
                    {
                        field: 'created_at',
                        label: 'Created',
                        sortable: true,
                        renderer: (value) => formatDate(value, 'display')
                    },
                    {
                        field: 'actions',
                        label: 'Actions',
                        renderer: (value, row) => `
                            <div class="action-buttons">
                                <button class="btn-sm btn-primary" onclick="window.location.hash='#orders/${row.id}'">View</button>
                                ${this.canEditOrder(row) ? `
                                    <button class="btn-sm btn-secondary" onclick="window.location.hash='#orders/${row.id}/edit'">Edit</button>
                                ` : ''}
                            </div>
                        `
                    }
                ],
                dataSource: '/orders',
                sortable: true,
                filterable: true,
                paginable: true,
                rowRenderer: this.renderOrderRow.bind(this)
            });

        } catch (error) {
            console.error('Error loading orders:', error);
            $container.html(`
                <div class="error-state">
                    <p>Error loading orders: ${this.escapeHTML(error.message)}</p>
                    <button class="btn-primary" onclick="location.reload()">Retry</button>
                </div>
            `);
        }
    }

    /**
     * Show order detail
     * @param {string} orderId - Order ID
     */
    async showOrderDetail(orderId) {
        console.log('Showing order detail:', orderId);

        const $container = $('#orders-table-container');

        // Create order detail component
        this.orderDetailComponent = new OrderDetailComponent({
            selector: '#orders-table-container',
            orderId: orderId,
            apiClient: this.apiClient,
            eventBus: this.eventBus,
            onStatusChange: (newStatus) => {
                console.log('Order status changed to:', newStatus);
                if (this.orderTable) {
                    this.orderTable.refresh();
                }
            }
        });
    }

    /**
     * Show order edit form inline
     * @param {string} orderId - Order ID
     */
    async showOrderEdit(orderId) {
        const $container = $('#orders-table-container');
        $container.html(`
            <div class="loading-container">
                <div class="loading-spinner"></div>
                <p>Loading order...</p>
            </div>
        `);

        try {
            const response = await this.apiClient.get(`/orders/${orderId}`);
            const order = response.data;
            const isAdmin = window.app?.authManager?.isAdmin();

            const formHTML = `
                <div class="order-edit-view">
                    <div class="view-breadcrumb" style="margin-bottom:1rem;">
                        <button class="btn-secondary btn-sm" onclick="window.location.hash='#orders/${orderId}'">
                            ← Back to Order
                        </button>
                    </div>
                    <h2>Edit Order ${this.escapeHTML(order.order_number || '')}</h2>
                    <div class="order-form-container" id="order-edit-form-container">
                        <div class="form-group">
                            <label>Status</label>
                            <div class="field-value">${formatStatusBadge(order.status)}</div>
                        </div>
                        ${isAdmin ? `
                        <div class="form-group" id="admin-customer-group">
                            <label for="order-customer">Customer <span style="color:red">*</span></label>
                            <select id="order-customer">
                                <option value="">Loading customers...</option>
                            </select>
                            <div class="field-error"></div>
                        </div>
                        ` : ''}
                        <div class="form-group">
                            <label for="order-notes">Order Notes (Optional)</label>
                            <textarea id="order-notes" rows="3" placeholder="Add any notes for this order...">${this.escapeHTML(order.notes || '')}</textarea>
                            <div class="field-error"></div>
                        </div>
                        <h3>Select Products</h3>
                        <div id="product-selector-container">
                            <div class="loading-spinner"></div>
                            <p>Loading products...</p>
                        </div>
                        <h3>Order Items</h3>
                        <div id="order-items-container">
                            <div class="empty-state">
                                <div class="empty-state-icon">📋</div>
                                <div class="empty-state-title">No Items Added</div>
                                <div class="empty-state-message">Select products from the list above.</div>
                            </div>
                        </div>
                        <h3>Order Summary</h3>
                        <div id="order-totals-container">
                            <div class="order-totals">
                                <div class="total-row"><span>Subtotal:</span><span>€0.00</span></div>
                                <div class="total-row"><span>Tax (21%):</span><span>€0.00</span></div>
                                <div class="total-row total-row-main"><span>Total:</span><span>€0.00</span></div>
                            </div>
                        </div>
                        <div class="form-actions" style="margin-top:1rem;">
                            <button type="button" class="btn-secondary" id="cancel-order-edit">Cancel</button>
                            <button type="button" class="btn-primary" id="submit-order-edit">Save Changes</button>
                        </div>
                    </div>
                </div>
            `;

            $container.html(formHTML);

            $('#cancel-order-edit').on('click', () => {
                window.location.hash = `#orders/${orderId}`;
            });

            this.orderForm = new OrderFormComponent({
                selector: '#order-edit-form-container',
                mode: 'edit',
                orderData: order,
                apiClient: this.apiClient,
                eventBus: this.eventBus,
                authManager: window.app?.authManager,
                onSubmit: (updatedOrder) => {
                    this.eventBus.emit('notification:show', {
                        type: 'success',
                        message: 'Order updated successfully'
                    });
                    window.location.hash = `#orders/${orderId}`;
                    if (this.orderForm) {
                        this.orderForm.destroy();
                        this.orderForm = null;
                    }
                }
            });

            $('#submit-order-edit').on('click', async () => {
                if (this.orderForm) {
                    await this.orderForm.submitOrder();
                }
            });

        } catch (error) {
            console.error('Error loading order for edit:', error);
            $container.html(`
                <div class="error-state">
                    <div class="error-state-icon">⚠️</div>
                    <div class="error-state-title">Error Loading Order</div>
                    <div class="error-state-message">${this.escapeHTML(error.message)}</div>
                    <button class="btn-primary" onclick="window.location.hash='#orders'">Back to Orders</button>
                </div>
            `);
        }
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Listen for order events
        this.eventBus.on('order:created', (data) => {
            console.log('Order created:', data);
            if (this.orderTable) {
                this.orderTable.refresh();
            }
        });

        this.eventBus.on('order:updated', (data) => {
            console.log('Order updated:', data);
            if (this.orderTable) {
                this.orderTable.refresh();
            }
        });

        this.eventBus.on('order:status_changed', (data) => {
            console.log('Order status changed:', data);
            if (this.orderTable) {
                this.orderTable.refresh();
            }
        });

        // Create order button
        $('#create-order-btn').on('click', () => {
            this.showCreateOrderForm();
        });
    }

    /**
     * Check if order can be edited
     * @param {object} order - Order data
     * @returns {boolean} Can edit
     */
    canEditOrder(order) {
        if (!order) return false;

        const authManager = window.app?.authManager;
        if (!authManager) return false;

        // Admins can edit draft and submitted orders
        if (authManager.isAdmin()) {
            return [ORDER_STATUS.DRAFT, ORDER_STATUS.SUBMITTED].includes(order.status);
        }

        // Customers can only edit their own draft orders
        if (authManager.isCustomer()) {
            const customerId = authManager.getCustomerId();
            return order.customer_id === customerId && order.status === ORDER_STATUS.DRAFT;
        }

        return false;
    }

    /**
     * Show create order form
     */
    showCreateOrderForm() {
        const isAdmin = window.app?.authManager?.isAdmin();

        const modalHTML = `
            <div class="order-form-container">
                ${isAdmin ? `
                <div class="form-group" id="admin-customer-group">
                    <label for="order-customer">Customer <span style="color:red">*</span></label>
                    <select id="order-customer">
                        <option value="">Loading customers...</option>
                    </select>
                    <div class="field-error"></div>
                </div>
                ` : ''}
                <div class="form-group">
                    <label for="order-notes">Order Notes (Optional)</label>
                    <textarea id="order-notes" rows="3" placeholder="Add any notes for this order..."></textarea>
                    <div class="field-error"></div>
                </div>

                <h3>Select Products</h3>
                <div id="product-selector-container">
                    <div class="loading-spinner"></div>
                    <p>Loading products...</p>
                </div>

                <h3>Order Items</h3>
                <div id="order-items-container">
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <div class="empty-state-title">No Items Added</div>
                        <div class="empty-state-message">Select products from the list above to add them to your order.</div>
                    </div>
                </div>

                <h3>Order Summary</h3>
                <div id="order-totals-container">
                    <div class="order-totals">
                        <div class="total-row">
                            <span>Subtotal:</span>
                            <span>€0.00</span>
                        </div>
                        <div class="total-row">
                            <span>Tax (21%):</span>
                            <span>€0.00</span>
                        </div>
                        <div class="total-row total-row-main">
                            <span>Total:</span>
                            <span>€0.00</span>
                        </div>
                    </div>
                </div>
            </div>
        `;

        this.eventBus.emit('modal:show', {
            title: 'Create New Order',
            content: modalHTML,
            size: 'large',
            buttons: [
                {
                    text: 'Cancel',
                    class: 'btn-secondary',
                    onClick: () => {
                        this.eventBus.emit('modal:hide');
                        if (this.orderForm) {
                            this.orderForm.destroy();
                            this.orderForm = null;
                        }
                    }
                },
                {
                    text: 'Submit Order',
                    class: 'btn-primary',
                    onClick: async () => {
                        if (this.orderForm) {
                            await this.orderForm.submitOrder();
                        }
                    }
                }
            ],
            onShow: () => {
                // Initialize order form when modal is shown
                this.orderForm = new OrderFormComponent({
                    selector: '.order-form-container',
                    mode: 'create',
                    apiClient: this.apiClient,
                    eventBus: this.eventBus,
                    authManager: window.app?.authManager,
                    onSubmit: (orderData) => {
                        this.eventBus.emit('modal:hide');
                        this.eventBus.emit('notification:show', {
                            type: 'success',
                            message: `Order ${formatOrderNumber(orderData.order_number)} created successfully`
                        });
                        if (this.orderTable) {
                            this.orderTable.refresh();
                        }
                        if (this.orderForm) {
                            this.orderForm.destroy();
                            this.orderForm = null;
                        }
                    }
                });
            },
            onHide: () => {
                // Cleanup order form when modal is hidden
                if (this.orderForm) {
                    this.orderForm.destroy();
                    this.orderForm = null;
                }
            }
        });
    }

    /**
     * Render order row (custom renderer if needed)
     * @param {object} order - Order data
     * @returns {string} HTML string
     */
    renderOrderRow(order) {
        // Use default rendering
        return null;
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
        if (this.orderTable) {
            this.orderTable.destroy();
        }
        if (this.orderDetailComponent) {
            this.orderDetailComponent.destroy();
        }
        if (this.orderForm) {
            this.orderForm.destroy();
        }

        // Remove event listeners
        $('#create-order-btn').off();
        $('#orders-table-container').off();

        console.log('OrdersView destroyed');
    }
}

// Register view initializer
if (typeof window !== 'undefined') {
    if (!window.viewInitializers) {
        window.viewInitializers = {};
    }

    window.viewInitializers.orders = function(viewId, viewAction) {
        const view = new OrdersView(
            window.eventBus,
            window.app?.apiClient
        );

        view.init(viewId, viewAction);

        return view;
    };
}