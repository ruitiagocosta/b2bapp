// ========================================
// PRODUCT FORM COMPONENT - Product Creation/Editing
// ========================================

class ProductFormComponent {
    constructor(options) {
        const defaults = {
            selector: '',
            mode: 'create', // 'create' or 'edit'
            productData: null,
            categories: [],
            onSubmit: null,
            onCancel: null,
            apiClient: window.apiClient,
            eventBus: window.eventBus
        };

        this.options = { ...defaults, ...options };

        // Form state
        this.state = {
            loading: false,
            errors: {},
            formData: {}
        };

        this.init();
    }

    /**
     * Initialize product form
     */
    init() {
        console.log('ProductFormComponent initialized');

        // If in edit mode, populate with existing data
        if (this.options.mode === 'edit' && this.options.productData) {
            this.loadProductData(this.options.productData);
        }

        // Setup event listeners
        this.setupEventListeners();
    }

    /**
     * Load product data for editing
     * @param {object} productData - Existing product data
     */
    loadProductData(productData) {
        this.state.formData = { ...productData };

        // Populate form fields
        $('#product-name').val(productData.name);
        $('#product-sku').val(productData.sku);
        $('#product-description').val(productData.description || '');
        $('#product-category').val(productData.category || '');
        $('#product-price').val(productData.price);
        $('#product-stock').val(productData.stock_quantity);
        $('#product-min-stock').val(productData.min_stock_level || 10);
        $('#product-active').prop('checked', productData.is_active !== false);
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        const $form = $(this.options.selector);

        // Form submission
        $form.on('submit', async (e) => {
            e.preventDefault();
            await this.submitProduct();
        });

        // SKU uniqueness check
        $form.on('blur', '#product-sku', debounce(async (e) => {
            const sku = $(e.target).val();
            if (sku && sku.length > 0) {
                await this.checkSKUUniqueness(sku);
            }
        }, 500));

        // Price validation
        $form.on('input', '#product-price', (e) => {
            const price = parseFloat($(e.target).val());
            const $field = $(e.target);

            if (isNaN(price) || price < 0) {
                $field.addClass('invalid');
                this.showFieldError($field, 'Price must be a positive number');
            } else {
                $field.removeClass('invalid');
                this.hideFieldError($field);
            }
        });

        // Stock validation
        $form.on('input', '#product-stock', (e) => {
            const stock = parseInt($(e.target).val());
            const $field = $(e.target);

            if (isNaN(stock) || stock < 0) {
                $field.addClass('invalid');
                this.showFieldError($field, 'Stock must be a positive number');
            } else {
                $field.removeClass('invalid');
                this.hideFieldError($field);
            }
        });

        // Cancel button
        $form.on('click', '#cancel-product', () => {
            if (this.options.onCancel) {
                this.options.onCancel();
            }
        });
    }

    /**
     * Check SKU uniqueness
     * @param {string} sku - Product SKU
     */
    async checkSKUUniqueness(sku) {
        try {
            const response = await this.options.apiClient.get(`/products/check-sku/${sku}`);
            const $skuField = $('#product-sku');

            if (response.data.exists) {
                $skuField.addClass('invalid');
                this.showFieldError($skuField, 'SKU already exists');
            } else {
                $skuField.removeClass('invalid');
                this.hideFieldError($skuField);
            }
        } catch (error) {
            console.error('Error checking SKU:', error);
        }
    }

    /**
     * Validate product form
     * @returns {boolean} Is valid
     */
    validateForm() {
        let isValid = true;
        this.state.errors = {};

        // Required fields
        const requiredFields = ['name', 'sku', 'price', 'stock_quantity'];
        requiredFields.forEach(field => {
            const value = $(`#product-${this.getFieldId(field)}}`).val();
            if (!value || (typeof value === 'string' && value.trim() === '')) {
                this.state.errors[field] = [`${this.getFieldLabel(field)} is required`];
                isValid = false;
            }
        });

        // Price validation
        const price = parseFloat($('#product-price').val());
        if (isNaN(price) || price < 0) {
            this.state.errors.price = ['Price must be a positive number'];
            isValid = false;
        }

        // Stock validation
        const stock = parseInt($('#product-stock').val());
        if (isNaN(stock) || stock < 0) {
            this.state.errors.stock_quantity = ['Stock must be a positive number'];
            isValid = false;
        }

        // Display errors
        if (!isValid) {
            this.displayErrors();
        }

        return isValid;
    }

