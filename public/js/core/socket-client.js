// ========================================
// SOCKET CLIENT - Socket.io Real-time Communication
// ========================================

class SocketClient {
    constructor(eventBus, authManager) {
        this.eventBus = eventBus || window.eventBus;
        this.authManager = authManager;
        this.socket = null;
        this.connected = false;
        this.connectionAttempts = 0;
        this.resubscriptionCallbacks = [];
    }

    /**
     * Connect to Socket.io server
     * @param {string} token - Auth token
     */
    connect(token) {
        if (this.socket && this.connected) {
            console.warn('Socket already connected');
            return;
        }

        try {
            this.socket = io(SOCKET_URL, {
                auth: { token },
                reconnection: SOCKET_CONFIG.RECONNECTION,
                reconnectionDelay: SOCKET_CONFIG.RECONNECTION_DELAY,
                reconnectionAttempts: SOCKET_CONFIG.RECONNECTION_ATTEMPTS,
                timeout: SOCKET_CONFIG.TIMEOUT
            });

            this.setupEventHandlers();
            this.setupRoomHandlers();

        } catch (error) {
            console.error('Socket connection error:', error);
            this.handleConnectionError(error);
        }
    }

    /**
     * Setup Socket.io event handlers
     */
    setupEventHandlers() {
        // Connection events
        this.socket.on('connect', () => {
            this.connected = true;
            this.connectionAttempts = 0;
            console.log('Connected to Socket.io server');

            // Join appropriate rooms
            this.joinRooms();

            // Emit connection event
            this.eventBus.emit('socket:connected');
        });

        this.socket.on('disconnect', (reason) => {
            this.connected = false;
            console.log('Disconnected from Socket.io server:', reason);
            this.handleDisconnect(reason);
            this.eventBus.emit('socket:disconnected', reason);
        });

        this.socket.on('connect_error', (error) => {
            this.handleConnectionError(error);
            this.eventBus.emit('socket:error', error);
        });

        this.socket.on('reconnect', (attemptNumber) => {
            this.connected = true;
            this.connectionAttempts = 0;
            console.log('Reconnected to Socket.io server after', attemptNumber, 'attempts');

            // Re-subscribe to rooms and events
            this.resubscribeToChannels();

            this.eventBus.emit('socket:reconnected', attemptNumber);
        });

        this.socket.on('reconnect_attempt', (attemptNumber) => {
            this.connectionAttempts = attemptNumber;
            this.showReconnectingNotification(attemptNumber);
        });

        this.socket.on('reconnect_failed', () => {
            this.showPermanentConnectionError();
            this.eventBus.emit('socket:reconnect_failed');
        });

        // Application events
        this.setupApplicationEvents();
    }

    /**
     * Setup application-specific event handlers
     */
    setupApplicationEvents() {
        // Order events
        this.socket.on(SOCKET_EVENTS.ORDER_CREATED, (data) => {
            this.eventBus.emit(SOCKET_EVENTS.ORDER_CREATED, data);
            this.handleOrderCreated(data);
        });

        this.socket.on(SOCKET_EVENTS.ORDER_UPDATED, (data) => {
            this.eventBus.emit(SOCKET_EVENTS.ORDER_UPDATED, data);
        });

        this.socket.on(SOCKET_EVENTS.ORDER_STATUS_CHANGED, (data) => {
            this.eventBus.emit(SOCKET_EVENTS.ORDER_STATUS_CHANGED, data);
            this.handleOrderStatusChanged(data);
        });

        // Product events
        this.socket.on(SOCKET_EVENTS.PRODUCT_CREATED, (data) => {
            this.eventBus.emit(SOCKET_EVENTS.PRODUCT_CREATED, data);
        });

        this.socket.on(SOCKET_EVENTS.PRODUCT_UPDATED, (data) => {
            this.eventBus.emit(SOCKET_EVENTS.PRODUCT_UPDATED, data);
        });

        this.socket.on(SOCKET_EVENTS.PRODUCT_DELETED, (data) => {
            this.eventBus.emit(SOCKET_EVENTS.PRODUCT_DELETED, data);
        });

        this.socket.on(SOCKET_EVENTS.STOCK_UPDATED, (data) => {
            this.eventBus.emit(SOCKET_EVENTS.STOCK_UPDATED, data);
            this.handleStockUpdated(data);
        });

        // Price events
        this.socket.on(SOCKET_EVENTS.PRICE_CHANGED, (data) => {
            // Only process if relevant to current customer
            const userData = this.authManager?.getUserData();
            if (userData && (userData.role === USER_ROLES.ADMIN ||
                           data.customer_id === userData.customer_id)) {
                this.eventBus.emit(SOCKET_EVENTS.PRICE_CHANGED, data);
            }
        });

        // Customer events
        this.socket.on(SOCKET_EVENTS.CUSTOMER_CREATED, (data) => {
            this.eventBus.emit(SOCKET_EVENTS.CUSTOMER_CREATED, data);
        });

        this.socket.on(SOCKET_EVENTS.CUSTOMER_UPDATED, (data) => {
            this.eventBus.emit(SOCKET_EVENTS.CUSTOMER_UPDATED, data);
        });

        this.socket.on(SOCKET_EVENTS.CUSTOMER_DELETED, (data) => {
            this.eventBus.emit(SOCKET_EVENTS.CUSTOMER_DELETED, data);
        });
    }

