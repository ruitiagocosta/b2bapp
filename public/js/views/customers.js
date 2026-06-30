// ========================================
// CUSTOMERS VIEW - Customer Management (Admin Only)
// ========================================

class CustomersView {
    constructor(eventBus, apiClient) {
        this.eventBus = eventBus || window.eventBus;
        this.apiClient = apiClient || window.apiClient;
        this.customerTable = null;
        this.customerDetailComponent = null;
        this.customerForm = null;
    }

    /**
     * Initialize customers view
     */
    async init(customerId, action) {
        console.log('CustomersView initialized');

        // Check permissions
        const authManager = window.app?.authManager;
        if (authManager && !authManager.isAdmin()) {
            this.showAccessDenied();
            return;
        }

        if (customerId) {
            if (action === 'edit') {
                await this.showCustomerEdit(customerId);
            } else {
                this.showCustomerDetail(customerId);
            }
        } else {
            await this.loadCustomers();
            this.setupEventListeners();
        }
    }

    /**
     * Load customers
     */
    async loadCustomers() {
        const $container = $('#customers-table-container');

        try {
            // Initialize data table
            this.customerTable = new DataTable({
                selector: '#customers-table-container',
                columns: [
                    {
                        field: 'name',
                        label: 'Customer Name',
                        sortable: true,
                        renderer: (value, row) => `
                            <div class="customer-info">
                                <div class="customer-name">${this.escapeHTML(value)}</div>
                                <div class="customer-email">${this.escapeHTML(row.email || 'N/A')}</div>
                            </div>
                        `
                    },
                    {
                        field: 'company',
                        label: 'Company',
                        sortable: true,
                        renderer: (value) => this.escapeHTML(value || 'Individual')
                    },
                    {
                        field: 'phone',
                        label: 'Phone',
                        sortable: true,
                        renderer: (value) => this.escapeHTML(value || 'N/A')
                    },
                    {
                        field: 'credit_used',
                        label: 'Credit Usage',
                        sortable: true,
                        renderer: (value, row) => {
                            const usage = formatCreditUsage(value, row.credit_limit);
                            return `
                                <div class="customer-credit">
                                    <div class="credit-used">${usage.used}</div>
                                    <div class="credit-limit">of ${usage.limit}</div>
                                    <div class="credit-percentage ${usage.status}">${usage.percentage}</div>
                                </div>
                            `;
                        }
                    },
                    {
                        field: 'price_list',
                        label: 'Price List',
                        sortable: true,
                        renderer: (value, row) => {
                            if (!value) return '<span class="badge badge-gray">Default</span>';
                            return `<span class="badge badge-blue">${this.escapeHTML(value.name)}</span>`;
                        }
                    },
                    {
                        field: 'is_active',
                        label: 'Status',
                        sortable: true,
                        filterable: true,
                        filterOptions: [
                            { value: 'true', label: 'Active' },
                            { value: 'false', label: 'Inactive' }
                        ],
                        renderer: (value) => value ?
                            '<span class="badge badge-success">Active</span>' :
                            '<span class="badge badge-gray">Inactive</span>'
                    },
                    {
                        field: 'actions',
                        label: 'Actions',
                        renderer: (value, row) => `
                            <div class="action-buttons">
                                <button class="btn-sm btn-primary" onclick="window.location.hash='#customers/${row.id}'">View</button>
                                <button class="btn-sm btn-secondary" onclick="window.location.hash='#customers/${row.id}/edit'">Edit</button>
                                ${row.is_active ? `
                                    <button class="btn-sm btn-warning" onclick="window.deactivateCustomer(${row.id})">Deactivate</button>
                                ` : `
                                    <button class="btn-sm btn-success" onclick="window.activateCustomer(${row.id})">Activate</button>
                                `}
                            </div>
                        `
                    }
                ],
                dataSource: '/customers',
                sortable: true,
                filterable: true,
                paginable: true
            });

        } catch (error) {
            console.error('Error loading customers:', error);
            $container.html(`
                <div class="error-state">
                    <p>Error loading customers: ${this.escapeHTML(error.message)}</p>
                    <button class="btn-primary" onclick="location.reload()">Retry</button>
                </div>
            `);
        }
    }

