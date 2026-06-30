// ========================================
// ORDER FORM COMPONENT - Order Creation/Editing
// ========================================

class OrderFormComponent {
    constructor(options) {
        const defaults = {
            selector: '',
            mode: 'create', // 'create' or 'edit'
            orderData: null,
            products: [],
            onSubmit: null,
            onCancel: null,
            apiClient: window.apiClient,
            eventBus: window.eventBus,
            authManager: window.app?.authManager || null
        };

        this.options = { ...defaults, ...options };

        // Form state
        this.state = {
            items: [],
            selectedProducts: [],
            loading: false,
            errors: {},
            totals: {
                subtotal: 0,
                tax: 0,
                total: 0
            }
        };

        this.init();
    }

    /**
     * Initialize order form
     */
    init() {
        console.log('OrderFormComponent initialized');

        this.isAdmin = this.options.authManager?.isAdmin() || false;

        // If in edit mode, store pending customer id for after loadCustomers populates the select
        if (this.options.mode === 'edit' && this.options.orderData) {
            this.loadOrderData(this.options.orderData);
        }

        // Setup event listeners
        this.setupEventListeners();

        // Load customers for admin, then products
        if (this.isAdmin) {
            this.loadCustomers();
        }
        this.loadProducts();
    }

    /**
     * Load order data for editing
     * @param {object} orderData - Existing order data
     */
    loadOrderData(orderData) {
        this.state.items = orderData.items || [];
        this.calculateTotals();

        // Populate form fields if they exist
        if (orderData.customer_id) {
            // Store for after loadCustomers populates the select
            this._pendingCustomerId = orderData.customer_id;
        }
        if (orderData.notes) {
            $('#order-notes').val(orderData.notes);
        }
    }

    /**
     * Load available products
     */
    async loadProducts() {
        try {
            const response = await this.options.apiClient.get('/products');
            this.state.selectedProducts = response.data || [];
            this.renderProductSelector();
        } catch (error) {
            console.error('Error loading products:', error);
            this.options.eventBus.emit('notification:show', {
                type: 'error',
                message: 'Failed to load available products'
            });
        }
    }

    /**
     * Load customers for admin order creation
     */
    async loadCustomers() {
        try {
            const response = await this.options.apiClient.get('/customers');
            // API returns a paginated object: response.data is { current_page, data: [...], ... }
            const customers = response.data?.data || response.data || [];
            const $select = $('#order-customer');
            $select.html('<option value="">Select a customer...</option>');
            customers.forEach(c => {
                const label = c.company_name || c.name || c.company || '';
                $select.append(`<option value="${c.id}">${this.escapeHTML(label)}</option>`);
            });
            if (this._pendingCustomerId) {
                $select.val(this._pendingCustomerId);
                this._pendingCustomerId = null;
            }
        } catch (error) {
            console.error('Error loading customers:', error);
            $('#order-customer').html('<option value="">Failed to load customers</option>');
        }
    }

    /**
     * Render product selector
     */
    renderProductSelector() {
        const $container = $('#product-selector-container');

        const html = `
            <div class="product-selector">
                <div class="product-search">
                    <input type="text" id="product-search" placeholder="Search products..." />
                </div>
                <div class="product-list">
                    ${this.state.selectedProducts.map(product => `
                        <div class="product-option" data-product-id="${product.id}">
                            <div class="product-option-info">
                                <div class="product-option-name">${this.escapeHTML(product.name)}</div>
                                <div class="product-option-sku">${this.escapeHTML(product.sku)}</div>
                                <div class="product-option-price">${formatCurrency(product.customer_price != null ? product.customer_price : product.base_price)}</div>
                                <div class="product-option-stock">Stock: ${product.stock_quantity}</div>
                            </div>
                            <button type="button" class="btn-sm btn-secondary add-to-order"
                                    data-product-id="${product.id}"
                                    ${product.stock_quantity <= 0 ? 'disabled' : ''}>
                                ${product.stock_quantity <= 0 ? 'Out of Stock' : 'Add to Order'}
                            </button>
                        </div>
                    `).join('')}
                </div>
            </div>
        `;

        $container.html(html);
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        const $form = $(this.options.selector);

        // Product search
        $form.on('input', '#product-search', debounce((e) => {
            this.filterProducts($(e.target).val());
        }, 300));

        // Add to order buttons
        $form.on('click', '.add-to-order', (e) => {
            const productId = $(e.target).data('product-id');
            this.addProductToOrder(productId);
        });

        // Remove from order buttons
        $form.on('click', '.remove-from-order', (e) => {
            const itemId = $(e.target).data('item-id');
            this.removeProductFromOrder(itemId);
        });

        // Update quantity buttons
        $form.on('change', '.item-quantity', (e) => {
            const itemId = $(e.target).data('item-id');
            const quantity = parseInt($(e.target).val());
            this.updateItemQuantity(itemId, quantity);
        });

        // Form submission
        $form.on('submit', async (e) => {
            e.preventDefault();
            await this.submitOrder();
        });

        // Cancel button
        $form.on('click', '#cancel-order', () => {
            if (this.options.onCancel) {
                this.options.onCancel();
            }
        });
    }

