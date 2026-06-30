// ========================================
// HELPERS - General Utility Functions
// ========================================

/**
 * Debounce function execution
 * @param {function} func - Function to debounce
 * @param {number} wait - Wait time in milliseconds
 * @returns {function} Debounced function
 */
function debounce(func, wait = 300) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Throttle function execution
 * @param {function} func - Function to throttle
 * @param {number} limit - Time limit in milliseconds
 * @returns {function} Throttled function
 */
function throttle(func, limit = 100) {
    let inThrottle;
    return function(...args) {
        if (!inThrottle) {
            func.apply(this, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

/**
 * Deep clone object
 * @param {any} obj - Object to clone
 * @returns {any} Cloned object
 */
function deepClone(obj) {
    if (obj === null || typeof obj !== 'object') {
        return obj;
    }

    if (obj instanceof Date) {
        return new Date(obj.getTime());
    }

    if (Array.isArray(obj)) {
        return obj.map(item => deepClone(item));
    }

    const cloned = {};
    for (const key in obj) {
        if (obj.hasOwnProperty(key)) {
            cloned[key] = deepClone(obj[key]);
        }
    }

    return cloned;
}

/**
 * Deep merge objects
 * @param {object} target - Target object
 * @param {object} source - Source object
 * @returns {object} Merged object
 */
function deepMerge(target, source) {
    const merged = { ...target };

    for (const key in source) {
        if (source.hasOwnProperty(key)) {
            if (typeof source[key] === 'object' && source[key] !== null && !Array.isArray(source[key])) {
                merged[key] = deepMerge(target[key] || {}, source[key]);
            } else {
                merged[key] = source[key];
            }
        }
    }

    return merged;
}

/**
 * Generate unique ID
 * @param {string} prefix - ID prefix
 * @returns {string} Unique ID
 */
function generateId(prefix = 'id') {
    return `${prefix}_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`;
}

/**
 * Check if object is empty
 * @param {object} obj - Object to check
 * @returns {boolean} Is empty
 */
function isEmpty(obj) {
    if (obj === null || obj === undefined) {
        return true;
    }

    if (Array.isArray(obj)) {
        return obj.length === 0;
    }

    if (typeof obj === 'object') {
        return Object.keys(obj).length === 0;
    }

    if (typeof obj === 'string') {
        return obj.trim().length === 0;
    }

    return false;
}

/**
 * Get nested object property
 * @param {object} obj - Object to get property from
 * @param {string} path - Property path (e.g., 'user.address.city')
 * @param {any} defaultValue - Default value if property not found
 * @returns {any} Property value or default
 */
function getNestedProperty(obj, path, defaultValue = undefined) {
    const keys = path.split('.');
    let result = obj;

    for (const key of keys) {
        if (result === null || result === undefined) {
            return defaultValue;
        }
        result = result[key];
    }

    return result !== undefined ? result : defaultValue;
}

/**
 * Set nested object property
 * @param {object} obj - Object to set property on
 * @param {string} path - Property path (e.g., 'user.address.city')
 * @param {any} value - Value to set
 * @returns {object} Updated object
 */
function setNestedProperty(obj, path, value) {
    const keys = path.split('.');
    const lastKey = keys.pop();
    const target = keys.reduce((current, key) => {
        if (!current[key] || typeof current[key] !== 'object') {
            current[key] = {};
        }
        return current[key];
    }, obj);

    target[lastKey] = value;
    return obj;
}

/**
 * Remove undefined values from object
 * @param {object} obj - Object to clean
 * @returns {object} Cleaned object
 */
function removeUndefined(obj) {
    if (obj === null || obj === undefined) {
        return {};
    }

    if (Array.isArray(obj)) {
        return obj.filter(item => item !== undefined);
    }

    const cleaned = {};
    for (const key in obj) {
        if (obj.hasOwnProperty(key) && obj[key] !== undefined) {
            if (typeof obj[key] === 'object' && !Array.isArray(obj[key])) {
                cleaned[key] = removeUndefined(obj[key]);
            } else {
                cleaned[key] = obj[key];
            }
        }
    }

    return cleaned;
}

/**
 * Convert object to query string
 * @param {object} params - Parameters object
 * @returns {string} Query string
 */
function toQueryString(params) {
    const cleanParams = removeUndefined(params);
    const pairs = [];

    for (const key in cleanParams) {
        if (cleanParams.hasOwnProperty(key)) {
            const value = cleanParams[key];
            const encodedKey = encodeURIComponent(key);

            if (Array.isArray(value)) {
                value.forEach(item => {
                    pairs.push(`${encodedKey}=${encodeURIComponent(item)}`);
                });
            } else {
                pairs.push(`${encodedKey}=${encodeURIComponent(value)}`);
            }
        }
    }

    return pairs.join('&');
}

/**
 * Parse query string to object
 * @param {string} queryString - Query string to parse
 * @returns {object} Parsed parameters
 */
function parseQueryString(queryString) {
    const params = {};

    if (!queryString) {
        return params;
    }

    const pairs = queryString.replace(/^\?/, '').split('&');

    pairs.forEach(pair => {
        const [key, value] = pair.split('=');
        const decodedKey = decodeURIComponent(key);
        const decodedValue = decodeURIComponent(value);

        if (params[decodedKey]) {
            if (Array.isArray(params[decodedKey])) {
                params[decodedKey].push(decodedValue);
            } else {
                params[decodedKey] = [params[decodedKey], decodedValue];
            }
        } else {
            params[decodedKey] = decodedValue;
        }
    });

    return params;
}

/**
 * Format time duration
 * @param {number} milliseconds - Duration in milliseconds
 * @returns {string} Formatted duration
 */
function formatDuration(milliseconds) {
    const seconds = Math.floor(milliseconds / 1000);
    const minutes = Math.floor(seconds / 60);
    const hours = Math.floor(minutes / 60);
    const days = Math.floor(hours / 24);

    if (days > 0) {
        return `${days}d ${hours % 24}h`;
    } else if (hours > 0) {
        return `${hours}h ${minutes % 60}m`;
    } else if (minutes > 0) {
        return `${minutes}m ${seconds % 60}s`;
    } else {
        return `${seconds}s`;
    }
}

/**
 * Get random item from array
 * @param {array} array - Array to get random item from
 * @returns {any} Random item
 */
function getRandomItem(array) {
    if (!Array.isArray(array) || array.length === 0) {
        return undefined;
    }

    return array[Math.floor(Math.random() * array.length)];
}

/**
 * Shuffle array
 * @param {array} array - Array to shuffle
 * @returns {array} Shuffled array
 */
function shuffleArray(array) {
    const shuffled = [...array];
    for (let i = shuffled.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [shuffled[i], shuffled[j]] = [shuffled[j], shuffled[i]];
    }
    return shuffled;
}

/**
 * Group array by key
 * @param {array} array - Array to group
 * @param {string} key - Key to group by
 * @returns {object} Grouped object
 */
function groupBy(array, key) {
    return array.reduce((result, item) => {
        const groupKey = item[key];
        if (!result[groupKey]) {
            result[groupKey] = [];
        }
        result[groupKey].push(item);
        return result;
    }, {});
}

/**
 * Sort array by key
 * @param {array} array - Array to sort
 * @param {string} key - Key to sort by
 * @param {string} order - Sort order ('asc' or 'desc')
 * @returns {array} Sorted array
 */
function sortBy(array, key, order = 'asc') {
    return [...array].sort((a, b) => {
        const aVal = a[key];
        const bVal = b[key];

        if (aVal < bVal) {
            return order === 'asc' ? -1 : 1;
        }
        if (aVal > bVal) {
            return order === 'asc' ? 1 : -1;
        }
        return 0;
    });
}

/**
 * Chunk array into smaller arrays
 * @param {array} array - Array to chunk
 * @param {number} size - Chunk size
 * @returns {array} Array of chunks
 */
function chunkArray(array, size) {
    const chunks = [];
    for (let i = 0; i < array.length; i += size) {
        chunks.push(array.slice(i, i + size));
    }
    return chunks;
}

/**
 * Retry function with exponential backoff
 * @param {function} fn - Function to retry
 * @param {object} options - Retry options
 * @returns {Promise} Promise with retry logic
 */
async function retry(fn, options = {}) {
    const {
        maxAttempts = 3,
        initialDelay = 1000,
        maxDelay = 10000,
        backoffMultiplier = 2
    } = options;

    let lastError;

    for (let attempt = 1; attempt <= maxAttempts; attempt++) {
        try {
            return await fn();
        } catch (error) {
            lastError = error;

            if (attempt === maxAttempts) {
                throw lastError;
            }

            const delay = Math.min(
                initialDelay * Math.pow(backoffMultiplier, attempt - 1),
                maxDelay
            );

            await new Promise(resolve => setTimeout(resolve, delay));
        }
    }

    throw lastError;
}

/**
 * Create delay promise
 * @param {number} milliseconds - Delay duration
 * @returns {Promise} Delay promise
 */
function delay(milliseconds) {
    return new Promise(resolve => setTimeout(resolve, milliseconds));
}

/**
 * Check if code is running in development mode
 * @returns {boolean} Is development mode
 */
function isDevelopment() {
    return window.location.hostname === 'localhost' ||
           window.location.hostname === '127.0.0.1' ||
           window.location.protocol === 'file:';
}

/**
 * Safe JSON parse
 * @param {string} json - JSON string to parse
 * @param {any} defaultValue - Default value if parse fails
 * @returns {any} Parsed object or default value
 */
function safeJSONParse(json, defaultValue = null) {
    try {
        return JSON.parse(json);
    } catch (error) {
        return defaultValue;
    }
}

/**
 * Format error message
 * @param {Error|object} error - Error object
 * @returns {string} Formatted error message
 */
function formatErrorMessage(error) {
    if (!error) {
        return 'Unknown error occurred';
    }

    if (typeof error === 'string') {
        return error;
    }

    if (error.message) {
        return error.message;
    }

    if (error.error && error.error.message) {
        return error.error.message;
    }

    return 'An unexpected error occurred';
}

/**
 * Copy text to clipboard
 * @param {string} text - Text to copy
 * @returns {Promise<boolean>} Success status
 */
async function copyToClipboard(text) {
    try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            await navigator.clipboard.writeText(text);
            return true;
        } else {
            // Fallback for older browsers
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            return true;
        }
    } catch (error) {
        console.error('Failed to copy to clipboard:', error);
        return false;
    }
}

/**
 * Download file from data
 * @param {string} data - File data
 * @param {string} filename - Filename
 * @param {string} mimeType - MIME type
 */
function downloadFile(data, filename, mimeType = 'text/plain') {
    const blob = new Blob([data], { type: mimeType });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}

/**
 * Export data to CSV
 * @param {array} data - Data to export
 * @param {string} filename - Filename
 */
function exportToCSV(data, filename = 'export.csv') {
    if (!Array.isArray(data) || data.length === 0) {
        console.warn('No data to export');
        return;
    }

    const headers = Object.keys(data[0]);
    const csvContent = [
        headers.join(','),
        ...data.map(row => headers.map(fieldName => {
            const value = row[fieldName];
            const escaped = String(value || '').replace(/"/g, '""');
            return `"${escaped}"`;
        }).join(','))
    ].join('\n');

    downloadFile(csvContent, filename, 'text/csv');
}