// ========================================
// EVENT BUS - Component Communication
// ========================================

class EventBus {
    constructor() {
        this.events = {};
    }

    /**
     * Subscribe to event
     * @param {string} event - Event name
     * @param {function} callback - Event handler
     * @returns {function} Unsubscribe function
     */
    on(event, callback) {
        if (!this.events[event]) {
            this.events[event] = [];
        }

        this.events[event].push(callback);

        // Return unsubscribe function
        return () => this.off(event, callback);
    }

    /**
     * Subscribe to event (one-time)
     * @param {string} event - Event name
     * @param {function} callback - Event handler
     * @returns {function} Unsubscribe function
     */
    once(event, callback) {
        const onceCallback = (...args) => {
            callback(...args);
            this.off(event, onceCallback);
        };

        return this.on(event, onceCallback);
    }

    /**
     * Unsubscribe from event
     * @param {string} event - Event name
     * @param {function} callback - Event handler to remove
     */
    off(event, callback) {
        if (!this.events[event]) {
            return;
        }

        this.events[event] = this.events[event].filter(cb => cb !== callback);
    }

    /**
     * Emit event
     * @param {string} event - Event name
     * @param {...any} args - Event arguments
     */
    emit(event, ...args) {
        if (!this.events[event]) {
            return;
        }

        this.events[event].forEach(callback => {
            try {
                callback(...args);
            } catch (error) {
                console.error(`Error in event handler for "${event}":`, error);
            }
        });
    }

    /**
     * Clear all event listeners
     */
    clear() {
        this.events = {};
    }

    /**
     * Clear event listeners for specific event
     * @param {string} event - Event name
     */
    clearEvent(event) {
        if (this.events[event]) {
            this.events[event] = [];
        }
    }

    /**
     * Get event listener count
     * @param {string} event - Event name
     * @returns {number} Listener count
     */
    listenerCount(event) {
        return this.events[event] ? this.events[event].length : 0;
    }

    /**
     * Check if event has listeners
     * @param {string} event - Event name
     * @returns {boolean} Has listeners
     */
    hasListeners(event) {
        return this.listenerCount(event) > 0;
    }
}

// Create global event bus instance
if (typeof window !== 'undefined') {
    window.eventBus = new EventBus();
}