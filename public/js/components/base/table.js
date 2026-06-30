// ========================================
// DATA TABLE - Sortable, Filterable Data Tables
// ========================================

class DataTable {
    constructor(options) {
        const defaults = {
            selector: '',
            columns: [],
            dataSource: [], // API endpoint or local data
            sortable: true,
            filterable: true,
            paginable: true,
            pageSize: PAGINATION.DEFAULT_PAGE_SIZE,
            pageSizeOptions: PAGINATION.PAGE_SIZE_OPTIONS,
            emptyMessage: 'No data available',
            loadingMessage: 'Loading data...',
            rowRenderer: null,
            cellRenderer: null,
            onRowClick: null,
            onDataLoad: null,
            onError: null
        };

        this.options = { ...defaults, ...options };

        // Table state
        this.state = {
            currentPage: 1,
            totalPages: 1,
            totalRecords: 0,
            sortColumn: null,
            sortDirection: 'asc', // 'asc' or 'desc'
            filters: {},
            data: [],
            filteredData: [],
            loading: false
        };

        // Cache
        this.cache = new Map();
        this.cacheEnabled = true;

        // Dependencies
        this.eventBus = window.eventBus;
        this.apiClient = window.apiClient;
        this.notificationManager = window.notificationManager;

        this.init();
    }

    /**
     * Initialize table
     */
    async init() {
        // Validate selector
        if (!this.options.selector) {
            console.error('DataTable: No selector provided');
            return;
        }

        // Create initial table structure
        this.createTableStructure();

        // Load initial data
        await this.loadData();

        console.log('DataTable initialized');
    }

    /**
     * Create table structure
     */
    createTableStructure() {
        const $container = $(this.options.selector);

        // Create table HTML
        const tableHTML = this.getTableHTML();
        $container.html(tableHTML);

        // Setup event listeners
        this.setupEventListeners();
    }

    /**
     * Get table HTML
     * @returns {string} Table HTML
     */
    getTableHTML() {
        let html = '<div class="data-table-wrapper">';

        // Filter bar
        if (this.options.filterable) {
            html += '<div class="filter-bar">';
            this.options.columns.forEach(column => {
                if (column.filterable) {
                    html += `
                        <div class="filter-group">
                            <label>${this.escapeHTML(column.label || column.field)}</label>
                            <select class="filter-select" data-field="${column.field}">
                                <option value="">All</option>
                                ${this.getFilterOptions(column)}
                            </select>
                        </div>
                    `;
                }
            });
            html += `
                <div class="filter-actions">
                    <button class="btn-sm btn-primary" id="apply-filters">Apply Filters</button>
                    <button class="btn-sm btn-secondary" id="clear-filters">Clear</button>
                </div>
            `;
            html += '</div>';
        }

        // Table
        html += `
            <table class="data-table">
                <thead>
                    <tr>
        `;

        // Headers
        this.options.columns.forEach(column => {
            const sortableClass = column.sortable && this.options.sortable ? 'sortable' : '';
            const sortDirectionClass = this.state.sortColumn === column.field ?
                `sort-${this.state.sortDirection}` : '';

            html += `
                <th class="${sortableClass} ${sortDirectionClass}" data-field="${column.field}">
                    ${this.escapeHTML(column.label || column.field)}
                </th>
            `;
        });

        html += `
                    </tr>
                </thead>
                <tbody id="table-body">
                    <tr>
                        <td colspan="${this.options.columns.length}" class="text-center">
                            ${this.options.loadingMessage}
                        </td>
                    </tr>
                </tbody>
            </table>
        `;

        // Pagination
        if (this.options.paginable) {
            html += `
                <div class="pagination">
                    <button id="first-page" ${this.state.currentPage === 1 ? 'disabled' : ''}>First</button>
                    <button id="prev-page" ${this.state.currentPage === 1 ? 'disabled' : ''}>Previous</button>
                    <span class="page-info">
                        Page ${this.state.currentPage} of ${this.state.totalPages}
                        (${this.state.totalRecords} records)
                    </span>
                    <button id="next-page" ${this.state.currentPage === this.state.totalPages ? 'disabled' : ''}>Next</button>
                    <button id="last-page" ${this.state.currentPage === this.state.totalPages ? 'disabled' : ''}>Last</button>
                </div>
            `;
        }

        html += '</div>';

        return html;
    }

