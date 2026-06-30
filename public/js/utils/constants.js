// ========================================
// CONSTANTS - API Endpoints, Status Codes, Configuration
// ========================================

const API_BASE_URL = '/api/v1';
const SOCKET_URL = 'http://localhost:3000';

// API Endpoints
const API_ENDPOINTS = {
    // Authentication
    AUTH: {
        LOGIN: '/auth/login',
        LOGOUT: '/auth/logout',
        REFRESH: '/auth/refresh',
        VERIFY: '/auth/verify'
    },

    // Products
    PRODUCTS: {
        LIST: '/products',
        GET: (id) => `/products/${id}`,
        CREATE: '/products',
        UPDATE: (id) => `/products/${id}`,
        DELETE: (id) => `/products/${id}`,
        STOCK: (id) => `/products/${id}/stock`
    },

    // Customers
    CUSTOMERS: {
        LIST: '/customers',
        GET: (id) => `/customers/${id}`,
        CREATE: '/customers',
        UPDATE: (id) => `/customers/${id}`,
        DELETE: (id) => `/customers/${id}`
    },

    // Orders
    ORDERS: {
        LIST: '/orders',
        GET: (id) => `/orders/${id}`,
        CREATE: '/orders',
        UPDATE: (id) => `/orders/${id}`,
        DELETE: (id) => `/orders/${id}`,
        STATUS: (id) => `/orders/${id}/status`,
        ITEMS: (id) => `/orders/${id}/items`
    },

    // Price Lists
    PRICE_LISTS: {
        LIST: '/price-lists',
        GET: (id) => `/price-lists/${id}`,
        CREATE: '/price-lists',
        UPDATE: (id) => `/price-lists/${id}`,
        DELETE: (id) => `/price-lists/${id}`
    }
};

// Order Status Constants
const ORDER_STATUS = {
    DRAFT: 'draft',
    SUBMITTED: 'submitted',
    CONFIRMED: 'confirmed',
    PROCESSING: 'processing',
    SHIPPED: 'shipped',
    DELIVERED: 'delivered',
    CANCELLED: 'cancelled'
};

// Order Status Flow
const ORDER_STATUS_FLOW = {
    [ORDER_STATUS.DRAFT]: [ORDER_STATUS.SUBMITTED, ORDER_STATUS.CANCELLED],
    [ORDER_STATUS.SUBMITTED]: [ORDER_STATUS.CONFIRMED, ORDER_STATUS.CANCELLED],
    [ORDER_STATUS.CONFIRMED]: [ORDER_STATUS.PROCESSING, ORDER_STATUS.CANCELLED],
    [ORDER_STATUS.PROCESSING]: [ORDER_STATUS.SHIPPED],
    [ORDER_STATUS.SHIPPED]: [ORDER_STATUS.DELIVERED],
    [ORDER_STATUS.DELIVERED]: [],
    [ORDER_STATUS.CANCELLED]: []
};

// User Roles
const USER_ROLES = {
    ADMIN: 'admin',
    CUSTOMER: 'customer'
};

// User Permissions
const USER_PERMISSIONS = {
    MANAGE_PRODUCTS: 'manage_products',
    MANAGE_CUSTOMERS: 'manage_customers',
    MANAGE_ORDERS: 'manage_orders',
    MANAGE_STOCK: 'manage_stock',
    VIEW_PRODUCTS: 'view_products',
    CREATE_ORDERS: 'create_orders',
    VIEW_OWN_ORDERS: 'view_own_orders'
};

// Stock Status
const STOCK_STATUS = {
    IN_STOCK: 'in_stock',
    LOW_STOCK: 'low_stock',
    OUT_OF_STOCK: 'out_of_stock'
};

// Stock Thresholds
const STOCK_THRESHOLDS = {
    LOW_STOCK: 10,
    OUT_OF_STOCK: 0
};

// Cache Durations (in seconds)
const CACHE_DURATION = {
    SHORT: 30,        // 30 seconds
    MEDIUM: 300,      // 5 minutes
    LONG: 1800,       // 30 minutes
    VERY_LONG: 3600   // 1 hour
};

// Storage Keys
const STORAGE_KEYS = {
    TOKEN: 'b2b_token',
    REFRESH_TOKEN: 'b2b_refresh_token',
    USER_DATA: 'b2b_user_data',
    EXPIRES_AT: 'b2b_expires_at',
    CACHED_PRODUCTS: 'b2b_products',
    CACHED_ORDERS: 'b2b_orders',
    PENDING_REQUESTS: 'b2b_pending_requests'
};

// Socket Events
const SOCKET_EVENTS = {
    // Connection
    CONNECT: 'connect',
    DISCONNECT: 'disconnect',
    CONNECT_ERROR: 'connect_error',

    // Rooms
    JOIN_CUSTOMER: 'join_customer',
    JOIN_ADMIN: 'join_admin',

    // Order Events
    ORDER_CREATED: 'order:created',
    ORDER_UPDATED: 'order:updated',
    ORDER_STATUS_CHANGED: 'order:status_changed',

    // Product Events
    PRODUCT_CREATED: 'product:created',
    PRODUCT_UPDATED: 'product:updated',
    PRODUCT_DELETED: 'product:deleted',
    STOCK_UPDATED: 'product:stock_updated',

    // Price Events
    PRICE_CHANGED: 'price:changed',

    // Customer Events
    CUSTOMER_CREATED: 'customer:created',
    CUSTOMER_UPDATED: 'customer:updated',
    CUSTOMER_DELETED: 'customer:deleted'
};

// Notification Types
const NOTIFICATION_TYPES = {
    SUCCESS: 'success',
    ERROR: 'error',
    WARNING: 'warning',
    INFO: 'info'
};

// Pagination Defaults
const PAGINATION = {
    DEFAULT_PAGE_SIZE: 25,
    PAGE_SIZE_OPTIONS: [10, 25, 50, 100],
    MAX_PAGE_SIZE: 200
};

// Retry Configuration
const RETRY_CONFIG = {
    MAX_ATTEMPTS: 3,
    INITIAL_DELAY: 2000,    // 2 seconds
    MAX_DELAY: 8000,         // 8 seconds
    BACKOFF_MULTIPLIER: 2
};

// Socket Reconnection Configuration
const SOCKET_CONFIG = {
    RECONNECTION: true,
    RECONNECTION_DELAY: 1000,
    RECONNECTION_ATTEMPTS: 5,
    TIMEOUT: 10000
};

// Validation Rules
const VALIDATION = {
    EMAIL: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
    PHONE: /^\+?[\d\s-()]+$/,
    DECIMAL: /^\d+\.?\d*$/,
    POSITIVE_NUMBER: /^\d+\.?\d*$/

};

// Error Types
const ERROR_TYPES = {
    NETWORK: 'network',
    VALIDATION: 'validation',
    AUTH: 'auth',
    PERMISSION: 'permission',
    TIMEOUT: 'timeout',
    SERVER: 'server'
};

// Date Formats
const DATE_FORMATS = {
    DISPLAY: 'DD/MM/YYYY HH:mm',
    SHORT: 'DD/MM/YYYY',
    TIME: 'HH:mm'
};

// Currency Settings
const CURRENCY = {
    SYMBOL: '€',
    CODE: 'EUR',
    DECIMAL_PLACES: 2
};