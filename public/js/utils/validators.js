// ========================================
// VALIDATORS - Form Validation Helpers
// ========================================

/**
 * Validate email format
 * @param {string} email - Email to validate
 * @returns {boolean} Is valid email
 */
function isValidEmail(email) {
    return VALIDATION.EMAIL.test(email);
}

/**
 * Validate phone number format
 * @param {string} phone - Phone number to validate
 * @returns {boolean} Is valid phone number
 */
function isValidPhone(phone) {
    return VALIDATION.PHONE.test(phone);
}

/**
 * Validate decimal number
 * @param {string|number} value - Value to validate
 * @returns {boolean} Is valid decimal
 */
function isValidDecimal(value) {
    return VALIDATION.DECIMAL.test(String(value));
}

/**
 * Validate positive number
 * @param {string|number} value - Value to validate
 * @returns {boolean} Is valid positive number
 */
function isValidPositiveNumber(value) {
    const num = parseFloat(value);
    return !isNaN(num) && num >= 0 && VALIDATION.POSITIVE_NUMBER.test(String(value));
}

/**
 * Validate required field
 * @param {any} value - Value to validate
 * @returns {boolean} Is not empty
 */
function isRequired(value) {
    if (value === null || value === undefined) {
        return false;
    }

    if (typeof value === 'string') {
        return value.trim().length > 0;
    }

    if (Array.isArray(value)) {
        return value.length > 0;
    }

    if (typeof value === 'object') {
        return Object.keys(value).length > 0;
    }

    return true;
}

/**
 * Validate minimum length
 * @param {string} value - Value to validate
 * @param {number} minLength - Minimum length
 * @returns {boolean} Meets minimum length
 */
function hasMinLength(value, minLength) {
    if (!value) {
        return false;
    }
    return String(value).length >= minLength;
}

/**
 * Validate maximum length
 * @param {string} value - Value to validate
 * @param {number} maxLength - Maximum length
 * @returns {boolean} Meets maximum length
 */
function hasMaxLength(value, maxLength) {
    if (!value) {
        return true;
    }
    return String(value).length <= maxLength;
}

/**
 * Validate value is within range
 * @param {number} value - Value to validate
 * @param {number} min - Minimum value
 * @param {number} max - Maximum value
 * @returns {boolean} Is within range
 */
function isInRange(value, min, max) {
    const num = parseFloat(value);
    if (isNaN(num)) {
        return false;
    }
    return num >= min && num <= max;
}

/**
 * Validate password strength
 * @param {string} password - Password to validate
 * @returns {object} Validation result
 */
function validatePassword(password) {
    const errors = [];

    if (!password) {
        errors.push('Password is required');
        return { valid: false, errors };
    }

    if (password.length < 8) {
        errors.push('Password must be at least 8 characters long');
    }

    if (!/[A-Z]/.test(password)) {
        errors.push('Password must contain at least one uppercase letter');
    }

    if (!/[a-z]/.test(password)) {
        errors.push('Password must contain at least one lowercase letter');
    }

    if (!/[0-9]/.test(password)) {
        errors.push('Password must contain at least one number');
    }

    return {
        valid: errors.length === 0,
        errors
    };
}

/**
 * Validate form field
 * @param {any} value - Field value
 * @param {object} rules - Validation rules
 * @returns {object} Validation result
 */
function validateField(value, rules = {}) {
    const errors = [];

    // Required validation
    if (rules.required && !isRequired(value)) {
        errors.push(rules.requiredMessage || 'This field is required');
        return { valid: false, errors };
    }

    // Skip other validations if field is not required and empty
    if (!rules.required && !isRequired(value)) {
        return { valid: true, errors: [] };
    }

    // Email validation
    if (rules.email && !isValidEmail(value)) {
        errors.push(rules.emailMessage || 'Please enter a valid email address');
    }

    // Phone validation
    if (rules.phone && !isValidPhone(value)) {
        errors.push(rules.phoneMessage || 'Please enter a valid phone number');
    }

    // Decimal validation
    if (rules.decimal && !isValidDecimal(value)) {
        errors.push(rules.decimalMessage || 'Please enter a valid number');
    }

    // Positive number validation
    if (rules.positive && !isValidPositiveNumber(value)) {
        errors.push(rules.positiveMessage || 'Please enter a positive number');
    }

    // Min length validation
    if (rules.minLength && !hasMinLength(value, rules.minLength)) {
        errors.push(rules.minLengthMessage || `Minimum length is ${rules.minLength} characters`);
    }

    // Max length validation
    if (rules.maxLength && !hasMaxLength(value, rules.maxLength)) {
        errors.push(rules.maxLengthMessage || `Maximum length is ${rules.maxLength} characters`);
    }

    // Range validation
    if (rules.min !== undefined || rules.max !== undefined) {
        const min = rules.min !== undefined ? rules.min : 0;
        const max = rules.max !== undefined ? rules.max : Infinity;
        if (!isInRange(value, min, max)) {
            errors.push(rules.rangeMessage || `Value must be between ${min} and ${max}`);
        }
    }

    // Pattern validation
    if (rules.pattern && !rules.pattern.test(value)) {
        errors.push(rules.patternMessage || 'Invalid format');
    }

    // Custom validation
    if (rules.custom && typeof rules.custom === 'function') {
        const customResult = rules.custom(value);
        if (!customResult.valid) {
            errors.push(...customResult.errors);
        }
    }

    return {
        valid: errors.length === 0,
        errors
    };
}