    /**
     * Get filter options for column
     * @param {object} column - Column definition
     * @returns {string} Filter options HTML
     */
    getFilterOptions(column) {
        if (column.filterOptions) {
            return column.filterOptions.map(option =>
                `<option value="${option.value}">${this.escapeHTML(option.label)}</option>`
            ).join('');
        }

        // Default options for common types
        if (column.type === 'status') {
            return Object.values(ORDER_STATUS).map(status =>
                `<option value="${status}">${status}</option>`
            ).join('');
        }

        return '';
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        const $container = $(this.options.selector);

        // Sort headers
        $container.on('click', 'th.sortable', (e) => {
            const field = $(e.target).data('field');
            this.sort(field);
        });

        // Filter changes
        $container.on('change', '.filter-select', (e) => {
            const field = $(e.target).data('field');
            const value = $(e.target).val();
            this.state.filters[field] = value;
        });

        // Apply filters button
        $container.on('click', '#apply-filters', () => {
            this.applyFilters();
        });

        // Clear filters button
        $container.on('click', '#clear-filters', () => {
            this.clearFilters();
        });

        // Pagination buttons
        $container.on('click', '#first-page', () => this.goToPage(1));
        $container.on('click', '#prev-page', () => this.previousPage());
        $container.on('click', '#next-page', () => this.nextPage());
        $container.on('click', '#last-page', () => this.goToPage(this.state.totalPages));

        // Row clicks
        if (this.options.onRowClick) {
            $container.on('click', 'tbody tr', (e) => {
                const rowIndex = $(e.currentTarget).data('index');
                const rowData = this.state.filteredData[rowIndex];
                this.options.onRowClick(rowData, e);
            });
        }
    }

    /**
     * Load data
     * @param {boolean} forceRefresh - Force refresh from API
     */
    async loadData(forceRefresh = false) {
        try {
            this.setLoading(true);

            const dataSource = this.options.dataSource;

            // Check cache first
            if (!forceRefresh && this.cacheEnabled && typeof dataSource === 'string') {
                const cacheKey = this.getCacheKey();
                const cached = this.cache.get(cacheKey);
                if (cached && !this.isStale(cached)) {
                    this.state.data = cached.data;
                    this.applyFilters();
                    return;
                }
            }

            // Load from API
            if (typeof dataSource === 'string') {
                const params = this.getRequestParams();
                const response = await this.apiClient.get(dataSource, params);
                this.state.data = response.data || response;
                this.state.totalRecords = response.total || this.state.data.length;

                // Cache response
                if (this.cacheEnabled) {
                    this.cache.set(this.getCacheKey(), {
                        data: this.state.data,
                        timestamp: Date.now()
                    });
                }
            } else if (Array.isArray(dataSource)) {
                // Local data
                this.state.data = dataSource;
                this.state.totalRecords = dataSource.length;
            } else {
                throw new Error('Invalid data source');
            }

            // Apply filters and render
            this.applyFilters();

            // Call onDataLoad callback
            if (this.options.onDataLoad) {
                this.options.onDataLoad(this.state.data);
            }

        } catch (error) {
            console.error('Error loading table data:', error);
            this.showError(error);

            if (this.options.onError) {
                this.options.onError(error);
            }
        } finally {
            this.setLoading(false);
        }
    }

    /**
     * Apply filters to data
     */
    applyFilters() {
        let filteredData = [...this.state.data];

        // Apply each filter
        Object.keys(this.state.filters).forEach(field => {
            const value = this.state.filters[field];
            if (value) {
                filteredData = filteredData.filter(row => {
                    const rowValue = this.getFieldValue(row, field);
                    return String(rowValue).toLowerCase() === String(value).toLowerCase();
                });
            }
        });

        this.state.filteredData = filteredData;
        this.calculatePagination();
        this.render();
    }

    /**
     * Clear all filters
     */
    clearFilters() {
        this.state.filters = {};
        $(this.options.selector).find('.filter-select').val('');
        this.applyFilters();
    }

    /**
     * Sort table by column
     * @param {string} field - Field to sort by
     */
    sort(field) {
        // Toggle sort direction if clicking same column
        if (this.state.sortColumn === field) {
            this.state.sortDirection = this.state.sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            this.state.sortColumn = field;
            this.state.sortDirection = 'asc';
        }

        // Sort data
        this.state.filteredData.sort((a, b) => {
            const aValue = this.getFieldValue(a, field);
            const bValue = this.getFieldValue(b, field);

            let comparison = 0;
            if (aValue < bValue) {
                comparison = -1;
            } else if (aValue > bValue) {
                comparison = 1;
            }

            return this.state.sortDirection === 'desc' ? comparison * -1 : comparison;
        });

        this.render();
        this.updateSortIndicators();
    }

    /**
     * Render table
     */
    render() {
        const $tbody = $(this.options.selector).find('#table-body');

        // Get current page data
        const startIndex = (this.state.currentPage - 1) * this.options.pageSize;
        const endIndex = startIndex + this.options.pageSize;
        const pageData = this.state.filteredData.slice(startIndex, endIndex);

        // Check for empty data
        if (pageData.length === 0) {
            $tbody.html(`
                <tr>
                    <td colspan="${this.options.columns.length}" class="text-center">
                        ${this.options.emptyMessage}
                    </td>
                </tr>
            `);
            return;
        }

        // Render rows
        let html = '';
        pageData.forEach((row, index) => {
            html += '<tr data-index="' + (startIndex + index) + '">';

            this.options.columns.forEach(column => {
                const value = this.getFieldValue(row, column.field);
                const rendered = this.renderCell(value, column, row);
                html += `<td>${rendered}</td>`;
            });

            html += '</tr>';
        });

        $tbody.html(html);

        // Update pagination
        this.updatePagination();
    }