    /**
     * Show customer detail view
     * @param {string} customerId - Customer ID
     */
    showCustomerDetail(customerId) {
        this.customerDetailComponent = new CustomerDetailComponent({
            selector: '#customers-table-container',
            customerId: customerId,
            apiClient: this.apiClient,
            eventBus: this.eventBus
        });
    }

    /**
     * Show customer edit form inline
     * @param {string} customerId - Customer ID
     */
    async showCustomerEdit(customerId) {
        const $container = $('#customers-table-container');
        $container.html(`
            <div class="loading-container">
                <div class="loading-spinner"></div>
                <p>Loading customer...</p>
            </div>
        `);

        try {
            const [customerResponse, priceListResponse] = await Promise.all([
                this.apiClient.get(`/customers/${customerId}`),
                this.apiClient.get('/price-lists').catch(() => ({ data: [] }))
            ]);
            const customer = customerResponse.data;
            const priceLists = priceListResponse.data || [];

            const priceListOptions = priceLists.map(pl =>
                `<option value="${pl.id}">${this.escapeHTML(pl.name)}</option>`
            ).join('');

            const formHTML = `
                <div class="customer-edit-view">
                    <div class="view-breadcrumb" style="margin-bottom:1rem;">
                        <button class="btn-secondary btn-sm" onclick="window.location.hash='#customers/${customerId}'">
                            ← Back to Customer
                        </button>
                    </div>
                    <h2>Edit Customer</h2>
                    <form id="customer-edit-form" class="customer-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="customer-name">Customer Name *</label>
                                <input type="text" id="customer-name" name="name" required placeholder="Enter customer name">
                                <div class="field-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="customer-email">Email *</label>
                                <input type="email" id="customer-email" name="email" required placeholder="customer@company.com">
                                <div class="field-error"></div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="customer-tax-id">Tax ID / VAT Number *</label>
                                <input type="text" id="customer-tax-id" name="tax_id" required placeholder="PT123456789">
                                <div class="field-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="customer-phone">Phone</label>
                                <input type="tel" id="customer-phone" name="phone" placeholder="+351 123 456 789">
                                <div class="field-error"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="customer-company">Company</label>
                            <input type="text" id="customer-company" name="company" placeholder="Company name">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="customer-address">Address</label>
                            <input type="text" id="customer-address" name="address" placeholder="Street address">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="customer-city">City</label>
                                <input type="text" id="customer-city" name="city" placeholder="City">
                                <div class="field-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="customer-postal-code">Postal Code</label>
                                <input type="text" id="customer-postal-code" name="postal_code" placeholder="12345">
                                <div class="field-error"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="customer-country">Country</label>
                            <input type="text" id="customer-country" name="country" placeholder="Country">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="customer-credit-limit">Credit Limit (€) *</label>
                            <input type="number" id="customer-credit-limit" name="credit_limit" required min="0" step="100" placeholder="10000">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="customer-price-list">Price List (Optional)</label>
                            <select id="customer-price-list" name="price_list_id">
                                <option value="">Default Pricing</option>
                                ${priceListOptions}
                            </select>
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" id="customer-active" name="is_active" checked>
                                <span>Active (can place orders)</span>
                            </label>
                        </div>
                        <div class="form-actions">
                            <button type="button" class="btn-secondary" id="cancel-customer">Cancel</button>
                            <button type="submit" class="btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            `;

            $container.html(formHTML);

            this.customerForm = new CustomerFormComponent({
                selector: '#customer-edit-form',
                mode: 'edit',
                customerData: customer,
                apiClient: this.apiClient,
                eventBus: this.eventBus,
                onSubmit: (updatedCustomer) => {
                    this.eventBus.emit('notification:show', {
                        type: 'success',
                        message: `Customer "${updatedCustomer.name}" updated successfully`
                    });
                    window.location.hash = `#customers/${customerId}`;
                    if (this.customerForm) {
                        this.customerForm.destroy();
                        this.customerForm = null;
                    }
                },
                onCancel: () => {
                    window.location.hash = `#customers/${customerId}`;
                    if (this.customerForm) {
                        this.customerForm.destroy();
                        this.customerForm = null;
                    }
                }
            });

        } catch (error) {
            console.error('Error loading customer for edit:', error);
            $container.html(`
                <div class="error-state">
                    <div class="error-state-icon">⚠️</div>
                    <div class="error-state-title">Error Loading Customer</div>
                    <div class="error-state-message">${this.escapeHTML(error.message)}</div>
                    <button class="btn-primary" onclick="window.location.hash='#customers'">Back to Customers</button>
                </div>
            `);
        }
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Add customer button
        $('#add-customer-btn').on('click', () => {
            this.showAddCustomerForm();
        });

        // Listen for customer events
        this.eventBus.on('customer:updated', (data) => {
            console.log('Customer updated:', data);
            if (this.customerTable) {
                this.customerTable.refresh();
            }
        });

        // Customer activation/deactivation
        window.activateCustomer = async (customerId) => {
            await this.toggleCustomerStatus(customerId, true);
        };

        window.deactivateCustomer = async (customerId) => {
            await this.toggleCustomerStatus(customerId, false);
        };
    }

