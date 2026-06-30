// ========================================
// NOTIFICATION MANAGER - Toast Messages & Alerts
// ========================================

class NotificationManager {
    constructor(eventBus) {
        this.eventBus = eventBus || window.eventBus;
        this.container = null;
        this.notifications = [];
        this.notificationCounter = 0;

        this.init();
    }

    /**
     * Initialize notification system
     */
    init() {
        // Create container if it doesn't exist
        this.container = document.getElementById('notification-container');
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.id = 'notification-container';
            document.body.appendChild(this.container);
        }

        // Listen for notification events
        this.eventBus.on('notification:show', (options) => {
            this.show(options);
        });

        this.eventBus.on('notification:hide', (notificationId) => {
            this.hide(notificationId);
        });

        console.log('Notification Manager initialized');
    }

    /**
     * Show notification
     * @param {object} options - Notification options
     */
    show(options) {
        const notification = this.createNotification(options);
        this.addNotification(notification);
    }

    /**
     * Show success notification
     * @param {string} message - Success message
     * @param {object} options - Additional options
     */
    success(message, options = {}) {
        this.show({
            type: NOTIFICATION_TYPES.SUCCESS,
            message,
            ...options
        });
    }

    /**
     * Show error notification
     * @param {string} message - Error message
     * @param {object} options - Additional options
     */
    error(message, options = {}) {
        this.show({
            type: NOTIFICATION_TYPES.ERROR,
            message,
            persistent: true,
            ...options
        });
    }

    /**
     * Show warning notification
     * @param {string} message - Warning message
     * @param {object} options - Additional options
     */
    warning(message, options = {}) {
        this.show({
            type: NOTIFICATION_TYPES.WARNING,
            message,
            ...options
        });
    }

    /**
     * Show info notification
     * @param {string} message - Info message
     * @param {object} options - Additional options
     */
    info(message, options = {}) {
        this.show({
            type: NOTIFICATION_TYPES.INFO,
            message,
            ...options
        });
    }

    /**
     * Create notification element
     * @param {object} options - Notification options
     * @returns {object} Notification object
     */
    createNotification(options) {
        const id = `notification-${++this.notificationCounter}`;
        const {
            type = NOTIFICATION_TYPES.INFO,
            title = null,
            message = '',
            duration = 5000,
            persistent = false,
            actions = [],
            onClose = null
        } = options;

        const notification = {
            id,
            type,
            title,
            message,
            duration,
            persistent,
            actions,
            onClose,
            element: null,
            timer: null,
            createdAt: Date.now()
        };

        // Create notification element
        notification.element = this.createNotificationElement(notification);

        return notification;
    }

    /**
     * Create notification DOM element
     * @param {object} notification - Notification object
     * @returns {HTMLElement} Notification element
     */
    createNotificationElement(notification) {
        const element = document.createElement('div');
        element.className = `notification ${notification.type}`;
        element.id = notification.id;
        element.innerHTML = this.getNotificationHTML(notification);

        // Add event listeners
        const closeBtn = element.querySelector('.notification-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                this.hide(notification.id);
            });
        }

        // Add action button listeners
        const actionButtons = element.querySelectorAll('.notification-action-btn');
        actionButtons.forEach((btn, index) => {
            btn.addEventListener('click', () => {
                if (notification.actions[index] && notification.actions[index].action) {
                    notification.actions[index].action();
                }
            });
        });

        return element;
    }

    /**
     * Get notification HTML
     * @param {object} notification - Notification object
     * @returns {string} HTML string
     */
    getNotificationHTML(notification) {
        const { title, message, actions } = notification;

        let html = `
            <button class="notification-close" aria-label="Close notification">&times;</button>
            <div class="notification-content">
        `;

        if (title) {
            html += `<div class="notification-title">${this.escapeHTML(title)}</div>`;
        }

        html += `<div class="notification-message">${this.escapeHTML(message)}</div>`;

        // Add actions if provided
        if (actions && actions.length > 0) {
            html += '<div class="notification-actions">';
            actions.forEach(action => {
                html += `<button class="btn-sm btn-secondary notification-action-btn">${this.escapeHTML(action.text)}</button>`;
            });
            html += '</div>';
        }

        html += '</div>';

        return html;
    }

    /**
     * Add notification to container
     * @param {object} notification - Notification object
     */
    addNotification(notification) {
        // Add to notifications array
        this.notifications.push(notification);

        // Append to DOM
        this.container.appendChild(notification.element);

        // Auto-hide if not persistent
        if (!notification.persistent) {
            notification.timer = setTimeout(() => {
                this.hide(notification.id);
            }, notification.duration);
        }

        // Emit notification shown event
        this.eventBus.emit('notification:shown', notification);
    }

    /**
     * Hide notification
     * @param {string} notificationId - Notification ID
     */
    hide(notificationId) {
        const index = this.notifications.findIndex(n => n.id === notificationId);
        if (index === -1) {
            return;
        }

        const notification = this.notifications[index];

        // Clear timer if exists
        if (notification.timer) {
            clearTimeout(notification.timer);
        }

        // Add removing class for animation
        notification.element.classList.add('removing');

        // Remove from DOM after animation
        setTimeout(() => {
            if (notification.element.parentNode) {
                notification.element.parentNode.removeChild(notification.element);
            }

            // Call onClose callback
            if (notification.onClose && typeof notification.onClose === 'function') {
                notification.onClose();
            }

            // Remove from array
            this.notifications.splice(index, 1);

            // Emit notification hidden event
            this.eventBus.emit('notification:hidden', notification);
        }, 300);
    }

    /**
     * Hide all notifications
     */
    hideAll() {
        // Copy array to avoid issues while iterating
        const notifications = [...this.notifications];
        notifications.forEach(notification => {
            this.hide(notification.id);
        });
    }

    /**
     * Hide notifications by type
     * @param {string} type - Notification type
     */
    hideByType(type) {
        const notifications = this.notifications.filter(n => n.type === type);
        notifications.forEach(notification => {
            this.hide(notification.id);
        });
    }

    /**
     * Get notification by ID
     * @param {string} notificationId - Notification ID
     * @returns {object|null} Notification object
     */
    getNotification(notificationId) {
        return this.notifications.find(n => n.id === notificationId) || null;
    }

    /**
     * Get active notifications count
     * @returns {number} Notifications count
     */
    getCount() {
        return this.notifications.length;
    }

    /**
     * Get notifications by type
     * @param {string} type - Notification type
     * @returns {array} Notifications array
     */
    getByType(type) {
        return this.notifications.filter(n => n.type === type);
    }

    /**
     * Escape HTML to prevent XSS
     * @param {string} text - Text to escape
     * @returns {string} Escaped text
     */
    escapeHTML(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Show progress notification
     * @param {string} message - Progress message
     * @param {number} progress - Progress percentage (0-100)
     * @returns {object} Notification object for updates
     */
    showProgress(message, progress = 0) {
        const notification = this.createNotification({
            type: NOTIFICATION_TYPES.INFO,
            message: `${message} (${progress}%)`,
            persistent: true
        });

        // Add progress bar
        const progressBar = document.createElement('div');
        progressBar.className = 'notification-progress';
        const progressFill = document.createElement('div');
        progressFill.className = 'notification-progress-fill';
        progressFill.style.width = `${progress}%`;
        progressBar.appendChild(progressFill);

        notification.element.appendChild(progressBar);
        this.addNotification(notification);

        return {
            update: (newProgress) => {
                const fill = notification.element.querySelector('.notification-progress-fill');
                const msg = notification.element.querySelector('.notification-message');
                if (fill) fill.style.width = `${newProgress}%`;
                if (msg) msg.textContent = `${message} (${newProgress}%)`;

                if (newProgress >= 100) {
                    setTimeout(() => this.hide(notification.id), 1000);
                }
            },
            complete: () => {
                this.update(100);
            },
            notification
        };
    }

    /**
     * Cleanup
     */
    destroy() {
        this.hideAll();
        this.notifications = [];
        this.eventBus = null;
        this.container = null;
    }
}

// Create global notification manager instance
if (typeof window !== 'undefined') {
    window.notificationManager = new NotificationManager(window.eventBus);
}