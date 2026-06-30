// ========================================
// CUSTOMER DETAIL COMPONENT - Single Customer View
// ========================================

class CustomerDetailComponent {
    constructor(options) {
        const defaults = {
            selector: '',
            customerId: null,
            apiClient: window.apiClient,
            eventBus: window.eventBus
        };

        this.options = { ...defaults, ...options };
        this.state = { customer: null, loading: false, error: null };
        this.init();
    }

    async init() {
        if (this.options.customerId) {
            await this.loadCustomerDetail();
        }
    }

    async loadCustomerDetail() {
        try {
            this.state.loading = true;
            this.showLoading();
            const response = await this.options.apiClient.get(`/customers/${this.options.customerId}`);
            this.state.customer = response.data;
            this.renderCustomerDetail();
        } catch (error) {
            console.error('Error loading customer detail:', error);
            this.state.error = error;
            this.showError(error);
        } finally {
            this.state.loading = false;
        }
    }

    renderCustomerDetail() {
        const $container = $(this.options.selector);
        const customer = this.state.customer;
        const creditUsage = formatCreditUsage(customer.credit_used, customer.credit_limit);

        const html = `
            <div class="customer-detail-view">
                <div class="order-detail-header">
                    <div>
                        <h2>${this.escapeHTML(customer.name)}</h2>
                        <div class="order-detail-meta">${this.escapeHTML(customer.email)}</div>
                    </div>
                    <div class="order-detail-status">
                        ${customer.is_active
                            ? '<span class="badge badge-success">Active</span>'
                            : '<span class="badge badge-gray">Inactive</span>'}
                    </div>
                </div>

                <div class="order-detail-section">
                    <h3 class="order-detail-section-title">Contact Information</h3>
                    <div class="customer-info-card">
                        <div class="customer-info-item">
                            <strong>Company:</strong> ${this.escapeHTML(customer.company_name || customer.company || 'N/A')}
                        </div>
                        <div class="customer-info-item">
                            <strong>Tax ID / VAT:</strong> ${this.escapeHTML(customer.tax_id || 'N/A')}
                        </div>
                        <div class="customer-info-item">
                            <strong>Phone:</strong> ${this.escapeHTML(customer.phone || 'N/A')}
                        </div>
                        <div class="customer-info-item">
                            <strong>Email:</strong> ${this.escapeHTML(customer.email)}
                        </div>
                    </div>
                </div>

                <div class="order-detail-section">
                    <h3 class="order-detail-section-title">Address</h3>
                    <div class="customer-info-card">
                        <div class="customer-info-item">
                            <strong>Street:</strong> ${this.escapeHTML(customer.address || 'N/A')}
                        </div>
                        <div class="customer-info-item">
                            <strong>City:</strong> ${this.escapeHTML(customer.city || 'N/A')}
                        </div>
                        <div class="customer-info-item">
                            <strong>Postal Code:</strong> ${this.escapeHTML(customer.postal_code || 'N/A')}
                        </div>
                        <div class="customer-info-item">
                            <strong>Country:</strong> ${this.escapeHTML(customer.country || 'N/A')}
                        </div>
                    </div>
                </div>

                <div class="order-detail-section">
                    <h3 class="order-detail-section-title">Financial Information</h3>
                    <div class="customer-info-card">
                        <div class="customer-info-item">
                            <strong>Credit Limit:</strong> ${creditUsage.limit}
                        </div>
                        <div class="customer-info-item">
                            <strong>Credit Used:</strong>
                            ${creditUsage.used}
                            <span class="credit-percentage ${creditUsage.status}">(${creditUsage.percentage})</span>
                        </div>
                        <div class="customer-info-item">
                            <strong>Payment Terms:</strong> ${customer.payment_terms || 'N/A'} days
                        </div>
                        <div class="customer-info-item">
                            <strong>Price List:</strong>
                            ${customer.price_list
                                ? `<span class="badge badge-blue">${this.escapeHTML(customer.price_list.name)}</span>`
                                : '<span class="badge badge-gray">Default</span>'}
                        </div>
                    </div>
                </div>

                <div class="order-detail-section">
                    <div class="order-actions">
                        <button class="btn-secondary" onclick="window.location.hash='#customers'">
                            ← Back to Customers
                        </button>
                        <button class="btn-primary" onclick="window.location.hash='#customers/${customer.id}/edit'">
                            Edit Customer
                        </button>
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
                <p>Loading customer details...</p>
            </div>
        `);
    }

    showError(error) {
        $(this.options.selector).html(`
            <div class="error-state">
                <div class="error-state-icon">⚠️</div>
                <div class="error-state-title">Error Loading Customer</div>
                <div class="error-state-message">${this.escapeHTML(error.message)}</div>
                <button class="btn-primary" onclick="window.location.hash='#customers'">Back to Customers</button>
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
        this.state.customer = null;
        console.log('CustomerDetailComponent destroyed');
    }
}
