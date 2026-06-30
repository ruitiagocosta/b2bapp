// ========================================
// PRODUCTS VIEW - Product Catalog/Admin
// ========================================

class ProductsView {
    constructor(eventBus, apiClient) {
        this.eventBus = eventBus || window.eventBus;
        this.apiClient = apiClient || window.apiClient;
        this.products = [];
        this.filteredProducts = [];
        this.filters = {
            category: '',
            stockStatus: '',
            search: ''
        };
        this.productDetailComponent = null;
        this.productForm = null;
    }

    /**
     * Initialize products view
     */
    async init(productId, action) {
        console.log('ProductsView initialized');

        if (productId) {
            if (action === 'edit') {
                await this.showProductEdit(productId);
            } else {
                this.showProductDetail(productId);
            }
        } else {
            await this.loadProducts();
            this.setupEventListeners();
            this.setupFilters();
        }
    }

    /**
     * Show product detail view
     * @param {string} productId - Product ID
     */
    showProductDetail(productId) {
        this.productDetailComponent = new ProductDetailComponent({
            selector: '#products-container',
            productId: productId,
            apiClient: this.apiClient,
            eventBus: this.eventBus
        });
    }

    /**
     * Show product edit form inline
     * @param {string} productId - Product ID
     */
    async showProductEdit(productId) {
        const $container = $('#products-container');
        $container.html(`
            <div class="loading-container">
                <div class="loading-spinner"></div>
                <p>Loading product...</p>
            </div>
        `);

        try {
            const response = await this.apiClient.get(`/products/${productId}`);
            const product = response.data;

            const formHTML = `
                <div class="product-edit-view">
                    <div class="view-breadcrumb" style="margin-bottom:1rem;">
                        <button class="btn-secondary btn-sm" onclick="window.location.hash='#products/${productId}'">
                            ← Back to Product
                        </button>
                    </div>
                    <h2>Edit Product</h2>
                    <form id="product-edit-form" class="product-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="product-name">Product Name *</label>
                                <input type="text" id="product-name" name="name" required placeholder="Enter product name">
                                <div class="field-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="product-sku">SKU *</label>
                                <input type="text" id="product-sku" name="sku" required placeholder="e.g., PAPER-001">
                                <div class="field-error"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="product-description">Description</label>
                            <textarea id="product-description" name="description" rows="3" placeholder="Product description..."></textarea>
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="product-category">Category</label>
                            <input type="text" id="product-category" name="category" placeholder="e.g., Paper Products">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="product-price">Price (€) *</label>
                                <input type="number" id="product-price" name="price" required min="0" step="0.01" placeholder="0.00">
                                <div class="field-error"></div>
                            </div>
                            <div class="form-group">
                                <label for="product-stock">Stock Quantity *</label>
                                <input type="number" id="product-stock" name="stock_quantity" required min="0" placeholder="0">
                                <div class="field-error"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="product-min-stock">Minimum Stock Level</label>
                            <input type="number" id="product-min-stock" name="min_stock_level" min="0" value="10" placeholder="10">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" id="product-active" name="is_active" checked>
                                <span>Active (visible in catalog)</span>
                            </label>
                        </div>
                        <div class="form-actions">
                            <button type="button" class="btn-secondary" id="cancel-product">Cancel</button>
                            <button type="submit" class="btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            `;

            $container.html(formHTML);

            this.productForm = new ProductFormComponent({
                selector: '#product-edit-form',
                mode: 'edit',
                productData: product,
                apiClient: this.apiClient,
                eventBus: this.eventBus,
                onSubmit: (updatedProduct) => {
                    this.eventBus.emit('notification:show', {
                        type: 'success',
                        message: `Product "${updatedProduct.name}" updated successfully`
                    });
                    window.location.hash = `#products/${productId}`;
                    if (this.productForm) {
                        this.productForm.destroy();
                        this.productForm = null;
                    }
                },
                onCancel: () => {
                    window.location.hash = `#products/${productId}`;
                    if (this.productForm) {
                        this.productForm.destroy();
                        this.productForm = null;
                    }
                }
            });

        } catch (error) {
            console.error('Error loading product for edit:', error);
            $container.html(`
                <div class="error-state">
                    <div class="error-state-icon">⚠️</div>
                    <div class="error-state-title">Error Loading Product</div>
                    <div class="error-state-message">${this.escapeHTML(error.message)}</div>
                    <button class="btn-primary" onclick="window.location.hash='#products'">Back to Products</button>
                </div>
            `);
        }
    }

