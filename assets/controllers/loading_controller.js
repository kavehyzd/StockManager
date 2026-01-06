import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['spinner', 'content'];
    static values = { loading: Boolean };

    connect() {
        // پنهان کردن لودینگ بعد از لود کامل صفحه
        this.hideLoadingAfterLoad();
        
        // برای Turbo navigation (غیرفعال شده)
        // if (!this._turboListenerAdded) {
        //     document.addEventListener('turbo:load', () => {
        //         this.hideLoadingAfterLoad();
        //     });
        //     this._turboListenerAdded = true;
        // }
    }

    hideLoadingAfterLoad() {
        if (document.readyState === 'complete') {
            setTimeout(() => {
            this.hideLoading();
            }, 100);
        } else {
            const handleLoad = () => {
                setTimeout(() => {
                    this.hideLoading();
                }, 300);
            };
            
            // استفاده از once برای جلوگیری از اجرای دوبار
            if (!this._loadHandlerAdded) {
                window.addEventListener('load', handleLoad, { once: true });
                this._loadHandlerAdded = true;
            }
        }
    }

    showLoading() {
        if (this.hasSpinnerTarget) {
            this.spinnerTarget.classList.remove('hidden');
            this.spinnerTarget.classList.add('flex');
        }
        if (this.hasContentTarget) {
            this.contentTarget.classList.add('opacity-50', 'pointer-events-none');
        }
    }

    hideLoading() {
        if (this.hasSpinnerTarget) {
            this.spinnerTarget.classList.add('opacity-0');
            setTimeout(() => {
                this.spinnerTarget.classList.add('hidden');
                this.spinnerTarget.classList.remove('flex', 'opacity-0');
            }, 300);
        }
        if (this.hasContentTarget) {
            this.contentTarget.classList.remove('opacity-50', 'pointer-events-none');
        }
    }

    toggle() {
        if (this.loadingValue) {
            this.hideLoading();
        } else {
            this.showLoading();
        }
        this.loadingValue = !this.loadingValue;
    }
}

