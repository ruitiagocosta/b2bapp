// ========================================
// CUSTOMER FORM COMPONENT - Customer Creation/Editing
// ========================================

class CustomerFormComponent {
    constructor(options) {
        const defaults = {
            selector: '',
            mode: 'create', // 'create' or 'edit'
            customerData: null,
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
     * Initialize customer form
     */
    init() {
        console.log('CustomerFormComponent initialized');

        // If in edit mode, populate with existing data
        if (this.options.mode === 'edit' && this.options.customerData) {
            this.loadCustomerData(this.options.customerData);
        }

        // Setup event listeners
        this.setupEventListeners();
    }

    /**
     * Load customer data for editing
     * @param {object} customerData - Existing customer data
     */
    loadCustomerData(customerData) {
        this.state.formData = { ...customerData };

        // Populate form fields
        $('#customer-name').val(customerData.name);
        $('#customer-tax-id').val(customerData.tax_id || '');
        $('#customer-email').val(customerData.email);
        $('#customer-phone').val(customerData.phone || '');
        $('#customer-company').val(customerData.company || '');
        $('#customer-address').val(customerData.address || '');
        $('#customer-city').val(customerData.city || '');
        $('#customer-postal-code').val(customerData.postal_code || '');
        $('#customer-country').val(customerData.country || '');
        $('#customer-credit-limit').val(customerData.credit_limit || 0);
        $('#customer-price-list').val(customerData.price_list_id || '');
        $('#customer-active').prop('checked', customerData.is_active !== false);
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        const $form = $(this.options.selector);

        // Form submission
        $form.on('submit', async (e) => {
            e.preventDefault();
            await this.submitCustomer();
        });

        // Email uniqueness check
        $form.on('blur', '#customer-email', debounce(async (e) => {
            const email = $(e.target).val();
            if (email && email.length > 0 && isValidEmail(email)) {
                await this.checkEmailUniqueness(email);
            }
        }, 500));

        // Credit limit validation
        $form.on('input', '#customer-credit-limit', (e) => {
            const creditLimit = parseFloat($(e.target).val());
            const $field = $(e.target);

            if (isNaN(creditLimit) || creditLimit < 0) {
                $field.addClass('invalid');
                this.showFieldError($field, 'Credit limit must be a positive number');
            } else {
                $field.removeClass('invalid');
                this.hideFieldError($field);
            }
        });

        // Cancel button
        $form.on('click', '#cancel-customer', () => {
            if (this.options.onCancel) {
                this.options.onCancel();
            }
        });
    }

    /**
     * Check email uniqueness
     * @param {string} email - Customer email
     */
    async checkEmailUniqueness(email) {
        try {
            const response = await this.options.apiClient.get('/customers/check-email', { email });
            const $emailField = $('#customer-email');

            if (response.data.exists && response.data.customer_id !== this.options.customerData?.id) {
                $emailField.addClass('invalid');
                this.showFieldError($emailField, 'Email already exists');
            } else {
                $emailField.removeClass('invalid');
                this.hideFieldError($emailField);
            }
        } catch (error) {
            console.error('Error checking email:', error);
        }
    }

    /**
     * Validate customer form
     * @returns {boolean} Is valid
     */
    validateForm() {
        let isValid = true;
        this.state.errors = {};

        // Required fields validation
        const requiredFields = ['name', 'tax_id', 'email', 'credit_limit'];
        requiredFields.forEach(field => {
            const value = $(`#customer-${field.replace(/_/g, '-')}`).val();
            if (!value || (typeof value === 'string' && value.trim() === '')) {
                this.state.errors[field] = [`${this.getFieldLabel(field)} is required`];
                isValid = false;
            }
        });

        // Email validation
        const email = $('#customer-email').val();
        if (email && !isValidEmail(email)) {
            this.state.errors.email = ['Please enter a valid email address'];
            isValid = false;
        }

        // Phone validation (if provided)
        const phone = $('#customer-phone').val();
        if (phone && !isValidPhone(phone)) {
            this.state.errors.phone = ['Please enter a valid phone number'];
            isValid = false;
        }

        // Credit limit validation
        const creditLimit = parseFloat($('#customer-credit-limit').val());
        if (isNaN(creditLimit) || creditLimit < 0) {
            this.state.errors.credit_limit = ['Credit limit must be a positive number'];
            isValid = false;
        }

        // Display errors
        if (!isValid) {
            this.displayErrors();
        }

        return isValid;
    }

    /**
     * Get field label
     * @param {string} field - Field name
     * @returns {string} Field label
     */
    getFieldLabel(field) {
        const labelMap = {
            name: 'Customer Name',
            tax_id: 'Tax ID / VAT Number',
            email: 'Email Address',
            phone: 'Phone Number',
            company: 'Company',
            address: 'Address',
            city: 'City',
            postal_code: 'Postal Code',
            country: 'Country',
            credit_limit: 'Credit Limit'
        };
        return labelMap[field] || field;
    }

    /**
     * Display form errors
     */
    displayErrors() {
        Object.keys(this.state.errors).forEach(field => {
            const elementId = field.replace(/_/g, '-');
            const $field = $(`#customer-${elementId}`);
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
     * Submit customer
     */
    async submitCustomer() {
        if (!this.validateForm()) {
            return;
        }

        try {
            this.state.loading = true;
            this.setLoadingState(true);

            // Gather form data
            const formData = {
                name: $('#customer-name').val().trim(),
                tax_id: $('#customer-tax-id').val().trim(),
                email: $('#customer-email').val().trim(),
                phone: $('#customer-phone').val().trim(),
                company: $('#customer-company').val().trim(),
                address: $('#customer-address').val().trim(),
                city: $('#customer-city').val().trim(),
                postal_code: $('#customer-postal-code').val().trim(),
                country: $('#customer-country').val().trim(),
                credit_limit: parseFloat($('#customer-credit-limit').val()),
                price_list_id: $('#customer-price-list').val() || null,
                is_active: $('#customer-active').is(':checked')
            };

            // Submit customer
            let response;
            if (this.options.mode === 'create') {
                response = await this.options.apiClient.post('/customers', formData);
            } else {
                response = await this.options.apiClient.put(`/customers/${this.options.customerData.id}`, formData);
            }

            // Success
            this.options.eventBus.emit('notification:show', {
                type: 'success',
                message: `Customer ${formData.name} ${this.options.mode === 'create' ? 'created' : 'updated'} successfully`
            });

            if (this.options.onSubmit) {
                this.options.onSubmit(response.data);
            }

        } catch (error) {
            console.error('Error submitting customer:', error);

            // Handle validation errors
            if (error.errors) {
                this.state.errors = error.errors;
                this.displayErrors();
            } else {
                this.options.eventBus.emit('notification:show', {
                    type: 'error',
                    message: error.message || 'Failed to submit customer'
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
     * Get customer data
     * @returns {object} Customer data
     */
    getCustomerData() {
        return {
            name: $('#customer-name').val(),
            email: $('#customer-email').val(),
            phone: $('#customer-phone').val(),
            company: $('#customer-company').val(),
            address: $('#customer-address').val(),
            city: $('#customer-city').val(),
            postal_code: $('#customer-postal-code').val(),
            country: $('#customer-country').val(),
            credit_limit: parseFloat($('#customer-credit-limit').val()),
            price_list_id: $('#customer-price-list').val(),
            is_active: $('#customer-active').is(':checked')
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
        console.log('CustomerFormComponent destroyed');
    }
}