    /**
     * Load products
     */
    async loadProducts() {
        const $container = $('#products-container');

        try {
            $container.html(`
                <div class="loading-spinner"></div>
                <p>Loading products...</p>
            `);

            const response = await this.apiClient.get('/products');
            this.products = response.data || [];
            this.filteredProducts = [...this.products];

            this.renderFilters();
            this.renderProducts(this.filteredProducts);

        } catch (error) {
            console.error('Error loading products:', error);
            $container.html(`
                <div class="error-state">
                    <div class="error-state-icon">⚠️</div>
                    <div class="error-state-title">Error Loading Products</div>
                    <div class="error-state-message">${this.escapeHTML(error.message)}</div>
                    <button class="btn-primary" onclick="location.reload()">Retry</button>
                </div>
            `);
        }
    }

    /**
     * Render products grid
     * @param {array} products - Products array
     */
    renderProducts(products) {
        const $container = $('#products-container');

        if (products.length === 0) {
            $container.html(`
                <div class="empty-state">
                    <div class="empty-state-icon">📦</div>
                    <div class="empty-state-title">No Products Available</div>
                    <div class="empty-state-message">Products will appear here once they are added to the catalog.</div>
                </div>
            `);
            return;
        }

        const html = `
            <div class="product-grid">
                ${products.map(product => this.renderProductCard(product)).join('')}
            </div>
        `;

        $container.html(html);
    }

    /**
     * Render product card
     * @param {object} product - Product data
     * @returns {string} HTML string
     */
    renderProductCard(product) {
        const stockStatus = formatStockStatus(product.stock_quantity);
        const isAdmin = window.app?.authManager?.isAdmin();
        const price = product.base_price != null ? product.base_price : product.price;

        return `
            <div class="product-card" data-product-id="${product.id}">
                <div class="product-card-header">
                    <div class="product-card-name">${this.escapeHTML(product.name)}</div>
                    <div class="product-card-sku">${this.escapeHTML(product.sku)}</div>
                </div>
                <div class="product-card-price">${formatCurrency(price)}</div>
                <div class="product-card-details">
                    <div class="product-card-detail-label">Category:</div>
                    <div class="product-card-detail-value">${this.escapeHTML(product.category || 'N/A')}</div>
                    <div class="product-card-detail-label">Stock:</div>
                    <div class="product-card-detail-value">${product.stock_quantity}</div>
                </div>
                <div class="product-card-stock ${stockStatus.class}">${stockStatus.label}</div>
                <div class="action-buttons" style="margin-top:0.75rem;">
                    <button class="btn-sm btn-primary" onclick="window.location.hash='#products/${product.id}'">View</button>
                    ${isAdmin ? `
                        <button class="btn-sm btn-secondary" onclick="window.location.hash='#products/${product.id}/edit'">Edit</button>
                    ` : ''}
                </div>
            </div>
        `;
    }

    /**
     * Setup filters
     */
    setupFilters() {
        const $page = $('.products-page');

        // Add filter bar if not exists
        if (!$('.products-filters').length) {
            $page.find('.products-header').after(`
                <div class="products-filters">
                    <input type="text" id="product-search" placeholder="Search products..." class="search-input">
                    <select id="category-filter">
                        <option value="">All Categories</option>
                    </select>
                    <select id="stock-filter">
                        <option value="">All Stock Levels</option>
                        <option value="in_stock">In Stock</option>
                        <option value="low_stock">Low Stock</option>
                        <option value="out_of_stock">Out of Stock</option>
                    </select>
                    <button class="btn-secondary" id="apply-filters">Apply</button>
                    <button class="btn-secondary" id="clear-filters">Clear</button>
                </div>
            `);
        }
    }

    /**
     * Render filters
     */
    renderFilters() {
        // Get unique categories
        const categories = [...new Set(this.products.map(p => p.category).filter(Boolean))];

        const $categoryFilter = $('#category-filter');
        $categoryFilter.html('<option value="">All Categories</option>' +
            categories.map(cat => `<option value="${cat}">${this.escapeHTML(cat)}</option>`).join('')
        );
    }

