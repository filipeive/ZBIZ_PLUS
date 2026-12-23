@push('styles')
    <style>
        .filter-option.active {
            background-color: #0284c7 !important;
            color: #ffffff !important;
            border-color: #0284c7 !important;
        }
        .cart-item {
            padding: 0.75rem;
            border-radius: 0.875rem;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            transition: all 0.2s ease;
        }
        .dark .cart-item {
            background: rgba(30, 41, 59, 0.55);
            border-color: #334155;
            color: #f8fafc;
        }
        .cart-item:hover {
            border-color: #0284c7;
        }
        .cart-item.has-discount {
            border-left: 3px solid #f59e0b;
        }
        .quantity-controls {
            display: inline-flex;
            align-items: center;
            border-radius: 0.5rem;
            overflow: hidden;
            border: 1px solid #cbd5e1;
            background: #f1f5f9;
        }
        .dark .quantity-controls {
            border-color: #475569;
            background: #0f172a;
        }
        .quantity-btn {
            width: 26px;
            height: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e2e8f0;
            color: #0f172a;
            font-weight: bold;
            font-size: 13px;
            border: none;
            cursor: pointer;
            transition: background 0.15s;
        }
        .dark .quantity-btn {
            background: #1e293b;
            color: #f8fafc;
        }
        .quantity-btn:hover {
            background: #0284c7;
            color: #ffffff;
        }
        .quantity-input {
            width: 38px;
            height: 26px;
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            border: none;
            background: transparent;
            color: inherit;
        }
        .product-item.hidden {
            display: none !important;
        }
        .fade-in {
            animation: fadeInItem 0.2s ease-out;
        }
        @keyframes fadeInItem {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @media (min-width: 1024px) {
            .sales-workspace-grid {
                display: grid !important;
                grid-template-columns: repeat(12, minmax(0, 1fr)) !important;
                align-items: start !important;
            }
            .sales-catalog-col {
                grid-column: 1 / span 7 !important;
                min-width: 0 !important;
            }
            #mobile-cart-sider.sales-cart-col {
                display: block !important;
                position: static !important;
                inset: auto !important;
                top: auto !important;
                right: auto !important;
                bottom: auto !important;
                left: auto !important;
                z-index: auto !important;
                grid-column: 8 / span 5 !important;
                width: auto !important;
                min-width: 0 !important;
                background: transparent !important;
                -webkit-backdrop-filter: none !important;
                backdrop-filter: none !important;
            }
            #mobile-cart-sider-panel.sales-cart-panel {
                position: static !important;
                width: 100% !important;
                max-width: none !important;
                height: auto !important;
                margin-left: 0 !important;
                overflow: visible !important;
                border-radius: 1rem !important;
            }
            #cart-actions-footer.sales-cart-actions {
                position: static !important;
                bottom: auto !important;
                z-index: auto !important;
            }
        }
        @media (max-width: 1023.98px) {
            #mobile-cart-sider.sales-cart-col {
                position: fixed;
                top: 0;
                right: 0;
                bottom: 68px;
                left: 0;
                z-index: 50;
                background-color: rgba(2, 6, 23, 0.62) !important;
                -webkit-backdrop-filter: blur(4px);
                backdrop-filter: blur(4px);
            }
            #mobile-cart-sider-panel.sales-cart-panel {
                width: 100%;
                max-width: 28rem;
                margin-left: auto;
                height: 100%;
                overflow-y: auto;
                box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);
            }
            #cart-actions-footer.sales-cart-actions {
                position: sticky;
                bottom: 0;
                z-index: 10;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        // C13 SEC-14: nomes vêm de dados escritos pelos utilizadores; escapar antes de os pôr em innerHTML.
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        document.addEventListener('DOMContentLoaded', function() {
            let cart = [];
            let currentTypeFilter = 'all';
            let generalDiscount = {
                value: 0,
                type: 'fixed',
                reason: ''
            };

            const customersDirectory = @json(
                isset($customers)
                    ? $customers->map(fn($c) => ['name' => $c->name, 'phone' => $c->phone])->values()
                    : []
            );

            // ===== HELPERS DE MODAIS E SIDERS (TAILWIND PURO) =====
            function openOverlayModal(id) {
                const el = document.getElementById(id);
                if (!el) return;
                el.classList.remove('hidden');
                el.classList.add('flex');
                el.setAttribute('aria-hidden', 'false');
            }

            function closeOverlayModal(id) {
                const el = document.getElementById(id);
                if (!el) return;
                el.classList.add('hidden');
                el.classList.remove('flex');
                el.setAttribute('aria-hidden', 'true');
            }

            document.querySelectorAll('[data-close-modal]').forEach(btn => {
                btn.addEventListener('click', function() {
                    closeOverlayModal(this.getAttribute('data-close-modal'));
                });
            });

            ['editPricesModal', 'orderCreationOffcanvas', 'debtCreationOffcanvas'].forEach(modalId => {
                const modalEl = document.getElementById(modalId);
                if (modalEl) {
                    modalEl.addEventListener('click', function(e) {
                        if (e.target === modalEl) {
                            closeOverlayModal(modalId);
                        }
                    });
                }
            });

            // ===== SIDER MOBILE DO CARRINHO (< 1024px) =====
            const mobileCartSider = document.getElementById('mobile-cart-sider');
            const openMobileCartBtn = document.getElementById('open-mobile-cart-btn');
            const closeMobileCartBtn = document.getElementById('close-mobile-cart-btn');

            function openMobileCart() {
                if (!mobileCartSider || window.innerWidth >= 1024) return;
                mobileCartSider.classList.remove('hidden');
                mobileCartSider.classList.add('flex');
            }

            function closeMobileCart() {
                if (!mobileCartSider) return;
                mobileCartSider.classList.add('hidden');
                mobileCartSider.classList.remove('flex');
            }

            openMobileCartBtn?.addEventListener('click', openMobileCart);
            document.querySelectorAll('[data-open-mobile-cart]').forEach(btn => {
                btn.addEventListener('click', openMobileCart);
            });
            closeMobileCartBtn?.addEventListener('click', closeMobileCart);
            mobileCartSider?.addEventListener('click', function(e) {
                if (e.target === mobileCartSider && window.innerWidth < 1024) {
                    closeMobileCart();
                }
            });
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 1024) {
                    closeMobileCart();
                }
            });

            // ===== SISTEMA DE NOTIFICAÇÃO (TOAST) =====
            function showToast(message, type = 'success') {
                if (window.toast) {
                    window.toast(message, type);
                } else if (window.toastr) {
                    toastr[type](message);
                } else if (window.Swal) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: type === 'error' ? 'error' : (type === 'warning' ? 'warning' : 'success'),
                        title: message,
                        showConfirmButton: false,
                        timer: 2500
                    });
                } else {
                    console.log(`[Toast] ${type}: ${message}`);
                }
            }

            // ===== AUTO-PREENCHIMENTO DE CLIENTE =====
            const customerNameInput = document.getElementById('customer_name');
            const customerPhoneInput = document.getElementById('customer_phone');
            if (customerNameInput && customerPhoneInput) {
                customerNameInput.addEventListener('input', function() {
                    const typed = this.value.trim().toLowerCase();
                    const found = customersDirectory.find(c => (c.name || '').toLowerCase() === typed);
                    if (found && found.phone && !customerPhoneInput.value) {
                        customerPhoneInput.value = found.phone;
                    }
                });
            }

            // ===== FILTROS COMBINADOS (PESQUISA + CATEGORIA + TIPO) =====
            const productSearch = document.getElementById('product-search');
            const clearSearchBtn = document.getElementById('clear-search');
            const categoryFilter = document.getElementById('category-filter');

            if (clearSearchBtn && productSearch) {
                clearSearchBtn.addEventListener('click', function() {
                    productSearch.value = '';
                    applyCombinedFilters();
                    this.style.display = 'none';
                    productSearch.focus();
                });

                productSearch.addEventListener('input', function() {
                    clearSearchBtn.style.display = this.value.length > 0 ? 'block' : 'none';
                    applyCombinedFilters();
                });
            }

            if (categoryFilter) {
                categoryFilter.addEventListener('change', function() {
                    applyCombinedFilters();
                });
            }

            document.querySelectorAll('.filter-option').forEach(option => {
                option.addEventListener('click', function(e) {
                    e.preventDefault();
                    currentTypeFilter = this.dataset.filter || 'all';

                    document.querySelectorAll('.filter-option').forEach(opt => {
                        opt.classList.remove('active');
                    });
                    this.classList.add('active');
                    applyCombinedFilters();
                });
            });

            function applyCombinedFilters() {
                const search = (productSearch?.value || '').toLowerCase().trim();
                const selectedCategory = categoryFilter?.value || '';
                const products = document.querySelectorAll('.product-item');
                let visibleCount = 0;

                products.forEach(product => {
                    const name = product.dataset.name || '';
                    const sku = product.dataset.sku || '';
                    const type = product.dataset.type;
                    const categoryId = product.dataset.category || '';
                    const stock = parseInt(product.dataset.stock || 0);
                    const isPromo = product.dataset.promo === '1';
                    const minStock = 5;

                    const matchesSearch = !search || name.includes(search) || sku.includes(search);
                    const matchesCategory = !selectedCategory || categoryId === selectedCategory;

                    let matchesType = true;
                    switch (currentTypeFilter) {
                        case 'product':
                            matchesType = type === 'product';
                            break;
                        case 'service':
                            matchesType = type === 'service';
                            break;
                        case 'low-stock':
                            matchesType = type === 'product' && stock <= minStock;
                            break;
                        case 'promo':
                            matchesType = isPromo;
                            break;
                        default:
                            matchesType = true;
                    }

                    if (matchesSearch && matchesCategory && matchesType) {
                        product.style.display = 'block';
                        product.classList.remove('hidden');
                        visibleCount++;
                    } else {
                        product.style.display = 'none';
                        product.classList.add('hidden');
                    }
                });

                const noProductsMessage = document.getElementById('no-products-message');
                if (noProductsMessage) {
                    noProductsMessage.style.display = visibleCount === 0 ? 'block' : 'none';
                }

                updateStats();
            }

            function updateStats() {
                const visibleProducts = document.querySelectorAll('.product-item:not(.hidden)');
                const totalVisible = visibleProducts.length;

                let productsCount = 0;
                let servicesCount = 0;
                let lowStockCount = 0;

                visibleProducts.forEach(product => {
                    const type = product.dataset.type;
                    const stock = parseInt(product.dataset.stock || 0);
                    const minStock = 5;

                    if (type === 'product') {
                        productsCount++;
                        if (stock <= minStock) {
                            lowStockCount++;
                        }
                    } else {
                        servicesCount++;
                    }
                });

                const elTotal = document.getElementById('stats-total');
                const elProd = document.getElementById('stats-products');
                const elServ = document.getElementById('stats-services');
                const elLow = document.getElementById('stats-low-stock');

                if (elTotal) elTotal.textContent = totalVisible;
                if (elProd) elProd.textContent = productsCount;
                if (elServ) elServ.textContent = servicesCount;
                if (elLow) elLow.textContent = lowStockCount;
            }

            window.clearAllFilters = function() {
                if (productSearch) {
                    productSearch.value = '';
                    if (clearSearchBtn) clearSearchBtn.style.display = 'none';
                }
                if (categoryFilter) categoryFilter.value = '';
                currentTypeFilter = 'all';
                document.querySelectorAll('.filter-option').forEach(opt => opt.classList.remove('active'));
                const allOpt = document.querySelector('[data-filter="all"]');
                if (allOpt) allOpt.classList.add('active');
                applyCombinedFilters();
            };

            // ===== ADICIONAR PRODUTO AO CARRINHO =====
            document.querySelectorAll('.add-product-btn').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const productId = parseInt(this.getAttribute('data-id'));
                    const productName = this.getAttribute('data-name');
                    const productPrice = parseFloat(this.getAttribute('data-price'));
                    const originalPrice = parseFloat(this.getAttribute('data-original-price') || productPrice);
                    const productType = this.getAttribute('data-type');
                    const stockQuantity = parseInt(this.getAttribute('data-stock'));

                    if (productType === 'product') {
                        const currentItem = cart.find(item => item.product_id === productId);
                        const quantityInCart = currentItem ? currentItem.quantity : 0;

                        if (quantityInCart >= stockQuantity) {
                            showToast(`{{ __('sales.create.js.stock_insufficient') }} ${productName}`, 'error');
                            return;
                        }
                    }

                    const existingIndex = cart.findIndex(item => item.product_id === productId);
                    if (existingIndex !== -1) {
                        cart[existingIndex].quantity++;
                    } else {
                        cart.push({
                            product_id: productId,
                            name: productName,
                            unit_price: productPrice,
                            authorized_price: productPrice,
                            original_price: originalPrice,
                            quantity: 1,
                            type: productType,
                            stock: stockQuantity
                        });
                    }

                    updateCartDisplay();
                    showToast(`${productName} {{ __('sales.create.js.added') }}`, 'success');
                });
            });

            document.querySelectorAll('.product-card').forEach(card => {
                card.addEventListener('click', function(e) {
                    if (e.target.closest('button, a, input')) return;
                    const btn = this.querySelector('.add-product-btn');
                    if (btn && !btn.disabled) {
                        btn.click();
                    }
                });
            });

            // ===== CÁLCULOS TOTAIS & DESCONTOS =====
            function calculateTotals() {
                let subtotal = 0;
                let itemDiscountTotal = 0;
                let totalItems = 0;

                cart.forEach(item => {
                    const originalSubtotal = item.original_price * item.quantity;
                    const currentSubtotal = item.unit_price * item.quantity;
                    const itemDiscount = Math.max(0, originalSubtotal - currentSubtotal);

                    subtotal += originalSubtotal;
                    itemDiscountTotal += itemDiscount;
                    totalItems += item.quantity;
                });

                let generalDiscountAmount = 0;
                if (generalDiscount.value > 0) {
                    if (generalDiscount.type === 'percentage') {
                        generalDiscountAmount = (subtotal * generalDiscount.value) / 100;
                    } else {
                        generalDiscountAmount = generalDiscount.value;
                    }
                }

                const totalDiscountAmount = itemDiscountTotal + generalDiscountAmount;
                const finalTotal = Math.max(0, subtotal - totalDiscountAmount);

                return {
                    subtotal,
                    itemDiscountTotal,
                    generalDiscountAmount,
                    totalDiscountAmount,
                    finalTotal,
                    totalItems
                };
            }

            // ===== TROCO EM NUMERÁRIO =====
            const paymentMethodSelect = document.getElementById('payment_method');
            const cashTenderedRow = document.getElementById('cash-tendered-row');
            const amountPaidInput = document.getElementById('amount_paid');
            const changeDisplay = document.getElementById('change-display');

            function updateChangeCalculation() {
                if (!paymentMethodSelect || !cashTenderedRow) return;
                const isCash = paymentMethodSelect.value === 'cash';
                cashTenderedRow.style.display = isCash ? 'grid' : 'none';
                // C3: fora do numerário o valor recebido não é indicado (o servidor assume o
                // pagamento exacto); evita enviar um valor antigo que seria recusado.
                if (!isCash && amountPaidInput) {
                    amountPaidInput.value = '';
                }

                if (isCash && amountPaidInput && changeDisplay) {
                    const totals = calculateTotals();
                    const paid = parseFloat(amountPaidInput.value) || 0;
                    const change = Math.max(0, paid - totals.finalTotal);
                    changeDisplay.textContent = `${change.toFixed(2).replace('.', ',')} MT`;
                }
            }

            if (paymentMethodSelect) {
                paymentMethodSelect.addEventListener('change', updateChangeCalculation);
            }
            if (amountPaidInput) {
                amountPaidInput.addEventListener('input', updateChangeCalculation);
            }

            // ===== RENDERIZAÇÃO DO CARRINHO =====
            function updateCartDisplay() {
                const cartItemsList = document.getElementById('cart-items-list');
                const emptyMessage = document.getElementById('empty-cart-message');
                const finalizeBtn = document.getElementById('finalize-sale');
                const cartCounterBadge = document.getElementById('cart-items-badge');
                const mobileCartCount = document.getElementById('mobile-cart-count');
                const headerMobileCartCount = document.getElementById('header-mobile-cart-count');
                const mobileCartTotal = document.getElementById('mobile-cart-total');

                const totals = calculateTotals();
                if (cartCounterBadge) {
                    cartCounterBadge.textContent = `${totals.totalItems} ${totals.totalItems === 1 ? '{{ __('sales.create.js.item_one') }}' : '{{ __('sales.create.js.item_many') }}'}`;
                }
                if (mobileCartCount) {
                    mobileCartCount.textContent = totals.totalItems;
                }
                if (headerMobileCartCount) {
                    headerMobileCartCount.textContent = totals.totalItems;
                }
                if (mobileCartTotal) {
                    mobileCartTotal.textContent = `${totals.finalTotal.toFixed(2).replace('.', ',')} MT`;
                }

                if (cart.length === 0) {
                    if (emptyMessage) emptyMessage.style.display = 'block';
                    cartItemsList.querySelectorAll('.cart-item').forEach(item => item.remove());
                    if (finalizeBtn) finalizeBtn.disabled = true;
                    updateTotalDisplays();
                    updateChangeCalculation();
                    return;
                }

                if (emptyMessage) emptyMessage.style.display = 'none';
                cartItemsList.querySelectorAll('.cart-item').forEach(item => item.remove());

                cart.forEach((item, index) => {
                    const itemTotal = item.unit_price * item.quantity;
                    const originalTotal = item.original_price * item.quantity;
                    const itemDiscount = originalTotal - itemTotal;
                    const hasDiscount = itemDiscount > 0.001;
                    const icon = item.type === 'service' ? 'fa-wrench text-teal-500' : 'fa-box text-sky-500';

                    const cartItemHtml = `
                        <div class="cart-item fade-in ${hasDiscount ? 'has-discount' : ''} space-y-2" data-index="${index}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-start gap-2 flex-1 min-w-0">
                                    <i class="fa-solid ${icon} mt-0.5 text-xs"></i>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">${escapeHtml(item.name)}</div>
                                        <div class="text-[11px] text-slate-400">
                                            ${hasDiscount 
                                                ? `<span class="line-through text-slate-400 me-1">${item.original_price.toFixed(2).replace('.', ',')}</span><span class="font-bold text-emerald-600 dark:text-emerald-400">${item.unit_price.toFixed(2).replace('.', ',')} MT</span>` 
                                                : `${item.unit_price.toFixed(2).replace('.', ',')} MT / un`}
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="text-right shrink-0">
                                    <span class="text-xs font-black text-slate-900 dark:text-white">${itemTotal.toFixed(2).replace('.', ',')}</span>
                                    <span class="text-[10px] text-slate-400 font-semibold">MT</span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-1.5 border-t border-slate-100 dark:border-slate-800/80">
                                <div class="quantity-controls">
                                    <button type="button" class="quantity-btn decrease-qty" data-index="${index}">-</button>
                                    <input type="number" class="quantity-input" value="${item.quantity}" min="1" data-index="${index}">
                                    <button type="button" class="quantity-btn increase-qty" data-index="${index}">+</button>
                                </div>

                                <div class="flex items-center gap-1">
                                    @if(auth()->user()?->hasPermission('override_price'))
                                    <button type="button" class="edit-price-btn px-2 py-1 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 hover:text-sky-500 text-[11px] font-semibold transition cursor-pointer" title="Ajustar Preço Unitário" data-index="${index}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    @endif
                                    <button type="button" class="remove-btn-link px-2 py-1 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 text-slate-400 hover:text-rose-500 text-[11px] font-semibold transition cursor-pointer" title="Remover Artigo" data-index="${index}">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;

                    cartItemsList.insertAdjacentHTML('beforeend', cartItemHtml);
                });

                if (finalizeBtn) finalizeBtn.disabled = false;
                updateTotalDisplays();
                updateChangeCalculation();
            }

            // ===== ATUALIZAR EXIBIÇÃO DE TOTAIS =====
            function updateTotalDisplays() {
                const totals = calculateTotals();

                const totalItemsEl = document.getElementById('total-items');
                const totalAmountEl = document.getElementById('total-amount');

                if (totalItemsEl) totalItemsEl.textContent = `${totals.totalItems} un`;
                if (totalAmountEl) {
                    totalAmountEl.innerHTML = `${totals.finalTotal.toFixed(2).replace('.', ',')} <span class="text-xs font-bold text-slate-400">MT</span>`;
                }

                const subtotalRow = document.getElementById('subtotal-row');
                const displaySubtotal = document.getElementById('display-subtotal');
                if (subtotalRow && displaySubtotal) {
                    if (totals.subtotal > totals.finalTotal || totals.itemDiscountTotal > 0 || totals.generalDiscountAmount > 0) {
                        subtotalRow.style.display = 'flex';
                        displaySubtotal.textContent = `${totals.subtotal.toFixed(2).replace('.', ',')} MT`;
                    } else {
                        subtotalRow.style.display = 'none';
                    }
                }

                const itemDiscountRow = document.getElementById('item-discount-row');
                const displayItemDiscount = document.getElementById('display-item-discount');
                if (itemDiscountRow && displayItemDiscount) {
                    if (totals.itemDiscountTotal > 0) {
                        itemDiscountRow.style.display = 'flex';
                        displayItemDiscount.textContent = `-${totals.itemDiscountTotal.toFixed(2).replace('.', ',')} MT`;
                    } else {
                        itemDiscountRow.style.display = 'none';
                    }
                }

                const generalDiscountRow = document.getElementById('general-discount-row');
                const displayGeneralDiscount = document.getElementById('display-general-discount');
                if (generalDiscountRow && displayGeneralDiscount) {
                    if (totals.generalDiscountAmount > 0) {
                        generalDiscountRow.style.display = 'flex';
                        displayGeneralDiscount.textContent = `-${totals.generalDiscountAmount.toFixed(2).replace('.', ',')} MT`;
                    } else {
                        generalDiscountRow.style.display = 'none';
                    }
                }
            }

            // ===== CONTROLES DINÂMICOS DO CARRINHO =====
            document.getElementById('cart-items-list').addEventListener('click', function(e) {
                const target = e.target.closest('button, a');
                if (!target) return;

                const index = parseInt(target.getAttribute('data-index'));
                if (isNaN(index)) return;

                if (target.classList.contains('increase-qty')) {
                    const item = cart[index];
                    if (item.type === 'product' && item.quantity >= item.stock) {
                        showToast(`{{ __('sales.create.js.stock_max') }} ${item.name}`, 'error');
                        return;
                    }
                    cart[index].quantity++;
                    updateCartDisplay();
                } else if (target.classList.contains('decrease-qty')) {
                    if (cart[index].quantity > 1) {
                        cart[index].quantity--;
                        updateCartDisplay();
                    }
                } else if (target.classList.contains('remove-btn-link')) {
                    e.preventDefault();
                    const removedItem = cart.splice(index, 1)[0];
                    updateCartDisplay();
                    showToast(`${removedItem.name} {{ __('sales.create.js.removed') }}`, 'success');
                } else if (target.classList.contains('edit-price-btn')) {
                    e.preventDefault();
                    editItemPrice(index);
                }
            });

            document.getElementById('cart-items-list').addEventListener('change', function(e) {
                if (e.target.classList.contains('quantity-input')) {
                    const index = parseInt(e.target.getAttribute('data-index'));
                    const newQuantity = parseInt(e.target.value);
                    const item = cart[index];

                    if (isNaN(newQuantity) || newQuantity < 1) {
                        showToast('{{ __('sales.create.js.qty_invalid') }}', 'error');
                        e.target.value = item.quantity;
                        return;
                    }

                    if (item.type === 'product' && newQuantity > item.stock) {
                        showToast(`{{ __('sales.create.js.stock_insufficient') }} ${item.name}`, 'error');
                        e.target.value = item.quantity;
                        return;
                    }

                    cart[index].quantity = newQuantity;
                    updateCartDisplay();
                }
            });

            function askPriceOverrideReason(indexes, newPrice = null) {
                const changed = indexes.filter(i => {
                    const price = newPrice !== null ? newPrice : cart[i].unit_price;
                    return Math.abs(price - (cart[i].authorized_price ?? cart[i].unit_price)) >= 0.005;
                });
                if (changed.length === 0) {
                    indexes.forEach(i => { delete cart[i].price_override_reason; });
                    return true;
                }
                const reason = (prompt('{{ __('sales.create.js.price_reason_prompt') }}', cart[changed[0]].price_override_reason || '') || '').trim();
                if (reason === '') {
                    showToast('{{ __('sales.create.js.price_reason_required') }}', 'error');
                    return false;
                }
                changed.forEach(i => { cart[i].price_override_reason = reason; });
                return true;
            }

            function editItemPrice(index) {
                const item = cart[index];
                const newPriceStr = prompt(
                    `{{ __('sales.create.js.adjust_unit_price_of') }} "${item.name}":\n{{ __('sales.create.js.list_price') }} ${item.original_price.toFixed(2)} MT\n{{ __('sales.create.js.current_price') }} ${item.unit_price.toFixed(2)} MT`,
                    item.unit_price.toFixed(2)
                );

                if (newPriceStr !== null) {
                    const price = parseFloat(newPriceStr);
                    if (!isNaN(price) && price >= 0) {
                        // C1: o servidor exige motivo sempre que o preço autorizado é alterado.
                        if (!askPriceOverrideReason([index], price)) {
                            return;
                        }
                        cart[index].unit_price = price;
                        updateCartDisplay();
                        showToast('{{ __('sales.create.js.unit_price_updated') }}', 'success');
                    } else {
                        showToast('{{ __('sales.create.js.price_invalid') }}', 'error');
                    }
                }
            }

            // ===== DESCONTO GLOBAL =====
            const toggleDiscountBtn = document.getElementById('toggle-discount');
            const discountSection = document.getElementById('discount-section');

            if (toggleDiscountBtn && discountSection) {
                toggleDiscountBtn.addEventListener('click', function() {
                    const isHidden = discountSection.style.display === 'none';
                    discountSection.style.display = isHidden ? 'block' : 'none';
                    this.innerHTML = isHidden 
                        ? '<i class="fa-solid fa-xmark text-amber-500 text-[10px]"></i><span>{{ __('sales.create.js.close') }}</span>' 
                        : '<i class="fa-solid fa-percent text-amber-500 text-[10px]"></i><span>{{ __('sales.create.cart.discount_f3') }}</span>';
                });
            }

            document.getElementById('apply-quick-discount')?.addEventListener('click', function() {
                const value = parseFloat(document.getElementById('quick-discount-value').value) || 0;
                const type = document.getElementById('quick-discount-type').value;

                if (value <= 0) {
                    showToast('{{ __('sales.create.js.enter_valid_discount') }}', 'error');
                    return;
                }

                if (cart.length === 0) {
                    showToast('{{ __('sales.create.js.add_items_first') }}', 'error');
                    return;
                }

                const totals = calculateTotals();
                if (type === 'percentage' && value > 100) {
                    showToast('{{ __('sales.create.js.discount_exceeds_100') }}', 'error');
                    return;
                }

                if (type === 'fixed' && value > totals.subtotal) {
                    showToast('{{ __('sales.create.js.discount_exceeds_subtotal') }}', 'error');
                    return;
                }

                generalDiscount.value = value;
                generalDiscount.type = type;
                generalDiscount.reason = `Desconto ${type === 'percentage' ? 'percentual' : 'fixo'} aplicado no balcão`;

                updateTotalDisplays();
                updateChangeCalculation();
                showToast('{{ __('sales.create.js.discount_applied') }}', 'success');
            });

            document.getElementById('clear-discount')?.addEventListener('click', function() {
                generalDiscount = { value: 0, type: 'fixed', reason: '' };
                document.getElementById('quick-discount-value').value = '';
                updateTotalDisplays();
                updateChangeCalculation();
                showToast('{{ __('sales.create.js.discount_removed') }}', 'success');
            });

            // ===== MODAL DE EDIÇÃO DE PREÇOS EM MASSA =====
            document.getElementById('edit-prices')?.addEventListener('click', function() {
                if (cart.length === 0) {
                    showToast('{{ __('sales.create.js.add_articles_first') }}', 'error');
                    return;
                }

                const tbody = document.getElementById('price-edit-tbody');
                tbody.innerHTML = '';

                cart.forEach((item, index) => {
                    const discount = Math.max(0, item.original_price - item.unit_price);
                    const row = `
                        <tr>
                            <td class="py-2.5 px-3 font-semibold text-slate-800 dark:text-slate-100">${escapeHtml(item.name)}</td>
                            <td class="py-2.5 px-3 text-center font-bold">${item.quantity}</td>
                            <td class="py-2.5 px-3 text-slate-500">${item.original_price.toFixed(2).replace('.', ',')} MT</td>
                            <td class="py-2.5 px-3">
                                <input type="number" step="0.01" min="0" class="w-28 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-xs font-bold text-slate-900 dark:text-white price-edit-input"
                                       value="${item.unit_price.toFixed(2)}" data-index="${index}">
                            </td>
                            <td class="py-2.5 px-3 text-right font-bold text-amber-500">${discount > 0 ? '-' + discount.toFixed(2).replace('.', ',') + ' MT' : '0,00 MT'}</td>
                        </tr>
                    `;
                    tbody.insertAdjacentHTML('beforeend', row);
                });

                openOverlayModal('editPricesModal');
            });

            document.getElementById('save-price-changes')?.addEventListener('click', function() {
                const inputs = document.querySelectorAll('.price-edit-input');
                let hasChanges = false;
                const pending = [];

                inputs.forEach(input => {
                    const index = parseInt(input.getAttribute('data-index'));
                    const newPrice = parseFloat(input.value);

                    if (!isNaN(newPrice) && newPrice >= 0 && newPrice !== cart[index].unit_price) {
                        pending.push([index, newPrice]);
                    }
                });

                if (pending.length > 0) {
                    const previous = pending.map(([index]) => cart[index].unit_price);
                    pending.forEach(([index, newPrice]) => { cart[index].unit_price = newPrice; });
                    if (!askPriceOverrideReason(pending.map(([index]) => index))) {
                        pending.forEach(([index], k) => { cart[index].unit_price = previous[k]; });
                        return;
                    }
                    hasChanges = true;
                }

                if (hasChanges) {
                    updateCartDisplay();
                    showToast('{{ __('sales.create.js.prices_updated') }}', 'success');
                }

                closeOverlayModal('editPricesModal');
            });

            // ===== LIMPAR CARRINHO =====
            document.getElementById('clear-cart')?.addEventListener('click', async function() {
                if (cart.length > 0) {
                    if (await window.zbConfirm(@js(__('sales.create.js.confirm_clear_cart')))) {
                        cart = [];
                        generalDiscount = { value: 0, type: 'fixed', reason: '' };
                        const qVal = document.getElementById('quick-discount-value');
                        if (qVal) qVal.value = '';
                        updateCartDisplay();
                        showToast('{{ __('sales.create.js.cart_cleared') }}', 'success');
                    }
                }
            });

            // ===== SUBMETER VENDA PRINCIPAL =====
            document.getElementById('sale-form')?.addEventListener('submit', function(e) {
                if (cart.length === 0) {
                    showToast('{{ __('sales.create.js.add_at_least_one') }}', 'error');
                    e.preventDefault();
                    return false;
                }

                if (!document.getElementById('payment_method').value) {
                    showToast('{{ __('sales.create.js.select_payment') }}', 'error');
                    e.preventDefault();
                    return false;
                }

                const existingInput = document.getElementById('cart-data-input');
                if (existingInput) existingInput.remove();

                const input = document.createElement('input');
                input.type = 'hidden';
                input.id = 'cart-data-input';
                input.name = 'items';
                input.value = JSON.stringify(cart);
                this.appendChild(input);

                document.getElementById('hidden-general-discount').value = generalDiscount.value;
                document.getElementById('hidden-general-discount-type').value = generalDiscount.type;
                document.getElementById('hidden-general-discount-reason').value = generalDiscount.reason;

                const submitBtn = document.getElementById('finalize-sale');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> {{ __('sales.create.js.processing_sale') }}';
                }
            });

            // ===== CRIAR ENCOMENDA (ORDER) =====
            document.getElementById('save-as-order')?.addEventListener('click', function() {
                if (cart.length === 0) {
                    showToast('{{ __('sales.create.js.add_articles_for_order') }}', 'error');
                    return;
                }

                const totalAmount = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
                document.getElementById('order_customer_name').value = document.getElementById('customer_name')?.value || '';
                document.getElementById('order_customer_phone').value = document.getElementById('customer_phone')?.value || '';

                const itemsDescription = cart.map(item => `${item.name} (${item.quantity}x)`).join(', ');
                document.getElementById('order_description').value = `Pedido Balcão: ${itemsDescription}`;
                document.getElementById('estimated_amount').value = totalAmount.toFixed(2);
                document.getElementById('advance_payment').value = '0';

                const orderItems = cart.map(item => ({
                    product_id: item.product_id || null,
                    item_name: item.name,
                    description: `Produto: ${item.name}`,
                    quantity: item.quantity,
                    unit_price: item.unit_price
                }));
                document.getElementById('order-items-input').value = JSON.stringify(orderItems);

                openOverlayModal('orderCreationOffcanvas');
            });

            document.getElementById('submit-order-form')?.addEventListener('click', function() {
                const form = document.getElementById('order-form');
                const formData = new FormData(form);
                const errorMessages = [];

                if (!formData.get('customer_name').trim()) errorMessages.push('{{ __('sales.create.js.err_customer_required') }}');
                if (!formData.get('description').trim()) errorMessages.push('{{ __('sales.create.js.err_description_required') }}');
                if (!formData.get('estimated_amount') || formData.get('estimated_amount') <= 0) errorMessages.push('{{ __('sales.create.js.err_estimated_positive') }}');

                if (errorMessages.length > 0) {
                    showToast(errorMessages.join(' '), 'error');
                    return;
                }

                this.disabled = true;
                this.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> {{ __('sales.create.js.creating') }}';

                fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        showToast(data.message || '{{ __('sales.create.js.order_created') }}', 'success');
                        cart = [];
                        generalDiscount = { value: 0, type: 'fixed', reason: '' };
                        updateCartDisplay();
                        closeOverlayModal('orderCreationOffcanvas');
                        setTimeout(() => {
                            window.location.href = data.redirect || '/orders';
                        }, 1200);
                    } else {
                        throw new Error(data.message || '{{ __('sales.create.js.err_create_order') }}');
                    }
                })
                .catch(err => {
                    showToast(err.message || '{{ __('sales.create.js.err_connection') }}', 'error');
                })
                .finally(() => {
                    this.disabled = false;
                    this.innerHTML = '<i class="fa-solid fa-save me-1"></i> {{ __('sales.create.modals.confirm_order') }}';
                });
            });

            // ===== REGISTAR DÍVIDA (CRÉDITO) =====
            document.getElementById('save-as-debt')?.addEventListener('click', function() {
                if (cart.length === 0) {
                    showToast('{{ __('sales.create.js.add_articles_first') }}', 'error');
                    return;
                }

                document.getElementById('debt_customer_name').value = document.getElementById('customer_name')?.value || '';
                document.getElementById('debt_customer_phone').value = document.getElementById('customer_phone')?.value || '';
                document.getElementById('debt_date').value = new Date().toISOString().split('T')[0];

                const dueDate = new Date();
                dueDate.setDate(dueDate.getDate() + 30);
                document.getElementById('due_date').value = dueDate.toISOString().split('T')[0];

                const itemsDescription = cart.map(item => `${item.name} (${item.quantity}x)`).join(', ');
                document.getElementById('debt_description').value = `Venda a crédito: ${itemsDescription.substring(0, 180)}`;

                const debtProducts = cart.map(item => ({
                    product_id: item.product_id,
                    quantity: item.quantity,
                    unit_price: item.unit_price,
                    name: item.name,
                    type: item.type
                }));
                document.getElementById('debt-items-input').value = JSON.stringify(debtProducts);

                openOverlayModal('debtCreationOffcanvas');
            });

            document.getElementById('submit-debt-form')?.addEventListener('click', function() {
                const customerName = document.getElementById('debt_customer_name').value.trim();
                const debtDate = document.getElementById('debt_date').value;
                const dueDate = document.getElementById('due_date').value;
                const description = document.getElementById('debt_description').value.trim();

                if (!customerName || !debtDate || !description) {
                    showToast('{{ __('sales.create.js.fill_required_debt') }}', 'error');
                    return;
                }

                this.disabled = true;
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> {{ __('sales.create.js.processing') }}';

                const formData = new FormData();
                formData.append('customer_name', customerName);
                formData.append('customer_phone', document.getElementById('debt_customer_phone').value || '');
                formData.append('debt_date', debtDate);
                formData.append('due_date', dueDate || '');
                formData.append('description', description);
                formData.append('notes', document.getElementById('debt_notes').value || '');
                formData.append('products', document.getElementById('debt-items-input').value);

                fetch('{{ url("debts/from-sale") }}', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        showToast(data.message || '{{ __('sales.create.js.debt_created') }}', 'success');
                        cart = [];
                        updateCartDisplay();
                        closeOverlayModal('debtCreationOffcanvas');
                        setTimeout(() => {
                            window.location.href = data.redirect || '/debts';
                        }, 1200);
                    } else {
                        throw new Error(data.message || '{{ __('sales.create.js.err_create_debt') }}');
                    }
                })
                .catch(err => {
                    showToast(err.message || '{{ __('sales.create.js.err_communication') }}', 'error');
                })
                .finally(() => {
                    this.disabled = false;
                    this.innerHTML = originalText;
                });
            });

            // ===== ATALHOS DE TECLADO =====
            document.addEventListener('keydown', function(e) {
                if (e.ctrlKey && e.key === 'Enter') {
                    e.preventDefault();
                    const finalizeBtn = document.getElementById('finalize-sale');
                    if (finalizeBtn && !finalizeBtn.disabled) finalizeBtn.click();
                }

                if (e.key === 'Escape') {
                    if (discountSection && discountSection.style.display !== 'none') {
                        toggleDiscountBtn.click();
                    }
                    ['editPricesModal', 'orderCreationOffcanvas', 'debtCreationOffcanvas'].forEach(closeOverlayModal);
                    if (window.innerWidth < 1024) closeMobileCart();
                }

                if (e.key === 'F2') {
                    e.preventDefault();
                    productSearch?.focus();
                }

                if (e.key === 'F3') {
                    e.preventDefault();
                    if (cart.length > 0 && toggleDiscountBtn) {
                        toggleDiscountBtn.click();
                        setTimeout(() => {
                            document.getElementById('quick-discount-value')?.focus();
                        }, 100);
                    }
                }
            });

            // Auto-completar data de entrega (7 dias à frente)
            const deliveryDateInput = document.getElementById('delivery_date');
            if (deliveryDateInput && !deliveryDateInput.value) {
                const nextWeek = new Date();
                nextWeek.setDate(nextWeek.getDate() + 7);
                deliveryDateInput.value = nextWeek.toISOString().split('T')[0];
            }

            // Inicializações
            updateCartDisplay();
            updateStats();
            updateChangeCalculation();
        });
    </script>
@endpush