    /**
     * Filter products
     * @param {string} searchTerm - Search term
     */
    filterProducts(searchTerm) {
        const term = searchTerm.toLowerCase();
        const $options = $('.product-option');

        $options.each((index, option) => {
            const $option = $(option);
            const name = $option.find('.product-option-name').text().toLowerCase();
            const sku = $option.find('.product-option-sku').text().toLowerCase();

            if (name.includes(term) || sku.includes(term)) {
                $option.show();
            } else {
                $option.hide();
            }
        });
    }

    /**
     * Add product to order
     * @param {number} productId - Product ID
     */
    addProductToOrder(productId) {
        const product = this.state.selectedProducts.find(p => p.id === productId);
        if (!product) return;

        // Check if already in order
        const existingItem = this.state.items.find(item => item.product_id === productId);
        if (existingItem) {
            this.updateItemQuantity(existingItem.id, existingItem.quantity + 1);
            return;
        }

        // Add new item
        const effectivePrice = product.customer_price != null ? product.customer_price : product.base_price;
        const newItem = {
            id: `temp-${Date.now()}`,
            product_id: product.id,
            product: product,
            quantity: 1,
            unit_price: effectivePrice,
            subtotal: effectivePrice
        };

        this.state.items.push(newItem);
        this.calculateTotals();
        this.renderOrderItems();
    }

    /**
     * Remove product from order
     * @param {string} itemId - Item ID
     */
    removeProductFromOrder(itemId) {
        this.state.items = this.state.items.filter(item => item.id !== itemId);
        this.calculateTotals();
        this.renderOrderItems();
    }

    /**
     * Update item quantity
     * @param {string} itemId - Item ID
     * @param {number} quantity - New quantity
     */
    updateItemQuantity(itemId, quantity) {
        const item = this.state.items.find(i => i.id === itemId);
        if (!item) return;

        if (quantity <= 0) {
            this.removeProductFromOrder(itemId);
            return;
        }

        // Check stock availability
        if (quantity > item.product.stock_quantity) {
            this.options.eventBus.emit('notification:show', {
                type: 'warning',
                message: `Only ${item.product.stock_quantity} items available in stock`
            });
            quantity = item.product.stock_quantity;
        }

        item.quantity = quantity;
        item.subtotal = item.unit_price * quantity;
        this.calculateTotals();
        this.renderOrderItems();
    }

    /**
     * Calculate order totals
     */
    calculateTotals() {
        this.state.totals.subtotal = this.state.items.reduce((sum, item) => sum + item.subtotal, 0);
        this.state.totals.tax = this.state.totals.subtotal * 0.21; // 21% tax
        this.state.totals.total = this.state.totals.subtotal + this.state.totals.tax;
    }

    /**
     * Render order items table
     */
    renderOrderItems() {
        const $container = $('#order-items-container');

        if (this.state.items.length === 0) {
            $container.html(`
                <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <div class="empty-state-title">No Items Added</div>
                    <div class="empty-state-message">Select products from the list above to add them to your order.</div>
                </div>
            `);
            return;
        }

        const html = `
            <table class="data-table order-items-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    ${this.state.items.map(item => `
                        <tr>
                            <td>
                                <div class="item-product-name">${this.escapeHTML(item.product.name)}</div>
                                <div class="item-product-sku">${this.escapeHTML(item.product.sku)}</div>
                            </td>
                            <td>${formatCurrency(item.unit_price)}</td>
                            <td>
                                <input type="number" class="item-quantity" data-item-id="${item.id}"
                                       value="${item.quantity}" min="1" max="${item.product.stock_quantity}">
                            </td>
                            <td>${formatCurrency(item.subtotal)}</td>
                            <td>
                                <button type="button" class="btn-sm btn-danger remove-from-order" data-item-id="${item.id}">
                                    Remove
                                </button>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;

        $container.html(html);
        this.renderTotals();
    }

