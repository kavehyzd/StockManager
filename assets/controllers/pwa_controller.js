import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['installButton', 'installBanner'];
    static values = {
        installed: Boolean
    }

    connect() {
        this.deferredPrompt = null;
        
        // Check if already installed
        if (window.matchMedia('(display-mode: standalone)').matches || 
            window.navigator.standalone === true) {
            this.installedValue = true;
            this.hideInstallPrompt();
            return;
        }

        // Check if user dismissed the prompt recently (within 7 days)
        const dismissedTime = localStorage.getItem('pwa-install-dismissed');
        if (dismissedTime && (Date.now() - parseInt(dismissedTime)) < 7 * 24 * 60 * 60 * 1000) {
            // Don't show if dismissed within last 7 days
            return;
        }

        // Listen for beforeinstallprompt event (Chrome, Edge, etc.)
        const handleBeforeInstallPrompt = (e) => {
            e.preventDefault();
            this.deferredPrompt = e;
            // Show banner after a short delay
            setTimeout(() => {
                this.showInstallPrompt();
            }, 2000);
        };
        
        window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt);

        // Check if app is already installed
        const handleAppInstalled = () => {
            this.installedValue = true;
            this.hideInstallPrompt();
            this.deferredPrompt = null;
            localStorage.removeItem('pwa-install-dismissed');
        };
        
        window.addEventListener('appinstalled', handleAppInstalled);

        // For iOS Safari - show manual instructions
        const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent);
        const isSafari = /Safari/.test(navigator.userAgent) && !/Chrome/.test(navigator.userAgent);
        
        if (isIOS && isSafari && !window.navigator.standalone) {
            // Show banner for iOS after delay
            setTimeout(() => {
                this.showInstallPrompt();
            }, 3000);
        }
    }

    showInstallPrompt() {
        if (this.installedValue) {
            return;
        }

        if (this.hasInstallBannerTarget) {
            this.installBannerTarget.classList.remove('hidden');
            this.installBannerTarget.classList.add('animate-slide-down');
        }
        
        // Find install button in header (it's outside the controller element)
        const button = document.querySelector('[data-pwa-target="installButton"]');
        if (button) {
            button.classList.remove('hidden');
        }
    }

    hideInstallPrompt() {
        if (this.hasInstallBannerTarget) {
            this.installBannerTarget.classList.add('hidden');
        }
        
        const button = document.querySelector('[data-pwa-target="installButton"]');
        if (button) {
            button.classList.add('hidden');
        }
    }

    async install() {
        if (this.deferredPrompt) {
            // Show the install prompt
            this.deferredPrompt.prompt();

            // Wait for the user to respond to the prompt
            const { outcome } = await this.deferredPrompt.userChoice;

            if (outcome === 'accepted') {
                console.log('User accepted the install prompt');
                this.hideInstallPrompt();
            } else {
                console.log('User dismissed the install prompt');
            }

            // Clear the deferredPrompt
            this.deferredPrompt = null;
        } else {
            // Fallback: show manual install instructions
            this.showManualInstructions();
        }
    }

    dismiss() {
        this.hideInstallPrompt();
        // Store dismissal in localStorage
        localStorage.setItem('pwa-install-dismissed', Date.now().toString());
    }

    showManualInstructions() {
        const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent);
        const isAndroid = /Android/.test(navigator.userAgent);
        const isSafari = /Safari/.test(navigator.userAgent) && !/Chrome/.test(navigator.userAgent);

        let message = '';
        if (isIOS && isSafari) {
            message = 'برای نصب:\n1. روی دکمه Share (اشتراک‌گذاری) در پایین صفحه کلیک کنید\n2. "Add to Home Screen" را انتخاب کنید\n3. "Add" را بزنید';
        } else if (isAndroid) {
            message = 'برای نصب:\n1. روی منوی مرورگر (سه نقطه) کلیک کنید\n2. "Add to Home Screen" یا "Install App" را انتخاب کنید\n3. "Install" را بزنید';
        } else {
            message = 'برای نصب:\n1. روی آیکون نصب (➕) در نوار آدرس مرورگر کلیک کنید\n2. یا از منوی مرورگر گزینه "Install App" را انتخاب کنید';
        }

        alert(message);
    }
}

