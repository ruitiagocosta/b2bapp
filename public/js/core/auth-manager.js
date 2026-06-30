// ========================================
// AUTH MANAGER - JWT Token & Session Management
// ========================================

class AuthManager {
    constructor(eventBus) {
        this.eventBus = eventBus || window.eventBus;
        this.storageKeys = STORAGE_KEYS;
        this.refreshTimer = null;
        this.sessionCheckTimer = null;
        this.checkSessionOnResume = false;
        this.setupSessionMonitoring();
    }

    /**
     * Login user
     * @param {string} email - User email
     * @param {string} password - User password
     * @returns {Promise<object>} User data
     */
    async login(email, password) {
        try {
            const response = await fetch(`${API_BASE_URL}${API_ENDPOINTS.AUTH.LOGIN}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ email, password })
            });

            if (!response.ok) {
                const error = await response.json();
                throw new Error(error.message || 'Login failed');
            }

            const response_data = await response.json();

            // Backend returns data in a wrapper: { data: { token, user, expires_in }, meta: {...} }
            const data = response_data.data || response_data;

            // Store tokens and user data
            this.setToken(data.token);
            this.setRefreshToken(data.refresh_token || data.token);

            // Calculate and add expires_at to user data
            if (!data.user) {
                console.error('No user data in response!', data);
                throw new Error('Invalid response: missing user data');
            }

            const userDataWithExpiry = { ...data.user };
            if (data.expires_in) {
                userDataWithExpiry.expires_at = Date.now() + (data.expires_in * 1000);
            }
            this.setUserData(userDataWithExpiry);

            // Schedule automatic token refresh
            if (data.expires_in) {
                this.scheduleTokenRefresh(data.expires_in);
            }

            // Emit login event
            this.eventBus.emit('auth:login', data.user);

            return data.user;
        } catch (error) {
            console.error('Login error:', error);
            throw error;
        }
    }

    /**
     * Logout user
     */
    async logout() {
        try {
            // Call logout endpoint
            const token = this.getToken();
            if (token) {
                await fetch(`${API_BASE_URL}${API_ENDPOINTS.AUTH.LOGOUT}`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json'
                    }
                }).catch(error => console.error('Logout API error:', error));
            }
        } catch (error) {
            console.error('Logout error:', error);
        } finally {
            // Clear all auth data
            this.clearAll();

            // Emit logout event
            this.eventBus.emit('auth:logout');

            // Clear timers
            this.clearTimers();
        }
    }

    /**
     * Refresh access token
     * @returns {Promise<string>} New access token
     */
    async refreshToken() {
        try {
            const refreshToken = this.getRefreshToken();

            if (!refreshToken) {
                throw new Error('No refresh token available');
            }

            const response = await fetch(`${API_BASE_URL}${API_ENDPOINTS.AUTH.REFRESH}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ refresh_token: refreshToken })
            });

            if (!response.ok) {
                throw new Error('Token refresh failed');
            }

            const response_data = await response.json();

            // Backend returns data in a wrapper: { data: { token, user, expires_in }, meta: {...} }
            const data = response_data.data || response_data;

            // Update tokens
            this.setToken(data.token);
            if (data.refresh_token) {
                this.setRefreshToken(data.refresh_token);
            }

            // Update user data with new expiration
            const userData = this.getUserData();
            if (userData && data.expires_in) {
                userData.expires_at = Date.now() + (data.expires_in * 1000);
                this.setUserData(userData);
            }

            // Schedule next refresh
            if (data.expires_in) {
                this.scheduleTokenRefresh(data.expires_in);
            }

            // Emit token refresh event
            this.eventBus.emit('auth:token_refreshed', data.token);

            return data.token;
        } catch (error) {
            console.error('Token refresh error:', error);
            this.clearAll();
            this.eventBus.emit('auth:session_expired');
            throw error;
        }
    }

    /**
     * Verify session
     * @returns {Promise<boolean>} Is session valid
     */
    async verifySession() {
        try {
            const token = this.getToken();
            if (!token) {
                return false;
            }

            const response = await fetch(`${API_BASE_URL}${API_ENDPOINTS.AUTH.VERIFY}`, {
                method: 'GET',
                headers: {
                    'Authorization': `Bearer ${token}`
                }
            });

            if (!response.ok) {
                throw new Error('Session verification failed');
            }

            return true;
        } catch (error) {
            console.error('Session verification error:', error);
            this.clearAll();
            return false;
        }
    }

    /**
     * Check if user is authenticated
     * @returns {boolean} Is authenticated
     */
    isAuthenticated() {
        const token = this.getToken();
        const expiresAt = localStorage.getItem(this.storageKeys.EXPIRES_AT);

        if (!token || !expiresAt) {
            return false;
        }

        // Check if token is expired
        const expirationTime = parseInt(expiresAt);
        if (Date.now() >= expirationTime) {
            this.clearAll();
            return false;
        }

        return true;
    }

    /**
     * Get access token
     * @returns {string|null} Access token
     */
    getToken() {
        return localStorage.getItem(this.storageKeys.TOKEN);
    }

    /**
     * Set access token
     * @param {string} token - Access token
     */
    setToken(token) {
        localStorage.setItem(this.storageKeys.TOKEN, token);
    }

    /**
     * Get refresh token
     * @returns {string|null} Refresh token
     */
    getRefreshToken() {
        return localStorage.getItem(this.storageKeys.REFRESH_TOKEN);
    }

    /**
     * Set refresh token
     * @param {string} token - Refresh token
     */
    setRefreshToken(token) {
        localStorage.setItem(this.storageKeys.REFRESH_TOKEN, token);
    }

    /**
     * Get user data
     * @returns {object|null} User data
     */
    getUserData() {
        const userData = localStorage.getItem(this.storageKeys.USER_DATA);
        if (!userData || userData === 'undefined' || userData === 'null') {
            return null;
        }
        try {
            return JSON.parse(userData);
        } catch (error) {
            console.error('Error parsing user data from localStorage:', error, 'Value:', userData);
            return null;
        }
    }

    /**
     * Set user data
     * @param {object} userData - User data
     */
    setUserData(userData) {
        if (!userData) {
            console.error('setUserData called with undefined or null!');
            return;
        }

        localStorage.setItem(this.storageKeys.USER_DATA, JSON.stringify(userData));

        // Set token expiration
        if (userData.expires_at) {
            localStorage.setItem(this.storageKeys.EXPIRES_AT, userData.expires_at);
        }
    }

    /**
     * Get user role
     * @returns {string|null} User role
     */
    getUserRole() {
        const userData = this.getUserData();
        return userData ? userData.role : null;
    }

    /**
     * Get customer ID (for customer users)
     * @returns {number|null} Customer ID
     */
    getCustomerId() {
        const userData = this.getUserData();
        return userData ? userData.customer_id : null;
    }

    /**
     * Check if user has specific role
     * @param {string} role - Role to check
     * @returns {boolean} Has role
     */
    hasRole(role) {
        return this.getUserRole() === role;
    }

    /**
     * Check if user is admin
     * @returns {boolean} Is admin
     */
    isAdmin() {
        return this.hasRole(USER_ROLES.ADMIN);
    }

    /**
     * Check if user is customer
     * @returns {boolean} Is customer
     */
    isCustomer() {
        return this.hasRole(USER_ROLES.CUSTOMER);
    }

    /**
     * Check if user has permission
     * @param {string} permission - Permission to check
     * @returns {boolean} Has permission
     */
    hasPermission(permission) {
        const userData = this.getUserData();
        if (!userData) {
            return false;
        }

        // Admins have all permissions
        if (userData.role === USER_ROLES.ADMIN) {
            return true;
        }

        // Check specific permissions for customers
        return userData.permissions && userData.permissions.includes(permission);
    }

    /**
     * Schedule automatic token refresh
     * @param {number} expiresIn - Seconds until expiration
     */
    scheduleTokenRefresh(expiresIn) {
        // Clear existing timer
        if (this.refreshTimer) {
            clearTimeout(this.refreshTimer);
        }

        // Refresh 5 minutes before expiration
        const refreshTime = Math.max((expiresIn - 300) * 1000, 0);

        this.refreshTimer = setTimeout(async () => {
            try {
                await this.refreshToken();
            } catch (error) {
                console.error('Automatic token refresh failed:', error);
            }
        }, refreshTime);
    }

    /**
     * Setup session monitoring
     */
    setupSessionMonitoring() {
        // Monitor tab visibility
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.checkSessionOnResume = true;
            } else if (this.checkSessionOnResume) {
                this.verifySession();
                this.checkSessionOnResume = false;
            }
        });

        // Monitor token expiry every minute
        this.sessionCheckTimer = setInterval(() => {
            if (!this.isAuthenticated()) {
                this.eventBus.emit('auth:session_expired');
            }
        }, 60000);
    }

    /**
     * Clear all auth data
     */
    clearAll() {
        Object.values(this.storageKeys).forEach(key => {
            localStorage.removeItem(key);
        });
    }

    /**
     * Clear timers
     */
    clearTimers() {
        if (this.refreshTimer) {
            clearTimeout(this.refreshTimer);
            this.refreshTimer = null;
        }

        if (this.sessionCheckTimer) {
            clearInterval(this.sessionCheckTimer);
            this.sessionCheckTimer = null;
        }
    }

    /**
     * Cleanup
     */
    destroy() {
        this.clearTimers();
        this.clearAll();
    }
}