    /**
     * Render order totals
     */
    renderTotals() {
        const $container = $('#order-totals-container');

        const html = `
            <div class="order-totals">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>${formatCurrency(this.state.totals.subtotal)}</span>
                </div>
                <div class="total-row">
                    <span>Tax (21%):</span>
                    <span>${formatCurrency(this.state.totals.tax)}</span>
                </div>
                <div class="total-row total-row-main">
                    <span>Total:</span>
                    <span>${formatCurrency(this.state.totals.total)}</span>
                </div>
            </div>
        `;

        $container.html(html);
    }

    /**
     * Validate order form
     * @returns {boolean} Is valid
     */
    validateForm() {
        let isValid = true;
        this.state.errors = {};

        // Admin must select a customer
        if (this.isAdmin && !$('#order-customer').val()) {
            this.state.errors.customer = ['Please select a customer for this order'];
            isValid = false;
        }

        // Check if items exist
        if (this.state.items.length === 0) {
            this.state.errors.items = ['Order must contain at least one item'];
            isValid = false;
        }

        // Validate quantities
        this.state.items.forEach(item => {
            if (item.quantity <= 0) {
                this.state.errors[`${item.id}_quantity`] = ['Quantity must be greater than 0'];
                isValid = false;
            }
        });

        // Display errors
        if (!isValid) {
            this.displayErrors();
        }

        return isValid;
    }

    /**
     * Display form errors
     */
    displayErrors() {
        Object.keys(this.state.errors).forEach(field => {
            const $field = $(`[name="${field}"]`);
            if ($field.length) {
                $field.addClass('invalid');
                const error = this.state.errors[field][0];
                $field.siblings('.field-error').text(error).show();
            }
        });

        if (this.state.errors.customer) {
            this.options.eventBus.emit('notification:show', {
                type: 'error',
                message: this.state.errors.customer[0]
            });
        }

        if (this.state.errors.items) {
            this.options.eventBus.emit('notification:show', {
                type: 'error',
                message: this.state.errors.items[0]
            });
        }
    }

    /**
     * Submit order
     */
    async submitOrder() {
        if (!this.validateForm()) {
            return;
        }

        try {
            this.state.loading = true;
            this.setLoadingState(true);

            const formData = {
                items: this.state.items.map(item => ({
                    product_id: item.product_id,
                    quantity: item.quantity,
                    unit_price: parseFloat(item.unit_price)
                })),
                notes: $('#order-notes').val() || null
            };

            if (this.isAdmin) {
                formData.customer_id = parseInt($('#order-customer').val());
            }

            // Submit order
            let response;
            if (this.options.mode === 'create') {
                response = await this.options.apiClient.post('/orders', formData);
            } else {
                response = await this.options.apiClient.put(`/orders/${this.options.orderData.id}`, formData);
            }

            // Success
            this.options.eventBus.emit('notification:show', {
                type: 'success',
                message: `Order ${this.options.mode === 'create' ? 'created' : 'updated'} successfully`
            });

            if (this.options.onSubmit) {
                this.options.onSubmit(response.data);
            }

        } catch (error) {
            console.error('Error submitting order:', error);
            this.options.eventBus.emit('notification:show', {
                type: 'error',
                message: error.message || 'Failed to submit order'
            });
        } finally {
            this.state.loading = false;
            this.setLoadingState(false);
        }
    }

    /**
     * Set loading state
     * @param {boolean} loading - Loading state
     */
    setLoadingState(loading) {
        const $form = $(this.options.selector);
        const $submitBtn = $form.find('button[type="submit"]');

        if (loading) {
            $submitBtn.prop('disabled', true).addClass('btn-loading');
            $submitBtn.data('original-text', $submitBtn.text());
            $submitBtn.text('Submitting...');
        } else {
            $submitBtn.prop('disabled', false).removeClass('btn-loading');
            const originalText = $submitBtn.data('original-text');
            if (originalText) {
                $submitBtn.text(originalText);
            }
        }
    }

    /**
     * Get order data
     * @returns {object} Order data
     */
    getOrderData() {
        return {
            items: this.state.items,
            totals: this.state.totals
        };
    }

    /**
     * Reset form
     */
    resetForm() {
        this.state.items = [];
        this.state.errors = {};
        this.calculateTotals();
        this.renderOrderItems();

        const $form = $(this.options.selector);
        $form[0].reset();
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
        const $form = $(this.options.selector);
        $form.off();
        this.state.items = [];
        this.state.selectedProducts = [];
        console.log('OrderFormComponent destroyed');
    }
}