/**
 * Validate form data
 * @param {object} formData - Form data to validate
 * @param {object} validationRules - Validation rules for each field
 * @returns {object} Validation result
 */
function validateForm(formData, validationRules) {
    const errors = {};
    let isValid = true;

    Object.keys(validationRules).forEach(fieldName => {
        const fieldValue = formData[fieldName];
        const fieldRules = validationRules[fieldName];
        const result = validateField(fieldValue, fieldRules);

        if (!result.valid) {
            errors[fieldName] = result.errors;
            isValid = false;
        }
    });

    return {
        valid: isValid,
        errors
    };
}

/**
 * Validate order item
 * @param {object} item - Order item to validate
 * @returns {object} Validation result
 */
function validateOrderItem(item) {
    const errors = [];

    if (!item.product_id) {
        errors.push('Product is required');
    }

    if (!isValidPositiveNumber(item.quantity) || item.quantity < 1) {
        errors.push('Quantity must be at least 1');
    }

    if (item.price && !isValidPositiveNumber(item.price)) {
        errors.push('Price must be a positive number');
    }

    return {
        valid: errors.length === 0,
        errors
    };
}

/**
 * Validate order items array
 * @param {array} items - Order items to validate
 * @returns {object} Validation result
 */
function validateOrderItems(items) {
    if (!Array.isArray(items) || items.length === 0) {
        return {
            valid: false,
            errors: ['Order must contain at least one item']
        };
    }

    const errors = [];
    items.forEach((item, index) => {
        const result = validateOrderItem(item);
        if (!result.valid) {
            errors.push({
                index,
                errors: result.errors
            });
        }
    });

    return {
        valid: errors.length === 0,
        errors
    };
}

/**
 * Validate customer data
 * @param {object} customer - Customer data to validate
 * @returns {object} Validation result
 */
function validateCustomer(customer) {
    const errors = {};

    if (!customer.name) {
        errors.name = ['Customer name is required'];
    }

    if (!customer.email) {
        errors.email = ['Email is required'];
    } else if (!isValidEmail(customer.email)) {
        errors.email = ['Please enter a valid email address'];
    }

    if (customer.phone && !isValidPhone(customer.phone)) {
        errors.phone = ['Please enter a valid phone number'];
    }

    if (customer.credit_limit && !isValidPositiveNumber(customer.credit_limit)) {
        errors.credit_limit = ['Credit limit must be a positive number'];
    }

    return {
        valid: Object.keys(errors).length === 0,
        errors
    };
}

/**
 * Validate product data
 * @param {object} product - Product data to validate
 * @returns {object} Validation result
 */
function validateProduct(product) {
    const errors = {};

    if (!product.name) {
        errors.name = ['Product name is required'];
    }

    if (!product.sku) {
        errors.sku = ['Product SKU is required'];
    }

    if (product.base_price && !isValidPositiveNumber(product.base_price)) {
        errors.base_price = ['Base price must be a positive number'];
    }

    if (product.stock_quantity !== undefined && !isValidPositiveNumber(product.stock_quantity)) {
        errors.stock_quantity = ['Stock quantity must be a positive number'];
    }

    return {
        valid: Object.keys(errors).length === 0,
        errors
    };
}

/**
 * Sanitize user input
 * @param {string} input - Input to sanitize
 * @returns {string} Sanitized input
 */
function sanitizeInput(input) {
    if (!input) {
        return '';
    }

    // Remove HTML tags
    let sanitized = input.replace(/<[^>]*>/g, '');

    // Escape special characters
    sanitized = sanitized
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#x27;');

    return sanitized.trim();
}

/**
 * Sanitize form data
 * @param {object} formData - Form data to sanitize
 * @returns {object} Sanitized form data
 */
function sanitizeFormData(formData) {
    const sanitized = {};

    Object.keys(formData).forEach(key => {
        const value = formData[key];

        if (typeof value === 'string') {
            sanitized[key] = sanitizeInput(value);
        } else if (Array.isArray(value)) {
            sanitized[key] = value.map(item =>
                typeof item === 'string' ? sanitizeInput(item) : item
            );
        } else if (typeof value === 'object' && value !== null) {
            sanitized[key] = sanitizeFormData(value);
        } else {
            sanitized[key] = value;
        }
    });

    return sanitized;
}