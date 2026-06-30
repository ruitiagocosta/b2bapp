// ========================================
// MODAL MANAGER - Generic Modal Dialog System
// ========================================

class ModalManager {
    constructor(eventBus) {
        this.eventBus = eventBus || window.eventBus;
        this.container = null;
        this.activeModal = null;
        this.modalStack = [];

        this.init();
    }

    /**
     * Initialize modal system
     */
    init() {
        // Create container if it doesn't exist
        this.container = document.getElementById('modal-container');
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.id = 'modal-container';
            document.body.appendChild(this.container);
        }

        // Listen for modal events
        this.eventBus.on('modal:show', (options) => {
            this.show(options);
        });

        this.eventBus.on('modal:hide', () => {
            this.hide();
        });

        // Listen for keyboard events
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.activeModal) {
                this.hide();
            }
        });

        console.log('Modal Manager initialized');
    }

    /**
     * Show modal
     * @param {object} options - Modal options
     * @returns {object} Modal control object
     */
    show(options) {
        const modal = this.createModal(options);
        this.displayModal(modal);

        return {
            hide: () => this.hide(),
            update: (newOptions) => this.updateModal(newOptions),
            getModal: () => modal
        };
    }

    /**
     * Show confirmation modal
     * @param {string} message - Confirmation message
     * @param {function} onConfirm - Confirm callback
     * @param {function} onCancel - Cancel callback
     * @returns {object} Modal control object
     */
    confirm(message, onConfirm, onCancel = null) {
        return this.show({
            title: 'Confirm',
            content: message,
            buttons: [
                {
                    text: 'Cancel',
                    class: 'btn-secondary',
                    onClick: () => {
                        this.hide();
                        if (onCancel) onCancel();
                    }
                },
                {
                    text: 'Confirm',
                    class: 'btn-primary',
                    onClick: () => {
                        this.hide();
                        if (onConfirm) onConfirm();
                    }
                }
            ]
        });
    }

    /**
     * Show alert modal
     * @param {string} title - Alert title
     * @param {string} message - Alert message
     * @returns {object} Modal control object
     */
    alert(title, message) {
        return this.show({
            title,
            content: message,
            buttons: [
                {
                    text: 'OK',
                    class: 'btn-primary',
                    onClick: () => this.hide()
                }
            ]
        });
    }

    /**
     * Show form modal
     * @param {object} options - Modal options with form
     * @returns {object} Modal control object
     */
    showForm(options) {
        const {
            title = 'Form',
            formHTML = '',
            onSubmit = null,
            onCancel = null
        } = options;

        return this.show({
            title,
            content: formHTML,
            buttons: [
                {
                    text: 'Cancel',
                    class: 'btn-secondary',
                    onClick: () => {
                        this.hide();
                        if (onCancel) onCancel();
                    }
                },
                {
                    text: 'Submit',
                    class: 'btn-primary',
                    onClick: () => {
                        const formData = this.getFormData();
                        if (onSubmit) onSubmit(formData);
                    }
                }
            ]
        });
    }

    /**
     * Create modal object
     * @param {object} options - Modal options
     * @returns {object} Modal object
     */
    createModal(options) {
        const defaults = {
            title: 'Modal',
            content: '',
            size: 'medium', // small, medium, large
            buttons: [],
            closeOnOverlay: true,
            closeOnEscape: true,
            showClose: true,
            onShow: null,
            onHide: null,
            customClass: ''
        };

        const config = { ...defaults, ...options };

        return {
            id: `modal-${Date.now()}`,
            title: config.title,
            content: config.content,
            size: config.size,
            buttons: config.buttons,
            closeOnOverlay: config.closeOnOverlay,
            closeOnEscape: config.closeOnEscape,
            showClose: config.showClose,
            onShow: config.onShow,
            onHide: config.onHide,
            customClass: config.customClass,
            element: null
        };
    }

    /**
     * Display modal
     * @param {object} modal - Modal object
     */
    displayModal(modal) {
        // Hide current modal if exists
        if (this.activeModal) {
            this.modalStack.push(this.activeModal);
            this.hideModalElement(this.activeModal);
        }

        // Create modal element
        modal.element = this.createModalElement(modal);

        // Add to container
        this.container.appendChild(modal.element);

        // Set as active modal
        this.activeModal = modal;

        // Prevent body scroll
        document.body.style.overflow = 'hidden';

        // Focus on modal
        setTimeout(() => {
            modal.element.focus();
        }, 100);

        // Call onShow callback
        if (modal.onShow && typeof modal.onShow === 'function') {
            modal.onShow();
        }

        // Emit modal shown event
        this.eventBus.emit('modal:shown', modal);
    }

    /**
     * Create modal DOM element
     * @param {object} modal - Modal object
     * @returns {HTMLElement} Modal element
     */
    createModalElement(modal) {
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        overlay.tabIndex = -1;

        // Add custom class if provided
        if (modal.customClass) {
            overlay.classList.add(modal.customClass);
        }

        const content = document.createElement('div');
        content.className = `modal-content modal-${modal.size}`;

        // Create modal HTML
        content.innerHTML = this.getModalHTML(modal);

        overlay.appendChild(content);

        // Add event listeners
        this.setupModalEventListeners(overlay, modal);

        return overlay;
    }

    /**
     * Get modal HTML
     * @param {object} modal - Modal object
     * @returns {string} HTML string
     */
    getModalHTML(modal) {
        let html = `
            <div class="modal-header">
                <h3 class="modal-title">${this.escapeHTML(modal.title)}</h3>
        `;

        if (modal.showClose) {
            html += `<button class="modal-close" aria-label="Close modal">&times;</button>`;
        }

        html += `</div>
            <div class="modal-body">
                ${modal.content}
            </div>`;

        if (modal.buttons && modal.buttons.length > 0) {
            html += '<div class="modal-footer">';
            modal.buttons.forEach(button => {
                const btnClass = button.class || 'btn-primary';
                html += `<button class="btn-modal ${btnClass}" data-action="modal-button">${this.escapeHTML(button.text)}</button>`;
            });
            html += '</div>';
        }

        return html;
    }

    /**
     * Setup modal event listeners
     * @param {HTMLElement} element - Modal element
     * @param {object} modal - Modal object
     */
    setupModalEventListeners(element, modal) {
        // Close button
        const closeBtn = element.querySelector('.modal-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => this.hide());
        }

        // Overlay click
        if (modal.closeOnOverlay) {
            element.addEventListener('click', (e) => {
                if (e.target === element) {
                    this.hide();
                }
            });
        }

        // Button clicks
        const buttons = element.querySelectorAll('[data-action="modal-button"]');
        buttons.forEach((btn, index) => {
            btn.addEventListener('click', () => {
                if (modal.buttons[index] && modal.buttons[index].onClick) {
                    modal.buttons[index].onClick();
                }
            });
        });
    }

    /**
     * Update active modal
     * @param {object} options - New modal options
     */
    updateModal(options) {
        if (!this.activeModal) {
            return;
        }

        // Update modal properties
        Object.assign(this.activeModal, options);

        // Re-render modal
        const newElement = this.createModalElement(this.activeModal);
        this.container.replaceChild(newElement, this.activeModal.element);
        this.activeModal.element = newElement;
    }

    /**
     * Hide current modal
     */
    hide() {
        if (!this.activeModal) {
            return;
        }

        const modal = this.activeModal;

        // Call onHide callback
        if (modal.onHide && typeof modal.onHide === 'function') {
            modal.onHide();
        }

        // Remove from DOM
        this.hideModalElement(modal);

        // Show previous modal from stack
        if (this.modalStack.length > 0) {
            const previousModal = this.modalStack.pop();
            this.activeModal = previousModal;
            previousModal.element.style.display = 'flex';
        } else {
            this.activeModal = null;
        }

        // Restore body scroll
        if (!this.activeModal) {
            document.body.style.overflow = '';
        }

        // Emit modal hidden event
        this.eventBus.emit('modal:hidden', modal);
    }

    /**
     * Hide modal element
     * @param {object} modal - Modal object
     */
    hideModalElement(modal) {
        if (modal.element && modal.element.parentNode) {
            modal.element.parentNode.removeChild(modal.element);
        }
    }

    /**
     * Get form data from modal
     * @returns {object} Form data
     */
    getFormData() {
        if (!this.activeModal) {
            return {};
        }

        const formData = {};
        const form = this.activeModal.element.querySelector('form');

        if (form) {
            const inputs = form.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                if (input.type === 'checkbox') {
                    formData[input.name] = input.checked;
                } else if (input.type === 'radio') {
                    if (input.checked) {
                        formData[input.name] = input.value;
                    }
                } else {
                    formData[input.name] = input.value;
                }
            });
        }

        return formData;
    }

    /**
     * Check if modal is active
     * @returns {boolean} Is modal active
     */
    isActive() {
        return this.activeModal !== null;
    }

    /**
     * Get active modal
     * @returns {object|null} Active modal object
     */
    getActiveModal() {
        return this.activeModal;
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
        this.hide();
        this.modalStack = [];
        this.activeModal = null;
        this.eventBus = null;
        this.container = null;
    }
}

// Create global modal manager instance
if (typeof window !== 'undefined') {
    window.modalManager = new ModalManager(window.eventBus);
}