    /**
     * Get field ID mapping
     * @param {string} field - Field name
     * @returns {string} Element ID
     */
    getFieldId(field) {
        const idMap = {
            name: 'name',
            sku: 'sku',
            price: 'price',
            stock_quantity: 'stock'
        };
        return idMap[field] || field;
    }

    /**
     * Get field label
     * @param {string} field - Field name
     * @returns {string} Field label
     */
    getFieldLabel(field) {
        const labelMap = {
            name: 'Product Name',
            sku: 'SKU',
            description: 'Description',
            category: 'Category',
            price: 'Price',
            stock_quantity: 'Stock Quantity',
            min_stock_level: 'Minimum Stock Level'
        };
        return labelMap[field] || field;
    }

    /**
     * Display form errors
     */
    displayErrors() {
        Object.keys(this.state.errors).forEach(field => {
            const elementId = this.getFieldId(field);
            const $field = $(`#product-${elementId}`);
            if ($field.length) {
                $field.addClass('invalid');
                const error = this.state.errors[field][0];
                this.showFieldError($field, error);
            }
        });

        // Show general error notification
        if (Object.keys(this.state.errors).length > 0) {
            this.options.eventBus.emit('notification:show', {
                type: 'error',
                message: 'Please fix the form errors before submitting'
            });
        }
    }

    /**
     * Show field error
     * @param {jQuery} $field - Field element
     * @param {string} message - Error message
     */
    showFieldError($field, message) {
        let $error = $field.siblings('.field-error');

        if ($error.length === 0) {
            $error = $('<div class="field-error"></div>');
            $field.after($error);
        }

        $error.text(message).show();
    }

    /**
     * Hide field error
     * @param {jQuery} $field - Field element
     */
    hideFieldError($field) {
        const $error = $field.siblings('.field-error');
        $error.hide();
    }

    /**
     * Submit product
     */
    async submitProduct() {
        if (!this.validateForm()) {
            return;
        }

        try {
            this.state.loading = true;
            this.setLoadingState(true);

            // Gather form data
            const formData = {
                name: $('#product-name').val().trim(),
                sku: $('#product-sku').val().trim(),
                description: $('#product-description').val().trim(),
                category: $('#product-category').val().trim(),
                price: parseFloat($('#product-price').val()),
                stock_quantity: parseInt($('#product-stock').val()),
                min_stock_level: parseInt($('#product-min-stock').val()) || 10,
                is_active: $('#product-active').is(':checked')
            };

            // Submit product
            let response;
            if (this.options.mode === 'create') {
                response = await this.options.apiClient.post('/products', formData);
            } else {
                response = await this.options.apiClient.put(`/products/${this.options.productData.id}`, formData);
            }

            // Success
            this.options.eventBus.emit('notification:show', {
                type: 'success',
                message: `Product ${this.options.mode === 'create' ? 'created' : 'updated'} successfully`
            });

            if (this.options.onSubmit) {
                this.options.onSubmit(response.data);
            }

        } catch (error) {
            console.error('Error submitting product:', error);

            // Handle validation errors
            if (error.errors) {
                this.state.errors = error.errors;
                this.displayErrors();
            } else {
                this.options.eventBus.emit('notification:show', {
                    type: 'error',
                    message: error.message || 'Failed to submit product'
                });
            }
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
     * Get product data
     * @returns {object} Product data
     */
    getProductData() {
        return {
            name: $('#product-name').val(),
            sku: $('#product-sku').val(),
            description: $('#product-description').val(),
            category: $('#product-category').val(),
            price: parseFloat($('#product-price').val()),
            stock_quantity: parseInt($('#product-stock').val()),
            min_stock_level: parseInt($('#product-min-stock').val()),
            is_active: $('#product-active').is(':checked')
        };
    }

    /**
     * Reset form
     */
    resetForm() {
        const $form = $(this.options.selector);
        $form[0].reset();
        this.state.errors = {};
        this.state.formData = {};

        // Clear field errors
        $form.find('.invalid').removeClass('invalid');
        $form.find('.field-error').hide();
    }

    /**
     * Cleanup
     */
    destroy() {
        const $form = $(this.options.selector);
        $form.off();
        this.state.loading = false;
        this.state.errors = {};
        this.state.formData = {};
        console.log('ProductFormComponent destroyed');
    }
}