    /**
     * Toggle customer status
     * @param {number} customerId - Customer ID
     * @param {boolean} isActive - Active status
     */
    async toggleCustomerStatus(customerId, isActive) {
        try {
            const action = isActive ? 'activate' : 'deactivate';

            // Show confirmation dialog
            const confirmed = await this.showStatusConfirm(action);
            if (!confirmed) return;

            await this.apiClient.patch(`/customers/${customerId}/status`, {
                is_active: isActive
            });

            this.eventBus.emit('notification:show', {
                type: 'success',
                message: `Customer ${isActive ? 'activated' : 'deactivated'} successfully`
            });

            if (this.customerTable) {
                this.customerTable.refresh();
            }

        } catch (error) {
            console.error('Error toggling customer status:', error);
            this.eventBus.emit('notification:show', {
                type: 'error',
                message: error.message || `Failed to ${isActive ? 'activate' : 'deactivate'} customer`
            });
        }
    }

    /**
     * Show add customer form
     */
    showAddCustomerForm() {
        const formHTML = `
            <form id="customer-form" class="customer-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="customer-name">Customer Name *</label>
                        <input type="text" id="customer-name" name="name" required placeholder="Enter customer name">
                        <div class="field-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="customer-email">Email *</label>
                        <input type="email" id="customer-email" name="email" required placeholder="customer@company.com">
                        <div class="field-error"></div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="customer-tax-id">Tax ID / VAT Number *</label>
                        <input type="text" id="customer-tax-id" name="tax_id" required placeholder="PT123456789">
                        <div class="field-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="customer-phone">Phone</label>
                        <input type="tel" id="customer-phone" name="phone" placeholder="+351 123 456 789">
                        <div class="field-error"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="customer-company">Company</label>
                    <input type="text" id="customer-company" name="company" placeholder="Company name">
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="customer-address">Address</label>
                    <input type="text" id="customer-address" name="address" placeholder="Street address">
                    <div class="field-error"></div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="customer-city">City</label>
                        <input type="text" id="customer-city" name="city" placeholder="City">
                        <div class="field-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="customer-postal-code">Postal Code</label>
                        <input type="text" id="customer-postal-code" name="postal_code" placeholder="12345">
                        <div class="field-error"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="customer-country">Country</label>
                    <input type="text" id="customer-country" name="country" placeholder="Country">
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="customer-credit-limit">Credit Limit (€) *</label>
                    <input type="number" id="customer-credit-limit" name="credit_limit" required min="0" step="100" placeholder="10000">
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="customer-price-list">Price List (Optional)</label>
                    <select id="customer-price-list" name="price_list_id">
                        <option value="">Default Pricing</option>
                        <!-- Price lists will be loaded dynamically -->
                    </select>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" id="customer-active" name="is_active" checked>
                        <span>Active (can place orders)</span>
                    </label>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancel-customer">Cancel</button>
                    <button type="submit" class="btn-primary">Create Customer</button>
                </div>
            </form>
        `;

        this.eventBus.emit('modal:show', {
            title: 'Add New Customer',
            content: formHTML,
            size: 'large',
            buttons: [], // Custom form handles submission
            onShow: async () => {
                // Load price lists
                try {
                    const response = await this.apiClient.get('/price-lists');
                    const priceLists = response.data || [];

                    const $select = $('#customer-price-list');
                    $select.html('<option value="">Default Pricing</option>' +
                        priceLists.map(pl => `<option value="${pl.id}">${this.escapeHTML(pl.name)}</option>`).join('')
                    );
                } catch (error) {
                    console.error('Error loading price lists:', error);
                }

                // Initialize customer form when modal is shown
                this.customerForm = new CustomerFormComponent({
                    selector: '#customer-form',
                    mode: 'create',
                    apiClient: this.apiClient,
                    eventBus: this.eventBus,
                    onSubmit: (customerData) => {
                        this.eventBus.emit('modal:hide');
                        this.eventBus.emit('notification:show', {
                            type: 'success',
                            message: `Customer "${customerData.name}" created successfully`
                        });
                        if (this.customerTable) {
                            this.customerTable.refresh();
                        }
                        if (this.customerForm) {
                            this.customerForm.destroy();
                            this.customerForm = null;
                        }
                    },
                    onCancel: () => {
                        this.eventBus.emit('modal:hide');
                        if (this.customerForm) {
                            this.customerForm.destroy();
                            this.customerForm = null;
                        }
                    }
                });
            },
            onHide: () => {
                // Cleanup customer form when modal is hidden
                if (this.customerForm) {
                    this.customerForm.destroy();
                    this.customerForm = null;
                }
            }
        });
    }