    /**
     * Setup room handlers
     */
    setupRoomHandlers() {
        // Room join/leave acknowledgments
        this.socket.on('room_joined', (data) => {
            console.log('Joined room:', data.room);
            this.eventBus.emit('socket:room_joined', data);
        });

        this.socket.on('room_left', (data) => {
            console.log('Left room:', data.room);
            this.eventBus.emit('socket:room_left', data);
        });
    }

    /**
     * Join appropriate rooms based on user role
     */
    joinRooms() {
        if (!this.authManager || !this.authManager.isAuthenticated()) {
            return;
        }

        const userData = this.authManager.getUserData();

        if (userData.role === USER_ROLES.CUSTOMER) {
            // Customer joins their personal room
            const customerId = this.authManager.getCustomerId();
            if (customerId) {
                this.socket.emit(SOCKET_EVENTS.JOIN_CUSTOMER, customerId);
            }
        } else if (userData.role === USER_ROLES.ADMIN) {
            // Admin joins admin room for all updates
            this.socket.emit(SOCKET_EVENTS.JOIN_ADMIN);
        }
    }

    /**
     * Resubscribe to channels after reconnection
     */
    resubscribeToChannels() {
        // Re-join rooms
        this.joinRooms();

        // Execute resubscription callbacks
        this.resubscriptionCallbacks.forEach(callback => {
            try {
                callback();
            } catch (error) {
                console.error('Resubscription callback error:', error);
            }
        });
    }

    /**
     * Register resubscription callback
     * @param {function} callback - Callback function
     */
    onResubscribe(callback) {
        if (typeof callback === 'function') {
            this.resubscriptionCallbacks.push(callback);
        }
    }

    /**
     * Handle order created event
     * @param {object} data - Order data
     */
    handleOrderCreated(data) {
        this.showNotification({
            type: 'success',
            title: 'New Order Created',
            message: `Order ${data.order_number} has been created`
        });
    }

    /**
     * Handle order status changed event
     * @param {object} data - Order status data
     */
    handleOrderStatusChanged(data) {
        this.showNotification({
            type: 'info',
            title: 'Order Status Changed',
            message: `Order ${data.order_number} status changed to ${data.new_status}`
        });
    }

    /**
     * Handle stock updated event
     * @param {object} data - Stock update data
     */
    handleStockUpdated(data) {
        this.showNotification({
            type: 'warning',
            title: 'Stock Updated',
            message: `Product ${data.product_name} stock is now ${data.quantity}`
        });
    }

    /**
     * Handle connection error
     * @param {Error} error - Connection error
     */
    handleConnectionError(error) {
        this.connectionAttempts = (this.connectionAttempts || 0) + 1;

        if (this.connectionAttempts < SOCKET_CONFIG.RECONNECTION_ATTEMPTS) {
            this.showReconnectingNotification(this.connectionAttempts);
        } else {
            this.showPermanentConnectionError();
        }
    }

    /**
     * Handle disconnection
     * @param {string} reason - Disconnection reason
     */
    handleDisconnect(reason) {
        if (reason === 'io server disconnect') {
            // Server initiated disconnect - don't reconnect
            this.showDisconnectedMessage();
        } else {
            // Network issue - will reconnect
            this.showTemporaryDisconnect();
        }
    }

    /**
     * Show reconnecting notification
     * @param {number} attempt - Attempt number
     */
    showReconnectingNotification(attempt) {
        this.eventBus.emit('notification:show', {
            type: 'warning',
            message: `Reconnecting... (${attempt}/${SOCKET_CONFIG.RECONNECTION_ATTEMPTS})`,
            persistent: true
        });
    }

    /**
     * Show permanent connection error
     */
    showPermanentConnectionError() {
        this.eventBus.emit('notification:show', {
            type: 'error',
            message: 'Unable to connect to server. Please refresh the page.',
            persistent: true,
            actions: [
                { text: 'Refresh', action: () => location.reload() }
            ]
        });
    }

    /**
     * Show disconnected message
     */
    showDisconnectedMessage() {
        this.eventBus.emit('notification:show', {
            type: 'warning',
            message: 'Disconnected from server. Please refresh the page.',
            persistent: true
        });
    }

    /**
     * Show temporary disconnect notification
     */
    showTemporaryDisconnect() {
        this.eventBus.emit('notification:show', {
            type: 'warning',
            message: 'Connection lost. Reconnecting...',
            duration: 3000
        });
    }

    /**
     * Show notification
     * @param {object} options - Notification options
     */
    showNotification(options) {
        this.eventBus.emit('notification:show', options);
    }

    /**
     * Emit socket event
     * @param {string} event - Event name
     * @param {any} data - Event data
     */
    emit(event, data) {
        if (this.socket && this.connected) {
            this.socket.emit(event, data);
        } else {
            console.warn('Cannot emit event - socket not connected:', event);
        }
    }

    /**
     * Disconnect from server
     */
    disconnect() {
        if (this.socket) {
            this.socket.disconnect();
            this.connected = false;
            this.socket = null;
            console.log('Disconnected from Socket.io server');
        }
    }

    /**
     * Check if connected
     * @returns {boolean} Connection status
     */
    isConnected() {
        return this.connected && this.socket?.connected;
    }

    /**
     * Get connection status
     * @returns {object} Connection status info
     */
    getStatus() {
        return {
            connected: this.connected,
            socketConnected: this.socket?.connected || false,
            connectionAttempts: this.connectionAttempts,
            socketId: this.socket?.id || null
        };
    }

    /**
     * Cleanup
     */
    destroy() {
        this.disconnect();
        this.resubscriptionCallbacks = [];
        this.eventBus = null;
        this.authManager = null;
    }
}