    /**
     * Apply filters
     */
    applyFilters() {
        const searchTerm = $('#product-search').val().toLowerCase();
        const categoryFilter = $('#category-filter').val();
        const stockFilter = $('#stock-filter').val();

        this.filteredProducts = this.products.filter(product => {
            // Search filter
            if (searchTerm) {
                const searchableText = `${product.name} ${product.sku} ${product.description || ''}`.toLowerCase();
                if (!searchableText.includes(searchTerm)) {
                    return false;
                }
            }

            // Category filter
            if (categoryFilter && product.category !== categoryFilter) {
                return false;
            }

            // Stock filter
            if (stockFilter) {
                const stockStatus = formatStockStatus(product.stock_quantity);
                if (stockStatus.status !== stockFilter) {
                    return false;
                }
            }

            return true;
        });

        this.renderProducts(this.filteredProducts);
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Filter changes
        $('.products-page').on('input change', '#product-search, #category-filter, #stock-filter', debounce(() => {
            this.applyFilters();
        }, 300));

        // Filter buttons
        $('.products-page').on('click', '#apply-filters', () => {
            this.applyFilters();
        });

        $('.products-page').on('click', '#clear-filters', () => {
            $('#product-search').val('');
            $('#category-filter').val('');
            $('#stock-filter').val('');
            this.filteredProducts = [...this.products];
            this.renderProducts(this.filteredProducts);
        });

        // Listen for product events
        this.eventBus.on('product:updated', (data) => {
            console.log('Product updated:', data);
            this.loadProducts();
        });

        this.eventBus.on('product:stock_updated', (data) => {
            console.log('Stock updated:', data);
            this.loadProducts();
        });

        // Add product button (admin only)
        $('#add-product-btn').on('click', () => {
            this.showAddProductForm();
        });
    }

    /**
     * Show add product form
     */
    showAddProductForm() {
        const formHTML = `
            <form id="product-form" class="product-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="product-name">Product Name *</label>
                        <input type="text" id="product-name" name="name" required placeholder="Enter product name">
                        <div class="field-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="product-sku">SKU *</label>
                        <input type="text" id="product-sku" name="sku" required placeholder="e.g., PAPER-001">
                        <div class="field-error"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="product-description">Description</label>
                    <textarea id="product-description" name="description" rows="3" placeholder="Product description..."></textarea>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="product-category">Category</label>
                    <input type="text" id="product-category" name="category" placeholder="e.g., Paper Products">
                    <div class="field-error"></div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="product-price">Price (€) *</label>
                        <input type="number" id="product-price" name="price" required min="0" step="0.01" placeholder="0.00">
                        <div class="field-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="product-stock">Initial Stock *</label>
                        <input type="number" id="product-stock" name="stock_quantity" required min="0" placeholder="0">
                        <div class="field-error"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="product-min-stock">Minimum Stock Level</label>
                    <input type="number" id="product-min-stock" name="min_stock_level" min="0" value="10" placeholder="10">
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" id="product-active" name="is_active" checked>
                        <span>Active (visible in catalog)</span>
                    </label>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancel-product">Cancel</button>
                    <button type="submit" class="btn-primary">Create Product</button>
                </div>
            </form>
        `;

        this.eventBus.emit('modal:show', {
            title: 'Add New Product',
            content: formHTML,
            size: 'large',
            buttons: [], // Custom form handles submission
            onShow: () => {
                // Initialize product form when modal is shown
                this.productForm = new ProductFormComponent({
                    selector: '#product-form',
                    mode: 'create',
                    apiClient: this.apiClient,
                    eventBus: this.eventBus,
                    onSubmit: (productData) => {
                        this.eventBus.emit('modal:hide');
                        this.eventBus.emit('notification:show', {
                            type: 'success',
                            message: `Product "${productData.name}" created successfully`
                        });
                        this.loadProducts(); // Reload product list
                        if (this.productForm) {
                            this.productForm.destroy();
                            this.productForm = null;
                        }
                    },
                    onCancel: () => {
                        this.eventBus.emit('modal:hide');
                        if (this.productForm) {
                            this.productForm.destroy();
                            this.productForm = null;
                        }
                    }
                });
            },
            onHide: () => {
                // Cleanup product form when modal is hidden
                if (this.productForm) {
                    this.productForm.destroy();
                    this.productForm = null;
                }
            }
        });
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
     * Cleanup
     */
    destroy() {
        if (this.productDetailComponent) {
            this.productDetailComponent.destroy();
        }
        if (this.productForm) {
            this.productForm.destroy();
        }
        console.log('ProductsView destroyed');
    }
}

// Register view initializer
if (typeof window !== 'undefined') {
    if (!window.viewInitializers) {
        window.viewInitializers = {};
    }

    window.viewInitializers.products = function(viewId, viewAction) {
        const view = new ProductsView(
            window.eventBus,
            window.app?.apiClient
        );

        view.init(viewId, viewAction);

        return view;
    };
}