    /**
     * Show status confirmation dialog
     * @param {string} action - Action to confirm
     * @returns {Promise<boolean>} Confirmed
     */
    showStatusConfirm(action) {
        return new Promise((resolve) => {
            this.eventBus.emit('modal:show', {
                title: `Confirm ${action.charAt(0).toUpperCase() + action.slice(1)}`,
                content: `
                    <div class="status-change-confirm">
                        <p>Are you sure you want to <strong>${action}</strong> this customer?</p>
                        <p class="text-warning">
                            ${action === 'deactivate' ?
                                'The customer will no longer be able to place orders.' :
                                'The customer will be able to place orders again.'}
                        </p>
                    </div>
                `,
                buttons: [
                    {
                        text: 'Cancel',
                        class: 'btn-secondary',
                        onClick: () => {
                            this.eventBus.emit('modal:hide');
                            resolve(false);
                        }
                    },
                    {
                        text: 'Confirm',
                        class: action === 'activate' ? 'btn-success' : 'btn-warning',
                        onClick: () => {
                            this.eventBus.emit('modal:hide');
                            resolve(true);
                        }
                    }
                ]
            });
        });
    }

    /**
     * Show access denied message
     */
    showAccessDenied() {
        const $container = $('#customers-table-container');
        $container.html(`
            <div class="error-state">
                <div class="error-state-icon">🔒</div>
                <div class="error-state-title">Access Denied</div>
                <div class="error-state-message">You do not have permission to access customer management.</div>
                <button class="btn-primary" onclick="window.location.hash='#dashboard'">Back to Dashboard</button>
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
        if (this.customerTable) {
            this.customerTable.destroy();
        }
        if (this.customerForm) {
            this.customerForm.destroy();
        }
        if (this.customerDetailComponent) {
            this.customerDetailComponent.destroy();
        }

        // Remove event listeners
        $('#add-customer-btn').off();
        $('#customers-table-container').off();

        // Clean up global functions
        delete window.activateCustomer;
        delete window.deactivateCustomer;

        console.log('CustomersView destroyed');
    }
}

// Register view initializer
if (typeof window !== 'undefined') {
    if (!window.viewInitializers) {
        window.viewInitializers = {};
    }

    window.viewInitializers.customers = function(viewId, viewAction) {
        const view = new CustomersView(
            window.eventBus,
            window.app?.apiClient
        );

        view.init(viewId, viewAction);

        return view;
    };
}