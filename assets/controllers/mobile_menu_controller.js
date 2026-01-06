import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['sidebar', 'overlay', 'menuButton'];

    connect() {
        // اطمینان از اینکه در دسکتاپ منو همیشه نمایش داده می‌شود
        this.handleResize();
        window.addEventListener('resize', () => this.handleResize());
        
        // بستن منو با کلیک روی overlay
        if (this.hasOverlayTarget) {
            this.overlayTarget.addEventListener('click', () => {
                this.close();
            });
        }

        // بستن منو با کلیک روی لینک‌های منو
        const menuLinks = this.sidebarTarget.querySelectorAll('a');
        menuLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 1024) { // فقط در موبایل
                    this.close();
                }
            });
        });
    }

    handleResize() {
        if (window.innerWidth >= 1024) {
            // در دسکتاپ: منو همیشه نمایش داده می‌شود
            this.sidebarTarget.classList.remove('translate-x-full');
            if (this.hasOverlayTarget) {
                this.overlayTarget.classList.add('hidden');
            }
            document.body.style.overflow = '';
        } else {
            // در موبایل: منو مخفی است
            if (!this.sidebarTarget.classList.contains('translate-x-full')) {
                this.sidebarTarget.classList.add('translate-x-full');
            }
        }
    }

    toggle() {
        // فقط در موبایل کار کند
        if (window.innerWidth >= 1024) {
            return;
        }
        
        if (this.sidebarTarget.classList.contains('translate-x-full')) {
            this.open();
        } else {
            this.close();
        }
    }

    open() {
        // فقط در موبایل کار کند
        if (window.innerWidth >= 1024) {
            return;
        }
        
        this.sidebarTarget.classList.remove('translate-x-full');
        if (this.hasOverlayTarget) {
            this.overlayTarget.classList.remove('hidden');
        }
        document.body.style.overflow = 'hidden';
    }

    close() {
        // فقط در موبایل کار کند
        if (window.innerWidth >= 1024) {
            return;
        }
        
        this.sidebarTarget.classList.add('translate-x-full');
        if (this.hasOverlayTarget) {
            this.overlayTarget.classList.add('hidden');
        }
        document.body.style.overflow = '';
    }
}

