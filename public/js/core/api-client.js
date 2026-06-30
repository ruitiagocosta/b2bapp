// ========================================
// API CLIENT - AJAX Wrapper with Retry Logic
// ========================================

class ApiClient {
    constructor(eventBus, authManager) {
        this.eventBus = eventBus || window.eventBus;
        this.authManager = authManager;
        this.baseUrl = API_BASE_URL;
        this.cache = new Map();
        this.requestQueue = new Map(); // For request deduplication
    }

    /**
     * Initialize API client
     */
    init() {
        // Setup auth token in requests
        if (this.authManager) {
            this.authManager.eventBus.on('auth:token_refreshed', (newToken) => {
                this.setToken(newToken);
            });
        }
    }

    /**
     * Set auth token for requests
     * @param {string} token - Auth token
     */
    setToken(token) {
        this.authToken = token;
    }

    /**
     * Get request headers
     * @returns {object} Headers object
     */
    getHeaders() {
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        };

        // Add auth token if available
        const token = this.authToken || (this.authManager ? this.authManager.getToken() : null);
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }

        return headers;
    }

    /**
     * Make API request
     * @param {string} method - HTTP method
     * @param {string} endpoint - API endpoint
     * @param {object} data - Request data
     * @param {object} options - Request options
     * @returns {Promise<object>} Response data
     */
    async request(method, endpoint, data = {}, options = {}) {
        const config = {
            method,
            headers: this.getHeaders(),
            ...options
        };

        // Add body for non-GET requests
        if (method !== 'GET' && data) {
            config.body = JSON.stringify(data);
        }

        // Add query parameters for GET requests
        let url = this.baseUrl + endpoint;
        if (method === 'GET' && Object.keys(data).length > 0) {
            url += '?' + toQueryString(data);
        }

        // Retry logic with exponential backoff
        return this.retryWrapper(async () => {
            try {
                const response = await fetch(url, config);

                if (!response.ok) {
                    throw await this.handleHttpError(response, method, endpoint, data);
                }

                return response.json();
            } catch (error) {
                throw this.handleNetworkError(error);
            }
        }, options.maxRetries || RETRY_CONFIG.MAX_ATTEMPTS);
    }

    /**
     * Retry wrapper with exponential backoff
     * @param {function} fn - Function to retry
     * @param {number} maxRetries - Maximum retry attempts
     * @returns {Promise<any>} Result
     */
    async retryWrapper(fn, maxRetries) {
        let lastError;

        for (let attempt = 1; attempt <= maxRetries; attempt++) {
            try {
                return await fn();
            } catch (error) {
                lastError = error;

                // Don't retry client errors (4xx)
                if (error.status >= 400 && error.status < 500) {
                    throw error;
                }

                // Don't retry if this is the last attempt
                if (attempt >= maxRetries) {
                    throw error;
                }

                // Calculate delay with exponential backoff
                const retryDelay = Math.min(
                    RETRY_CONFIG.INITIAL_DELAY * Math.pow(RETRY_CONFIG.BACKOFF_MULTIPLIER, attempt - 1),
                    RETRY_CONFIG.MAX_DELAY
                );

                // Show retry notification
                this.showRetryNotification(attempt, maxRetries);

                // Wait before retry
                await new Promise(resolve => setTimeout(resolve, retryDelay));
            }
        }

        throw lastError;
    }

    /**
     * Handle HTTP errors
     * @param {Response} response - Fetch response object
     * @param {string} method - HTTP method
     * @param {string} endpoint - API endpoint
     * @param {object} data - Request data
     * @returns {Error} Error object
     */
    async handleHttpError(response, method, endpoint, data) {
        const error = {
            status: response.status,
            message: response.statusText,
            type: ERROR_TYPES.SERVER
        };

        try {
            const errorData = await response.json();
            error.message = errorData.message || response.statusText;
            error.errors = errorData.errors;
        } catch (e) {
            error.message = response.statusText;
        }

        switch (response.status) {
            case 401:
                error.type = ERROR_TYPES.AUTH;
                // Try to refresh token and retry
                if (this.authManager) {
                    try {
                        await this.authManager.refreshToken();
                        // Retry original request
                        return this.request(method, endpoint, data);
                    } catch (refreshError) {
                        error.message = 'Session expired. Please login again.';
                        this.eventBus.emit('auth:session_expired');
                    }
                }
                break;

            case 403:
                error.type = ERROR_TYPES.PERMISSION;
                error.message = 'You do not have permission to perform this action';
                break;

            case 404:
                error.message = 'The requested resource was not found';
                break;

            case 422:
                error.type = ERROR_TYPES.VALIDATION;
                error.message = 'Validation failed';
                break;

            case 429:
                error.message = 'Too many requests. Please try again later';
                break;

            case 500:
            case 502:
            case 503:
            case 504:
                error.type = ERROR_TYPES.SERVER;
                error.message = 'Server error. Please try again later';
                break;
        }

        return error;
    }

    /**
     * Handle network errors
     * @param {Error} error - Network error
     * @returns {Error} Formatted error
     */
    handleNetworkError(error) {
        if (error.name === 'TypeError' && error.message.includes('fetch')) {
            return {
                type: ERROR_TYPES.NETWORK,
                message: 'Network connection lost. Please check your internet connection.',
                retry: true
            };
        }

        if (error.name === 'AbortError') {
            return {
                type: ERROR_TYPES.TIMEOUT,
                message: 'Request timeout. Please try again.',
                retry: true
            };
        }

        return error;
    }

    /**
     * Show retry notification
     * @param {number} attempt - Current attempt
     * @param {number} maxAttempts - Maximum attempts
     */
    showRetryNotification(attempt, maxAttempts) {
        this.eventBus.emit('notification:show', {
            type: 'warning',
            message: `Retrying request... (${attempt}/${maxAttempts})`,
            duration: 2000
        });
    }

    /**
     * GET request
     * @param {string} endpoint - API endpoint
     * @param {object} params - Query parameters
     * @param {object} options - Request options
     * @returns {Promise<object>} Response data
     */
    async get(endpoint, params = {}, options = {}) {
        const cacheKey = options.cache ? this.getCacheKey('GET', endpoint, params) : null;

        // Check cache if enabled
        if (cacheKey && this.cache.has(cacheKey)) {
            const cached = this.cache.get(cacheKey);
            if (Date.now() - cached.timestamp < (options.cacheDuration || CACHE_DURATION.SHORT * 1000)) {
                return cached.data;
            }
        }

        const response = await this.request('GET', endpoint, params, options);

        // Cache response if enabled
        if (cacheKey) {
            this.cache.set(cacheKey, {
                data: response,
                timestamp: Date.now()
            });
        }

        return response;
    }

    /**
     * POST request
     * @param {string} endpoint - API endpoint
     * @param {object} data - Request data
     * @param {object} options - Request options
     * @returns {Promise<object>} Response data
     */
    async post(endpoint, data = {}, options = {}) {
        return this.request('POST', endpoint, data, options);
    }

    /**
     * PUT request
     * @param {string} endpoint - API endpoint
     * @param {object} data - Request data
     * @param {object} options - Request options
     * @returns {Promise<object>} Response data
     */
    async put(endpoint, data = {}, options = {}) {
        return this.request('PUT', endpoint, data, options);
    }

    /**
     * PATCH request
     * @param {string} endpoint - API endpoint
     * @param {object} data - Request data
     * @param {object} options - Request options
     * @returns {Promise<object>} Response data
     */
    async patch(endpoint, data = {}, options = {}) {
        return this.request('PATCH', endpoint, data, options);
    }

    /**
     * DELETE request
     * @param {string} endpoint - API endpoint
     * @param {object} options - Request options
     * @returns {Promise<object>} Response data
     */
    async delete(endpoint, options = {}) {
        return this.request('DELETE', endpoint, {}, options);
    }

    /**
     * Get cache key
     * @param {string} method - HTTP method
     * @param {string} endpoint - API endpoint
     * @param {object} params - Request parameters
     * @returns {string} Cache key
     */
    getCacheKey(method, endpoint, params) {
        return `${method}:${endpoint}:${JSON.stringify(params)}`;
    }

    /**
     * Clear cache
     * @param {string} pattern - Cache key pattern (optional)
     */
    clearCache(pattern) {
        if (pattern) {
            for (const key of this.cache.keys()) {
                if (key.includes(pattern)) {
                    this.cache.delete(key);
                }
            }
        } else {
            this.cache.clear();
        }
    }

    /**
     * Get cached response
     * @param {string} key - Cache key
     * @returns {any|null} Cached data
     */
    getCached(key) {
        const cached = this.cache.get(key);
        if (cached && Date.now() - cached.timestamp < CACHE_DURATION.SHORT * 1000) {
            return cached.data;
        }
        return null;
    }

    /**
     * Set cache
     * @param {string} key - Cache key
     * @param {any} data - Data to cache
     */
    setCached(key, data) {
        this.cache.set(key, {
            data,
            timestamp: Date.now()
        });
    }
}