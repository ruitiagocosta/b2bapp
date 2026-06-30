// ========================================
// STATE MANAGER - Lightweight Reactive State
// ========================================

const MAX_STATE_SIZE = 30 * 1024; // 30KB limit

class StateManager {
    constructor() {
        this.state = {};
        this.listeners = {};
        this.stateSize = 0;
    }

    /**
     * Get state value
     * @param {string} path - State path (e.g., 'user.name')
     * @param {any} defaultValue - Default value if not found
     * @returns {any} State value
     */
    get(path, defaultValue = undefined) {
        const keys = path.split('.');
        let value = this.state;

        for (const key of keys) {
            if (value === null || value === undefined) {
                return defaultValue;
            }
            value = value[key];
        }

        return value !== undefined ? value : defaultValue;
    }

    /**
     * Set state value
     * @param {string} path - State path
     * @param {any} value - Value to set
     * @param {boolean} notify - Whether to notify listeners (default: true)
     */
    set(path, value, notify = true) {
        const keys = path.split('.');
        const lastKey = keys.pop();
        const target = keys.reduce((current, key) => {
            if (!current[key] || typeof current[key] !== 'object') {
                current[key] = {};
            }
            return current[key];
        }, this.state);

        const oldValue = target[lastKey];
        target[lastKey] = value;

        // Calculate state size
        this.calculateSize();

        // Notify listeners if value changed
        if (notify && oldValue !== value) {
            this.notify(path, value, oldValue);
        }
    }

    /**
     * Delete state value
     * @param {string} path - State path
     * @param {boolean} notify - Whether to notify listeners
     */
    delete(path, notify = true) {
        const keys = path.split('.');
        const lastKey = keys.pop();
        const target = keys.reduce((current, key) => {
            if (!current[key] || typeof current[key] !== 'object') {
                return null;
            }
            return current[key];
        }, this.state);

        if (target && target.hasOwnProperty(lastKey)) {
            const oldValue = target[lastKey];
            delete target[lastKey];

            this.calculateSize();

            if (notify) {
                this.notify(path, undefined, oldValue);
            }
        }
    }

    /**
     * Subscribe to state changes
     * @param {string} path - State path to watch
     * @param {function} callback - Callback function
     * @returns {function} Unsubscribe function
     */
    subscribe(path, callback) {
        if (!this.listeners[path]) {
            this.listeners[path] = [];
        }

        this.listeners[path].push(callback);

        // Return unsubscribe function
        return () => this.unsubscribe(path, callback);
    }

    /**
     * Unsubscribe from state changes
     * @param {string} path - State path
     * @param {function} callback - Callback to remove
     */
    unsubscribe(path, callback) {
        if (!this.listeners[path]) {
            return;
        }

        this.listeners[path] = this.listeners[path].filter(cb => cb !== callback);
    }

    /**
     * Notify listeners of state change
     * @param {string} path - State path
     * @param {any} newValue - New value
     * @param {any} oldValue - Old value
     */
    notify(path, newValue, oldValue) {
        // Notify exact path listeners
        if (this.listeners[path]) {
            this.listeners[path].forEach(callback => {
                try {
                    callback(newValue, oldValue, path);
                } catch (error) {
                    console.error(`Error in state listener for "${path}":`, error);
                }
            });
        }

        // Notify parent path listeners
        const pathParts = path.split('.');
        for (let i = pathParts.length - 1; i > 0; i--) {
            const parentPath = pathParts.slice(0, i).join('.');
            if (this.listeners[parentPath]) {
                this.listeners[parentPath].forEach(callback => {
                    try {
                        callback(this.get(parentPath), this.get(parentPath), parentPath);
                    } catch (error) {
                        console.error(`Error in state listener for "${parentPath}":`, error);
                    }
                });
            }
        }
    }

    /**
     * Batch multiple state updates
     * @param {object} updates - Object of path-value pairs
     */
    batch(updates) {
        Object.keys(updates).forEach(path => {
            this.set(path, updates[path], false);
        });

        // Notify all updates at once
        Object.keys(updates).forEach(path => {
            this.notify(path, updates[path], this.get(path));
        });
    }

    /**
     * Get entire state
     * @returns {object} Complete state
     */
    getAll() {
        return { ...this.state };
    }

    /**
     * Reset state
     * @param {object} newState - New state object
     */
    reset(newState = {}) {
        const oldState = { ...this.state };
        this.state = newState;
        this.calculateSize();

        // Notify all listeners of reset
        Object.keys(this.listeners).forEach(path => {
            this.notify(path, this.get(path), oldState);
        });
    }

    /**
     * Calculate current state size
     */
    calculateSize() {
        try {
            this.stateSize = JSON.stringify(this.state).length;
        } catch (error) {
            console.error('Error calculating state size:', error);
            this.stateSize = 0;
        }

        // Warn if approaching limit
        if (this.stateSize > MAX_STATE_SIZE * 0.9) {
            console.warn(`State size (${this.stateSize} bytes) approaching 90% of limit (${MAX_STATE_SIZE} bytes)`);
        }
    }

    /**
     * Check if state is within size limit
     * @returns {boolean} Is within limit
     */
    isWithinLimit() {
        return this.stateSize < MAX_STATE_SIZE;
    }

    /**
     * Get current state size
     * @returns {number} State size in bytes
     */
    getSize() {
        return this.stateSize;
    }

    /**
     * Get state size as percentage of limit
     * @returns {number} Percentage used
     */
    getSizePercentage() {
        return (this.stateSize / MAX_STATE_SIZE) * 100;
    }

    /**
     * Clear all state and listeners
     */
    clear() {
        this.state = {};
        this.listeners = {};
        this.stateSize = 0;
    }

    /**
     * Clear specific path listeners
     * @param {string} path - State path
     */
    clearListeners(path) {
        if (this.listeners[path]) {
            this.listeners[path] = [];
        }
    }

    /**
     * Get listener count for path
     * @param {string} path - State path
     * @returns {number} Listener count
     */
    getListenerCount(path) {
        return this.listeners[path] ? this.listeners[path].length : 0;
    }
}