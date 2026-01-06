import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = [
        'searchInput',
        'searchResults',
        'productInfo',
        'productName',
        'productBarcode',
        'totalQuantity',
        'barcodeSection',
        'barcodeInput',
        'countForm',
        'quantityInput',
        'warehouseInput',
        'historySection',
        'historyList',
        'loadingOverlay',
        'messageContainer'
    ];

    static values = {
        productId: Number,
        searchUrl: String,
        historyUrl: String,
        saveBarcodeUrl: String,
        saveCountUrl: String,
        warehousesUrl: String,
        isAdmin: Boolean,
        csrfToken: String
    };

    connect() {
        this.searchUrl = '/inventory/search';
        this.historyUrl = '/inventory/product';
        this.saveBarcodeUrl = '/inventory/save-barcode';
        this.saveCountUrl = '/inventory/save-count';
        this.warehousesUrl = '/inventory/warehouses';
        this.deleteCounterUrl = '/inventory/counter';
        
        // Enter key support for search
        if (this.hasSearchInputTarget) {
            this.searchInputTarget.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.search();
                }
            });
        }

        // Enter key support for barcode
        if (this.hasBarcodeInputTarget) {
            this.barcodeInputTarget.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.saveBarcode();
                }
            });
        }

        // Enter key support for count form
        if (this.hasQuantityInputTarget) {
            this.quantityInputTarget.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.warehouseInputTarget.focus();
                }
            });
        }

        if (this.hasWarehouseInputTarget) {
            this.warehouseInputTarget.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.saveCount();
                }
            });
        }
    }

    async search() {
        const query = this.searchInputTarget.value.trim();
        
        if (!query) {
            this.showMessage('لطفاً نام یا بارکد محصول را وارد کنید', 'error');
            return;
        }

        this.showLoading();

        try {
            const formData = new FormData();
            formData.append('query', query);

            const response = await fetch(this.searchUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await response.json();

            if (data.success && data.products.length > 0) {
                if (data.products.length === 1) {
                    // اگر فقط یک محصول پیدا شد، مستقیماً انتخاب کن
                    this.selectProduct(data.products[0]);
                } else {
                    // نمایش لیست نتایج
                    this.showSearchResults(data.products);
                }
            } else {
                this.showMessage('محصولی یافت نشد', 'error');
                this.hideSearchResults();
            }
        } catch (error) {
            this.showMessage('خطا در جستجو: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    showSearchResults(products) {
        let html = '<div class="space-y-2">';
        products.forEach(product => {
            html += `
                <div class="p-3 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer transition-colors"
                     data-action="click->inventory#selectProductFromList"
                     data-product-id="${product.id}"
                     data-product-name="${this.escapeHtml(product.name)}"
                     data-product-barcode="${product.barcode || ''}">
                    <div class="font-medium text-gray-800 dark:text-white">${this.escapeHtml(product.name)}</div>
                    ${product.barcode ? `<div class="text-xs text-gray-500 dark:text-gray-400 mt-1">بارکد: ${this.escapeHtml(product.barcode)}</div>` : ''}
                </div>
            `;
        });
        html += '</div>';
        
        this.searchResultsTarget.innerHTML = html;
        this.searchResultsTarget.classList.remove('hidden');
    }

    selectProductFromList(event) {
        const element = event.currentTarget;
        const product = {
            id: parseInt(element.dataset.productId),
            name: element.dataset.productName,
            barcode: element.dataset.productBarcode || null
        };
        this.selectProduct(product);
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    hideSearchResults() {
        this.searchResultsTarget.classList.add('hidden');
        this.searchResultsTarget.innerHTML = '';
    }

    selectProduct(product, event = null) {
        if (typeof product === 'object') {
            this.productIdValue = product.id;
        } else {
            // اگر از event آمده باشد
            const element = event ? event.currentTarget : product;
            this.productIdValue = parseInt(element.dataset.productId);
            product = {
                id: this.productIdValue,
                name: element.dataset.productName,
                barcode: element.dataset.productBarcode || null
            };
        }

        this.productNameTarget.textContent = product.name;
        this.productBarcodeTarget.textContent = product.barcode || 'ثبت نشده';
        
        // نمایش/مخفی کردن بخش بارکد
        if (!product.barcode) {
            this.barcodeSectionTarget.classList.remove('hidden');
            this.countFormTarget.classList.add('hidden');
        } else {
            this.barcodeSectionTarget.classList.add('hidden');
            this.countFormTarget.classList.remove('hidden');
        }

        this.productInfoTarget.classList.remove('hidden');
        this.hideSearchResults();
        
        // بارگذاری تاریخچه
        this.loadHistory();
    }

    async loadHistory() {
        if (!this.productIdValue) return;

        this.showLoading();

        try {
            const response = await fetch(`${this.historyUrl}/${this.productIdValue}/history`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await response.json();

            if (data.success) {
                this.totalQuantityTarget.textContent = data.totalQuantity || 0;
                this.displayHistory(data.history);
            }
        } catch (error) {
            this.showMessage('خطا در بارگذاری تاریخچه', 'error');
        } finally {
            this.hideLoading();
        }
    }

    displayHistory(history) {
        if (history.length === 0) {
            this.historyListTarget.innerHTML = '<p class="text-gray-500 dark:text-gray-400 text-sm">هیچ شمارشی ثبت نشده است</p>';
        } else {
            let html = '';
            history.forEach(item => {
                const deleteButton = this.isAdminValue ? `
                    <button 
                        type="button"
                        data-action="click->inventory#deleteCounter"
                        data-counter-id="${item.id}"
                        class="px-3 py-1.5 text-xs bg-red-500 hover:bg-red-600 text-white rounded-lg transition-all duration-200 transform hover:scale-105 active:scale-95">
                        حذف
                    </button>
                ` : '';
                
                html += `
                    <div class="p-3 border border-gray-200 dark:border-gray-700 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="font-medium text-gray-800 dark:text-white">${item.quantity} عدد</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    انبار: ${this.escapeHtml(item.warehouse.name)} (${this.escapeHtml(item.warehouse.code)})
                                </div>
                            </div>
                            <div class="text-left flex items-center space-x-3 space-x-reverse">
                                <div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">${this.escapeHtml(item.user.displayName || item.user.username)}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">${this.escapeHtml(item.createdAt)}</div>
                                </div>
                                ${deleteButton}
                            </div>
                        </div>
                    </div>
                `;
            });
            this.historyListTarget.innerHTML = html;
        }
        
        this.historySectionTarget.classList.remove('hidden');
    }

    async saveBarcode() {
        if (!this.productIdValue) {
            this.showMessage('لطفاً ابتدا محصول را انتخاب کنید', 'error');
            return;
        }

        const barcode = this.barcodeInputTarget.value.trim();
        
        if (!barcode) {
            this.showMessage('لطفاً بارکد را وارد کنید', 'error');
            return;
        }

        this.showLoading();

        try {
            const formData = new FormData();
            formData.append('productId', this.productIdValue);
            formData.append('barcode', barcode);

            const response = await fetch(this.saveBarcodeUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await response.json();

            if (data.success) {
                this.showMessage('بارکد با موفقیت ثبت شد', 'success');
                this.productBarcodeTarget.textContent = barcode;
                this.barcodeSectionTarget.classList.add('hidden');
                this.countFormTarget.classList.remove('hidden');
                this.barcodeInputTarget.value = '';
            } else {
                this.showMessage(data.message || 'خطا در ثبت بارکد', 'error');
            }
        } catch (error) {
            this.showMessage('خطا در ثبت بارکد: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    async saveCount() {
        if (!this.productIdValue) {
            this.showMessage('لطفاً ابتدا محصول را انتخاب کنید', 'error');
            return;
        }

        const quantity = parseInt(this.quantityInputTarget.value);
        const warehouseCode = this.warehouseInputTarget.value.trim();

        if (!quantity || quantity <= 0) {
            this.showMessage('لطفاً تعداد معتبر وارد کنید', 'error');
            return;
        }

        if (!warehouseCode) {
            this.showMessage('لطفاً کد انبار را وارد کنید', 'error');
            return;
        }

        this.showLoading();

        try {
            const formData = new FormData();
            formData.append('productId', this.productIdValue);
            formData.append('quantity', quantity);
            formData.append('warehouseCode', warehouseCode);

            const response = await fetch(this.saveCountUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await response.json();

            if (data.success) {
                this.showMessage('شمارش با موفقیت ثبت شد', 'success');
                this.quantityInputTarget.value = '';
                this.warehouseInputTarget.value = '';
                this.quantityInputTarget.focus();
                
                // بارگذاری مجدد تاریخچه
                this.loadHistory();
            } else {
                this.showMessage(data.message || 'خطا در ثبت شمارش', 'error');
            }
        } catch (error) {
            this.showMessage('خطا در ثبت شمارش: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    showLoading() {
        if (this.hasLoadingOverlayTarget) {
            this.loadingOverlayTarget.classList.remove('hidden');
        }
    }

    hideLoading() {
        if (this.hasLoadingOverlayTarget) {
            this.loadingOverlayTarget.classList.add('hidden');
        }
    }

    async deleteCounter(event) {
        if (!this.isAdminValue) {
            return;
        }

        const counterId = event.currentTarget.dataset.counterId;
        
        if (!confirm('آیا از حذف این شمارش اطمینان دارید؟')) {
            return;
        }

        this.showLoading();

        try {
            const formData = new FormData();
            formData.append('_token', this.csrfTokenValue || '');

            const response = await fetch(`${this.deleteCounterUrl}/${counterId}/delete`, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await response.json();

            if (data.success) {
                this.showMessage('شمارش با موفقیت حذف شد', 'success');
                if (data.totalQuantity !== undefined) {
                    this.totalQuantityTarget.textContent = data.totalQuantity || 0;
                }
                // بارگذاری مجدد تاریخچه
                this.loadHistory();
            } else {
                this.showMessage(data.message || 'خطا در حذف شمارش', 'error');
            }
        } catch (error) {
            this.showMessage('خطا در حذف شمارش: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    showMessage(message, type = 'info') {
        const colors = {
            success: 'bg-green-500',
            error: 'bg-red-500',
            info: 'bg-blue-500'
        };

        const color = colors[type] || colors.info;
        
        this.messageContainerTarget.innerHTML = `
            <div class="${color} text-white px-6 py-3 rounded-lg shadow-lg">
                ${message}
            </div>
        `;
        this.messageContainerTarget.classList.remove('hidden');

        setTimeout(() => {
            this.messageContainerTarget.classList.add('hidden');
        }, 3000);
    }
}

