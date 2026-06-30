// ========================================
// FORMATTERS - Currency, Dates, Numbers
// ========================================

/**
 * Format currency value
 * @param {number} amount - Amount to format
 * @param {string} symbol - Currency symbol (default: €)
 * @param {number} decimals - Decimal places (default: 2)
 * @returns {string} Formatted currency string
 */
function formatCurrency(amount, symbol = '€', decimals = 2) {
    if (amount === null || amount === undefined) {
        return `${symbol}0.00`;
    }

    const formatted = parseFloat(amount).toFixed(decimals);
    return `${symbol}${formatted}`;
}

/**
 * Format percentage
 * @param {number} value - Value to format as percentage
 * @param {number} decimals - Decimal places (default: 1)
 * @returns {string} Formatted percentage string
 */
function formatPercentage(value, decimals = 1) {
    if (value === null || value === undefined) {
        return '0%';
    }

    const formatted = parseFloat(value).toFixed(decimals);
    return `${formatted}%`;
}

/**
 * Format number with thousands separator
 * @param {number} value - Number to format
 * @param {number} decimals - Decimal places (default: 0)
 * @returns {string} Formatted number string
 */
function formatNumber(value, decimals = 0) {
    if (value === null || value === undefined) {
        return '0';
    }

    const formatted = parseFloat(value).toFixed(decimals);
    const parts = formatted.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    return parts.join('.');
}

/**
 * Format date/time
 * @param {Date|string|number} date - Date to format
 * @param {string} format - Format type ('display', 'short', 'time', 'relative')
 * @returns {string} Formatted date string
 */
function formatDate(date, format = 'display') {
    if (!date) {
        return '-';
    }

    const dateObj = new Date(date);

    if (isNaN(dateObj.getTime())) {
        return '-';
    }

    const day = String(dateObj.getDate()).padStart(2, '0');
    const month = String(dateObj.getMonth() + 1).padStart(2, '0');
    const year = dateObj.getFullYear();
    const hours = String(dateObj.getHours()).padStart(2, '0');
    const minutes = String(dateObj.getMinutes()).padStart(2, '0');

    switch (format) {
        case 'short':
            return `${day}/${month}/${year}`;
        case 'time':
            return `${hours}:${minutes}`;
        case 'display':
            return `${day}/${month}/${year} ${hours}:${minutes}`;
        case 'relative':
            return formatRelativeTime(dateObj);
        default:
            return `${day}/${month}/${year} ${hours}:${minutes}`;
    }
}

/**
 * Format relative time (e.g., "2 hours ago")
 * @param {Date} date - Date to compare
 * @returns {string} Relative time string
 */
function formatRelativeTime(date) {
    const now = new Date();
    const diff = now - date;
    const seconds = Math.floor(diff / 1000);
    const minutes = Math.floor(seconds / 60);
    const hours = Math.floor(minutes / 60);
    const days = Math.floor(hours / 24);

    if (days > 7) {
        return formatDate(date, 'short');
    } else if (days > 0) {
        return `${days} day${days > 1 ? 's' : ''} ago`;
    } else if (hours > 0) {
        return `${hours} hour${hours > 1 ? 's' : ''} ago`;
    } else if (minutes > 0) {
        return `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
    } else {
        return 'Just now';
    }
}

/**
 * Format file size
 * @param {number} bytes - Bytes to format
 * @returns {string} Formatted file size string
 */
function formatFileSize(bytes) {
    if (bytes === 0) {
        return '0 Bytes';
    }

    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));

    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Format order number
 * @param {string|number} orderNumber - Order number to format
 * @returns {string} Formatted order number
 */
function formatOrderNumber(orderNumber) {
    if (!orderNumber) {
        return '-';
    }

    return String(orderNumber).toUpperCase();
}

/**
 * Format status badge HTML
 * @param {string} status - Status value
 * @param {object} statusLabels - Status label mappings
 * @returns {string} HTML string for status badge
 */
function formatStatusBadge(status, statusLabels = {}) {
    const labels = {
        draft: 'Draft',
        submitted: 'Submitted',
        confirmed: 'Confirmed',
        processing: 'Processing',
        shipped: 'Shipped',
        delivered: 'Delivered',
        cancelled: 'Cancelled',
        ...statusLabels
    };

    const badgeClasses = {
        draft: 'badge-gray',
        submitted: 'badge-blue',
        confirmed: 'badge-green',
        processing: 'badge-yellow',
        shipped: 'badge-purple',
        delivered: 'badge-success',
        cancelled: 'badge-red'
    };

    const badgeClass = badgeClasses[status] || 'badge-gray';
    const label = labels[status] || status;

    return `<span class="badge ${badgeClass}">${label}</span>`;
}

/**
 * Format stock status
 * @param {number} quantity - Stock quantity
 * @param {number} lowStockThreshold - Low stock threshold (default: 10)
 * @returns {object} Stock status info
 */
function formatStockStatus(quantity, lowStockThreshold = 10) {
    const status = quantity <= 0 ? 'out_of_stock' :
                  quantity <= lowStockThreshold ? 'low_stock' : 'in_stock';

    const labels = {
        in_stock: 'In Stock',
        low_stock: 'Low Stock',
        out_of_stock: 'Out of Stock'
    };

    const classes = {
        in_stock: 'in-stock',
        low_stock: 'low-stock',
        out_of_stock: 'out-of-stock'
    };

    return {
        status,
        label: labels[status],
        class: classes[status],
        quantity
    };
}

/**
 * Format address object
 * @param {object} address - Address object
 * @returns {string} Formatted address string
 */
function formatAddress(address) {
    if (!address) {
        return '-';
    }

    const parts = [
        address.street,
        address.city,
        address.state,
        address.postal_code,
        address.country
    ].filter(Boolean);

    return parts.join(', ') || '-';
}

/**
 * Format phone number
 * @param {string} phone - Phone number to format
 * @returns {string} Formatted phone number
 */
function formatPhone(phone) {
    if (!phone) {
        return '-';
    }

    // Remove all non-numeric characters
    const cleaned = phone.replace(/\D/g, '');

    // Format based on length
    if (cleaned.length === 10) {
        return `(${cleaned.slice(0, 3)}) ${cleaned.slice(3, 6)}-${cleaned.slice(6)}`;
    } else if (cleaned.length === 11) {
        return `+${cleaned.slice(0, 1)} (${cleaned.slice(1, 4)}) ${cleaned.slice(4, 7)}-${cleaned.slice(7)}`;
    }

    return phone; // Return original if format doesn't match
}

/**
 * Truncate text with ellipsis
 * @param {string} text - Text to truncate
 * @param {number} maxLength - Maximum length
 * @returns {string} Truncated text
 */
function truncateText(text, maxLength = 50) {
    if (!text || text.length <= maxLength) {
        return text || '';
    }

    return text.slice(0, maxLength) + '...';
}

/**
 * Format credit usage
 * @param {number} used - Credit used
 * @param {number} limit - Credit limit
 * @returns {object} Credit usage info
 */
function formatCreditUsage(used, limit) {
    const percentage = limit > 0 ? (used / limit) * 100 : 0;
    const remaining = limit - used;

    return {
        used: formatCurrency(used),
        limit: formatCurrency(limit),
        remaining: formatCurrency(remaining),
        percentage: formatPercentage(percentage, 1),
        available: remaining > 0,
        status: percentage >= 90 ? 'critical' :
                percentage >= 70 ? 'warning' : 'good'
    };
}