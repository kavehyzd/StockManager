import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    connect() {
        console.log('Delete modal controller connected');
        // Close modal on escape key
        this.boundHandleEscape = this.handleEscape.bind(this);
        document.addEventListener('keydown', this.boundHandleEscape);
        
        // Find modal element
        this.modalElement = document.querySelector('[data-delete-modal]');
        if (!this.modalElement) {
            console.error('Delete modal element not found');
        }
    }

    disconnect() {
        document.removeEventListener('keydown', this.boundHandleEscape);
    }

    open(event) {
        console.log('Delete modal open called');
        event.preventDefault();
        event.stopPropagation();
        
        // Find modal if not already found
        if (!this.modalElement) {
            this.modalElement = document.querySelector('[data-delete-modal]');
        }
        
        if (!this.modalElement) {
            console.error('Delete modal element not found');
            return;
        }
        
        // Get data from the button that triggered the modal
        const button = event.currentTarget;
        const action = button.dataset.deleteAction || button.dataset.deleteUrl || '';
        const title = button.dataset.deleteTitle || 'تایید حذف';
        let message = button.dataset.deleteMessage || 'آیا مطمئن هستید که می‌خواهید این مورد را حذف کنید؟ این عملیات قابل بازگشت نیست.';
        const itemName = button.dataset.deleteItemName || '';
        const csrfToken = button.dataset.deleteCsrf || button.dataset.deleteToken || '';

        // Get form, title, and message elements
        const form = this.modalElement.querySelector('[data-delete-modal-target="form"]');
        const titleEl = this.modalElement.querySelector('[data-delete-modal-target="title"]');
        const messageEl = this.modalElement.querySelector('[data-delete-modal-target="message"]');

        // Set form action
        if (form && action) {
            form.action = action;
            form.method = 'POST';
        }

        // Set CSRF token
        if (form && csrfToken) {
            const csrfInput = form.querySelector('input[name="_token"]');
            if (csrfInput) {
                csrfInput.value = csrfToken;
            }
        }

        // Set title and message
        if (titleEl) {
            titleEl.textContent = title;
        }
        if (messageEl) {
            // Replace placeholder if exists
            if (itemName) {
                message = message.replace(/\{\{item\}\}/g, itemName);
            }
            messageEl.textContent = message;
        }

        // Show modal
        this.modalElement.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        
        // Focus on confirm button after animation
        setTimeout(() => {
            const confirmButton = this.modalElement.querySelector('[data-delete-modal-target="confirmButton"]');
            if (confirmButton) {
                confirmButton.focus();
            }
        }, 100);
    }

    close() {
        if (this.modalElement) {
            this.modalElement.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    confirm() {
        if (this.modalElement) {
            const form = this.modalElement.querySelector('[data-delete-modal-target="form"]');
            if (form) {
                form.submit();
            }
        }
    }

    handleEscape(event) {
        if (event.key === 'Escape' && this.modalElement && !this.modalElement.classList.contains('hidden')) {
            this.close();
        }
    }

    // Close modal when clicking on backdrop
    backdropClick(event) {
        if (event.target === event.currentTarget) {
            this.close();
        }
    }
}
