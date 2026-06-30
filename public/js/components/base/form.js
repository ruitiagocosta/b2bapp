// ========================================
// FORM COMPONENT - Smart Form Handling with Validation
// ========================================

class FormComponent {
    constructor(options) {
        const defaults = {
            selector: '',
            validation: {},
            submitEndpoint: '',
            submitMethod: 'POST',
            onSubmit: null,
            onSuccess: null,
            onError: null,
            autoSave: true,
            autoSaveDelay: 2000,
            showErrors: true,
            clearOnSuccess: false,
            loadingText: 'Submitting...'
        };

        this.options = { ...defaults, ...options };

        // Form state
        this.state = {
            submitting: false,
            validating: false,
            autoSaveTimer: null,
            formData: {},
            errors: {},
            touched: new Set()
        };

        // Dependencies
        this.eventBus = window.eventBus;
        this.apiClient = window.apiClient;
        this.notificationManager = window.notificationManager;

        this.init();
    }

    /**
     * Initialize form
     */
    init() {
        // Validate selector
        if (!this.options.selector) {
            console.error('FormComponent: No selector provided');
            return;
        }

        const $form = $(this.options.selector);

        if ($form.length === 0) {
            console.error('FormComponent: Form element not found');
            return;
        }

        // Setup event listeners
        this.setupEventListeners();

        // Setup validation
        this.setupValidation();

        // Setup auto-save if enabled
        if (this.options.autoSave) {
            this.setupAutoSave();
        }

        // Load draft data if exists
        this.loadDraft();

        console.log('FormComponent initialized');
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        const $form = $(this.options.selector);

        // Form submission
        $form.on('submit', (e) => {
            e.preventDefault();
            this.submit();
        });

        // Input changes for validation and auto-save
        $form.on('input change', 'input, select, textarea', (e) => {
            const $field = $(e.target);
            const fieldName = $field.attr('name');

            if (!fieldName) return;

            // Mark field as touched
            this.state.touched.add(fieldName);

            // Validate field
            if (this.state.validating) {
                this.validateField(fieldName);
            }

            // Trigger auto-save
            if (this.options.autoSave) {
                this.scheduleAutoSave();
            }
        });

        // Field blur for validation
        $form.on('blur', 'input, select, textarea', (e) => {
            const fieldName = $(e.target).attr('name');
            if (fieldName && this.state.touched.has(fieldName)) {
                this.validateField(fieldName);
            }
        });
    }

    /**
     * Setup validation
     */
    setupValidation() {
        this.state.validating = Object.keys(this.options.validation).length > 0;

        if (!this.state.validating) {
            return;
        }

        // Add required indicators
        const $form = $(this.options.selector);
        Object.keys(this.options.validation).forEach(fieldName => {
            const rules = this.options.validation[fieldName];
            if (rules.required) {
                const $field = $form.find(`[name="${fieldName}"]`);
                const $label = $form.find(`label[for="${fieldName}"]`);
                if ($label.length && !$label.find('.required-indicator').length) {
                    $label.append(' <span class="required-indicator">*</span>');
                }
            }
        });
    }

    /**
     * Setup auto-save
     */
    setupAutoSave() {
        if (!this.options.autoSave) {
            return;
        }

        // Save draft before page unload
        window.addEventListener('beforeunload', () => {
            if (this.hasUnsavedChanges()) {
                this.saveDraft();
            }
        });
    }

    /**
     * Validate specific field
     * @param {string} fieldName - Field name
     * @returns {object} Validation result
     */
    validateField(fieldName) {
        if (!this.options.validation[fieldName]) {
            return { valid: true, errors: [] };
        }

        const $field = $(this.options.selector).find(`[name="${fieldName}"]`);
        const value = $field.val();
        const rules = this.options.validation[fieldName];

        const result = validateField(value, rules);

        // Update field state
        if (!result.valid) {
            this.state.errors[fieldName] = result.errors;
            $field.addClass('invalid');

            // Show error message
            if (this.options.showErrors) {
                this.showFieldError($field, result.errors[0]);
            }
        } else {
            delete this.state.errors[fieldName];
            $field.removeClass('invalid');
            this.hideFieldError($field);
        }

        return result;
    }