    /**
     * Render cell
     * @param {any} value - Cell value
     * @param {object} column - Column definition
     * @param {object} row - Row data
     * @returns {string} Rendered HTML
     */
    renderCell(value, column, row) {
        // Use custom renderer if provided
        if (column.renderer && typeof column.renderer === 'function') {
            return column.renderer(value, row);
        }

        // Use global cell renderer if provided
        if (this.options.cellRenderer && typeof this.options.cellRenderer === 'function') {
            return this.options.cellRenderer(value, column, row);
        }

        // Default rendering
        if (value === null || value === undefined) {
            return '-';
        }

        return String(value);
    }

    /**
     * Get field value from row
     * @param {object} row - Row data
     * @param {string} field - Field name (supports nested paths)
     * @returns {any} Field value
     */
    getFieldValue(row, field) {
        return getNestedProperty(row, field);
    }

    /**
     * Go to specific page
     * @param {number} page - Page number
     */
    goToPage(page) {
        if (page < 1 || page > this.state.totalPages) {
            return;
        }
        this.state.currentPage = page;
        this.render();
    }

    /**
     * Go to next page
     */
    nextPage() {
        if (this.state.currentPage < this.state.totalPages) {
            this.state.currentPage++;
            this.render();
        }
    }

    /**
     * Go to previous page
     */
    previousPage() {
        if (this.state.currentPage > 1) {
            this.state.currentPage--;
            this.render();
        }
    }

    /**
     * Calculate pagination
     */
    calculatePagination() {
        this.state.totalPages = Math.ceil(this.state.filteredData.length / this.options.pageSize);
        if (this.state.totalPages === 0) {
            this.state.totalPages = 1;
        }

        // Adjust current page if out of range
        if (this.state.currentPage > this.state.totalPages) {
            this.state.currentPage = this.state.totalPages;
        }
    }

    /**
     * Update pagination controls
     */
    updatePagination() {
        const $container = $(this.options.selector);

        // Update page info
        $container.find('.page-info').text(
            `Page ${this.state.currentPage} of ${this.state.totalPages} (${this.state.filteredData.length} records)`
        );

        // Update button states
        $container.find('#first-page, #prev-page').prop('disabled', this.state.currentPage === 1);
        $container.find('#last-page, #next-page').prop('disabled', this.state.currentPage === this.state.totalPages);
    }

    /**
     * Update sort indicators
     */
    updateSortIndicators() {
        const $container = $(this.options.selector);

        // Remove all sort classes
        $container.find('th').removeClass('sort-asc sort-desc');

        // Add sort class to active column
        if (this.state.sortColumn) {
            const $activeHeader = $container.find(`th[data-field="${this.state.sortColumn}"]`);
            $activeHeader.addClass(`sort-${this.state.sortDirection}`);
        }
    }

    /**
     * Get request parameters
     * @returns {object} Request parameters
     */
    getRequestParams() {
        return {
            page: this.state.currentPage,
            per_page: this.options.pageSize,
            sort: this.state.sortColumn,
            order: this.state.sortDirection,
            filters: this.state.filters
        };
    }

    /**
     * Get cache key
     * @returns {string} Cache key
     */
    getCacheKey() {
        return `table:${this.options.dataSource}:${JSON.stringify(this.getRequestParams())}`;
    }

    /**
     * Check if cached data is stale
     * @param {object} cached - Cached data object
     * @returns {boolean} Is stale
     */
    isStale(cached) {
        const cacheDuration = CACHE_DURATION.SHORT * 1000; // 30 seconds
        return Date.now() - cached.timestamp > cacheDuration;
    }

    /**
     * Set loading state
     * @param {boolean} loading - Loading state
     */
    setLoading(loading) {
        this.state.loading = loading;
        const $tbody = $(this.options.selector).find('#table-body');

        if (loading) {
            $tbody.html(`
                <tr>
                    <td colspan="${this.options.columns.length}" class="text-center">
                        <div class="loading-spinner"></div>
                        <p>${this.options.loadingMessage}</p>
                    </td>
                </tr>
            `);
        }
    }

    /**
     * Show error
     * @param {Error} error - Error object
     */
    showError(error) {
        const $tbody = $(this.options.selector).find('#table-body');
        $tbody.html(`
            <tr>
                <td colspan="${this.options.columns.length}" class="text-center">
                    <div class="error-state">
                        <p>Error loading data: ${this.escapeHTML(error.message)}</p>
                    </div>
                </td>
            </tr>
        `);
    }

    /**
     * Refresh data
     */
    refresh() {
        this.loadData(true);
    }

    /**
     * Update table data
     * @param {array} data - New data
     */
    updateData(data) {
        this.options.dataSource = data;
        this.loadData();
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
     * Destroy table
     */
    destroy() {
        const $container = $(this.options.selector);
        $container.off();
        $container.html('');
        this.cache.clear();
    }
}