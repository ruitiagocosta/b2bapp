// ========================================
// PRODUCT DETAIL COMPONENT - Single Product View
// ========================================

class ProductDetailComponent {
    constructor(options) {
        const defaults = {
            selector: '',
            productId: null,
            apiClient: window.apiClient,
            eventBus: window.eventBus
        };

        this.options = { ...defaults, ...options };
        this.state = { product: null, loading: false, error: null };
        this.init();
    }

    async init() {
        if (this.options.productId) {
            await this.loadProductDetail();
        }
    }

    async loadProductDetail() {
        try {
            this.state.loading = true;
            this.showLoading();
            const response = await this.options.apiClient.get(`/products/${this.options.productId}`);
            this.state.product = response.data;
            this.renderProductDetail();
        } catch (error) {
            console.error('Error loading product detail:', error);
            this.state.error = error;
            this.showError(error);
        } finally {
            this.state.loading = false;
        }
    }

    renderProductDetail() {
        const $container = $(this.options.selector);
        const product = this.state.product;
        const isAdmin = window.app?.authManager?.isAdmin();
        const stockStatus = formatStockStatus(product.stock_quantity);
        const price = product.base_price != null ? product.base_price : product.price;

        const html = `
            <div class="product-detail-view">
                <div class="order-detail-header">
                    <div>
                        <h2>${this.escapeHTML(product.name)}</h2>
                        <div class="order-detail-meta">SKU: ${this.escapeHTML(product.sku)}</div>
                    </div>
                    <div class="order-detail-status">
                        ${product.active !== false
                            ? '<span class="badge badge-success">Active</span>'
                            : '<span class="badge badge-gray">Inactive</span>'}
                    </div>
                </div>

                <div class="order-detail-section">
                    <h3 class="order-detail-section-title">Product Information</h3>
                    <div class="customer-info-card">
                        <div class="customer-info-item">
                            <strong>Category:</strong> ${this.escapeHTML(product.category || 'N/A')}
                        </div>
                        <div class="customer-info-item">
                            <strong>Price:</strong> ${formatCurrency(price)}
                        </div>
                        <div class="customer-info-item">
                            <strong>Unit:</strong> ${this.escapeHTML(product.unit || 'N/A')}
                        </div>
                    </div>
                </div>

                ${product.description ? `
                <div class="order-detail-section">
                    <h3 class="order-detail-section-title">Description</h3>
                    <div class="order-notes">${this.escapeHTML(product.description)}</div>
                </div>
                ` : ''}

                <div class="order-detail-section">
                    <h3 class="order-detail-section-title">Stock Information</h3>
                    <div class="customer-info-card">
                        <div class="customer-info-item">
                            <strong>Current Stock:</strong>
                            <span class="${stockStatus.class}">${product.stock_quantity} units</span>
                        </div>
                        <div class="customer-info-item">
                            <strong>Minimum Stock Level:</strong> ${product.min_stock_level || 10} units
                        </div>
                        <div class="customer-info-item">
                            <strong>Stock Status:</strong>
                            <span class="product-card-stock ${stockStatus.class}">${stockStatus.label}</span>
                        </div>
                    </div>
                </div>

                <div class="order-detail-section">
                    <div class="order-actions">
                        <button class="btn-secondary" onclick="window.location.hash='#products'">
                            ← Back to Products
                        </button>
                        ${isAdmin ? `
                            <button class="btn-primary" onclick="window.location.hash='#products/${product.id}/edit'">
                                Edit Product
                            </button>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;

        $container.html(html);
    }

    showLoading() {
        $(this.options.selector).html(`
            <div class="loading-container">
                <div class="loading-spinner"></div>
                <p>Loading product details...</p>
            </div>
        `);
    }

    showError(error) {
        $(this.options.selector).html(`
            <div class="error-state">
                <div class="error-state-icon">⚠️</div>
                <div class="error-state-title">Error Loading Product</div>
                <div class="error-state-message">${this.escapeHTML(error.message)}</div>
                <button class="btn-primary" onclick="window.location.hash='#products'">Back to Products</button>
            </div>
        `);
    }

    escapeHTML(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    destroy() {
        $(this.options.selector).off();
        this.state.product = null;
        console.log('ProductDetailComponent destroyed');
    }
}