    /**
     * Validate entire form
     * @returns {object} Validation result
     */
    validateForm() {
        const formData = this.getFormData();
        const result = validateForm(formData, this.options.validation);

        // Update form state
        Object.keys(result.errors).forEach(fieldName => {
            this.state.errors[fieldName] = result.errors[fieldName];
            const $field = $(this.options.selector).find(`[name="${fieldName}"]`);
            $field.addClass('invalid');

            if (this.options.showErrors) {
                this.showFieldError($field, result.errors[fieldName][0]);
            }
        });

        // Clear errors for valid fields
        Object.keys(this.options.validation).forEach(fieldName => {
            if (!result.errors[fieldName]) {
                delete this.state.errors[fieldName];
                const $field = $(this.options.selector).find(`[name="${fieldName}"]`);
                $field.removeClass('invalid');
                this.hideFieldError($field);
            }
        });

        return result;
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
     * Get form data
     * @returns {object} Form data
     */
    getFormData() {
        const $form = $(this.options.selector);
        const formData = {};

        $form.find('input, select, textarea').each((index, element) => {
            const $element = $(element);
            const name = $element.attr('name');

            if (!name) return;

            if ($element.attr('type') === 'checkbox') {
                formData[name] = $element.is(':checked');
            } else if ($element.attr('type') === 'radio') {
                if ($element.is(':checked')) {
                    formData[name] = $element.val();
                }
            } else {
                formData[name] = $element.val();
            }
        });

        return formData;
    }

    /**
     * Submit form
     */
    async submit() {
        if (this.state.submitting) {
            return;
        }

        // Validate form
        if (this.state.validating) {
            const validation = this.validateForm();
            if (!validation.valid) {
                this.notificationManager?.error('Please fix the errors before submitting');
                return;
            }
        }

        try {
            this.state.submitting = true;
            this.setLoading(true);

            const formData = this.getFormData();

            // Call onSubmit callback if provided
            if (this.options.onSubmit && typeof this.options.onSubmit === 'function') {
                const shouldContinue = this.options.onSubmit(formData);
                if (shouldContinue === false) {
                    return;
                }
            }

            // Submit to API if endpoint provided
            if (this.options.submitEndpoint) {
                let response;
                switch (this.options.submitMethod.toUpperCase()) {
                    case 'POST':
                        response = await this.apiClient.post(this.options.submitEndpoint, formData);
                        break;
                    case 'PUT':
                        response = await this.apiClient.put(this.options.submitEndpoint, formData);
                        break;
                    case 'PATCH':
                        response = await this.apiClient.patch(this.options.submitEndpoint, formData);
                        break;
                    default:
                        throw new Error('Invalid submit method');
                }

                // Handle success
                this.handleSuccess(response);
            } else {
                // No endpoint - just call success callback
                this.handleSuccess(formData);
            }

        } catch (error) {
            console.error('Form submission error:', error);
            this.handleError(error);

            if (this.options.onError && typeof this.options.onError === 'function') {
                this.options.onError(error);
            }
        } finally {
            this.state.submitting = false;
            this.setLoading(false);
        }
    }

    /**
     * Handle successful submission
     * @param {object} response - Response data
     */
    handleSuccess(response) {
        // Clear draft
        this.clearDraft();

        // Clear form if enabled
        if (this.options.clearOnSuccess) {
            this.clearForm();
        }

        // Show success notification
        this.notificationManager?.success('Form submitted successfully');

        // Call onSuccess callback
        if (this.options.onSuccess && typeof this.options.onSuccess === 'function') {
            this.options.onSuccess(response);
        }

        // Emit form submitted event
        this.eventBus.emit('form:submitted', {
            form: this.options.selector,
            response
        });
    }

    /**
     * Handle submission error
     * @param {Error} error - Error object
     */
    handleError(error) {
        // Show error notification
        this.notificationManager?.error(error.message || 'Form submission failed');

        // Handle validation errors from server
        if (error.errors) {
            Object.keys(error.errors).forEach(fieldName => {
                this.state.errors[fieldName] = error.errors[fieldName];
                const $field = $(this.options.selector).find(`[name="${fieldName}"]`);
                $field.addClass('invalid');
                this.showFieldError($field, error.errors[fieldName][0]);
            });
        }

        // Emit form error event
        this.eventBus.emit('form:error', {
            form: this.options.selector,
            error
        });
    }

    /**
     * Schedule auto-save
     */
    scheduleAutoSave() {
        if (this.state.autoSaveTimer) {
            clearTimeout(this.state.autoSaveTimer);
        }

        this.state.autoSaveTimer = setTimeout(() => {
            this.saveDraft();
        }, this.options.autoSaveDelay);
    }

    /**
     * Save draft
     */
    saveDraft() {
        const formData = this.getFormData();
        const draftKey = this.getDraftKey();

        try {
            localStorage.setItem(draftKey, JSON.stringify({
                data: formData,
                timestamp: Date.now()
            }));

            // Emit draft saved event
            this.eventBus.emit('form:draft_saved', {
                form: this.options.selector,
                data: formData
            });
        } catch (error) {
            console.error('Error saving draft:', error);
        }
    }

    /**
     * Load draft
     */
    loadDraft() {
        const draftKey = this.getDraftKey();

        try {
            const draft = localStorage.getItem(draftKey);
            if (draft) {
                const parsed = JSON.parse(draft);
                this.populateForm(parsed.data);

                // Show draft notification
                this.notificationManager?.info('Draft loaded');

                // Emit draft loaded event
                this.eventBus.emit('form:draft_loaded', {
                    form: this.options.selector,
                    data: parsed.data
                });
            }
        } catch (error) {
            console.error('Error loading draft:', error);
        }
    }

    /**
     * Clear draft
     */
    clearDraft() {
        const draftKey = this.getDraftKey();
        localStorage.removeItem(draftKey);
    }

    /**
     * Get draft key
     * @returns {string} Draft storage key
     */
    getDraftKey() {
        return `form_draft_${this.options.selector}_${window.location.hash}`;
    }

    /**
     * Check for unsaved changes
     * @returns {boolean} Has unsaved changes
     */
    hasUnsavedChanges() {
        const currentData = this.getFormData();
        const draftKey = this.getDraftKey();

        try {
            const draft = localStorage.getItem(draftKey);
            if (draft) {
                const parsed = JSON.parse(draft);
                return JSON.stringify(currentData) !== JSON.stringify(parsed.data);
            }
        } catch (error) {
            console.error('Error checking unsaved changes:', error);
        }

        return false;
    }

    /**
     * Populate form with data
     * @param {object} data - Form data
     */
    populateForm(data) {
        const $form = $(this.options.selector);

        Object.keys(data).forEach(fieldName => {
            const $field = $form.find(`[name="${fieldName}"]`);

            if ($field.length === 0) return;

            if ($field.attr('type') === 'checkbox') {
                $field.prop('checked', data[fieldName]);
            } else if ($field.attr('type') === 'radio') {
                $field.filter(`[value="${data[fieldName]}"]`).prop('checked', true);
            } else {
                $field.val(data[fieldName]);
            }
        });
    }

    /**
     * Clear form
     */
    clearForm() {
        const $form = $(this.options.selector);
        $form[0].reset();

        // Clear errors
        Object.keys(this.state.errors).forEach(fieldName => {
            delete this.state.errors[fieldName];
            const $field = $form.find(`[name="${fieldName}"]`);
            $field.removeClass('invalid');
            this.hideFieldError($field);
        });

        // Clear touched fields
        this.state.touched.clear();
    }

    /**
     * Set loading state
     * @param {boolean} loading - Loading state
     */
    setLoading(loading) {
        const $form = $(this.options.selector);
        const $submitBtn = $form.find('button[type="submit"]');

        if (loading) {
            $submitBtn.prop('disabled', true).addClass('btn-loading');
            $submitBtn.data('original-text', $submitBtn.text());
            $submitBtn.text(this.options.loadingText);
        } else {
            $submitBtn.prop('disabled', false).removeClass('btn-loading');
            const originalText = $submitBtn.data('original-text');
            if (originalText) {
                $submitBtn.text(originalText);
            }
        }
    }

    /**
     * Get form errors
     * @returns {object} Form errors
     */
    getErrors() {
        return { ...this.state.errors };
    }

    /**
     * Check if form is valid
     * @returns {boolean} Is valid
     */
    isValid() {
        return Object.keys(this.state.errors).length === 0;
    }

    /**
     * Reset form
     */
    reset() {
        this.clearForm();
        this.clearDraft();
        this.state = {
            submitting: false,
            validating: this.state.validating,
            autoSaveTimer: null,
            formData: {},
            errors: {},
            touched: new Set()
        };
    }

    /**
     * Destroy form component
     */
    destroy() {
        const $form = $(this.options.selector);
        $form.off();

        if (this.state.autoSaveTimer) {
            clearTimeout(this.state.autoSaveTimer);
        }

        this.clearDraft();
    }
}