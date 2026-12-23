@extends('layouts.app')

@section('title', __('orders.create.meta_title'))
@section('page-title', __('orders.create.meta_page_title'))

@php
    $theme = tenant_theme();
    $isRestaurant = current_tenant()?->business_type === 'restaurant';
@endphp

@section('content')
<div class="space-y-6">
    
    <!-- Page Header D1/D2 -->
    <x-ui.page-header 
        title="{{ __('orders.create.header_title') }}"
        subtitle="{{ __('orders.create.subtitle') }}"
    >
        <x-slot:actions>
            <a href="{{ route('orders.index') }}" 
               class="px-4 py-2.5 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs rounded-xl flex items-center gap-2 border border-slate-200 dark:border-slate-700 shadow-sm transition">
                <i class="fa-solid fa-arrow-left"></i>
                <span>{{ __('orders.create.back_orders') }}</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <form id="order-form" action="{{ route('orders.store') }}" method="POST" class="space-y-6">
        @csrf
        <input type="hidden" name="estimated_amount" id="estimated_amount" value="0">
        <input type="hidden" name="items" id="items-json" value="">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">

                <!-- Itens da Encomenda -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-7 shadow-sm">
                    <div class="flex items-center space-x-3 border-b border-slate-100 dark:border-slate-800 pb-4 mb-4">
                        <div class="w-8 h-8 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-500 dark:text-indigo-400 text-xs">
                            <i class="fa-solid fa-boxes-stacked"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white font-heading">{{ __('orders.create.items_title') }}</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 mb-4">
                        <div class="sm:col-span-9">
                            <select class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-indigo-500 outline-none transition" id="product-select">
                                <option value="">{{ __('orders.create.select_product') }}</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $product->selling_price }}">
                                        {{ $product->name }} (MT {{ number_format($product->selling_price, 2, ',', '.') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <button type="button" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-sm transition active:scale-95" onclick="addItemToCart()">
                                <i class="fa-solid fa-plus"></i> {{ __('orders.create.add') }}
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
                        <table class="w-full text-left text-xs" id="cart-table">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-950/80 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] tracking-wider">
                                    <th class="p-3">{{ __('orders.create.th_item') }}</th>
                                    <th class="p-3 w-28 text-center">{{ __('orders.create.th_quantity') }}</th>
                                    <th class="p-3 text-right w-32">{{ __('orders.create.th_unit_price') }}</th>
                                    <th class="p-3 text-right w-32">{{ __('orders.create.th_subtotal') }}</th>
                                    <th class="p-3 text-center w-16">{{ __('orders.create.th_action') }}</th>
                                </tr>
                            </thead>
                            <tbody id="cart-items" class="divide-y divide-slate-100 dark:divide-slate-800 bg-transparent">
                                <!-- Preenchido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                    @error('items')
                        <p class="text-rose-500 text-xs mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Detalhes e Observações -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-7 shadow-sm">
                    <div class="flex items-center space-x-3 border-b border-slate-100 dark:border-slate-800 pb-4 mb-4">
                        <div class="w-8 h-8 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-500 dark:text-amber-400 text-xs">
                            <i class="fa-solid fa-align-left"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white font-heading">{{ __('orders.create.specs_title') }}</h3>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                                {{ __('orders.create.description_label') }}
                            </label>
                            <textarea class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs placeholder-slate-400 focus:ring-2 focus:ring-indigo-500 outline-none transition" 
                                      name="description" 
                                      id="description" 
                                      rows="3" 
                                      required 
                                      placeholder="{{ __('orders.create.description_ph') }}">{{ old('description') }}</textarea>
                            @error('description')
                                <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                                {{ __('orders.create.internal_notes') }}
                            </label>
                            <textarea class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs placeholder-slate-400 focus:ring-2 focus:ring-indigo-500 outline-none transition" 
                                      name="notes" 
                                      id="notes" 
                                      rows="2" 
                                      placeholder="{{ __('orders.create.notes_ph') }}">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Coluna Lateral -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Cliente e Prazos -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-4">
                    <div class="flex items-center space-x-3 border-b border-slate-100 dark:border-slate-800 pb-3">
                        <div class="w-8 h-8 rounded-xl bg-blue-500/10 border border-blue-500/20 flex items-center justify-center text-blue-500 dark:text-blue-400 text-xs">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white font-heading">{{ __('orders.create.customer_deadline') }}</h3>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('sales.create.modals.customer_name') }}
                        </label>
                        <input type="text" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-indigo-500 outline-none transition" 
                               name="customer_name" 
                               id="customer_name" 
                               value="{{ old('customer_name') }}" 
                               required>
                        @error('customer_name')
                            <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('orders.create.phone_label') }}
                        </label>
                        <input type="text" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-indigo-500 outline-none transition font-mono" 
                               name="customer_phone" 
                               id="customer_phone" 
                               value="{{ old('customer_phone') }}">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('orders.create.delivery_date_label') }}
                        </label>
                        <input type="date" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-indigo-500 outline-none transition font-mono" 
                               name="delivery_date" 
                               id="delivery_date" 
                               value="{{ old('delivery_date') }}">
                    </div>

                    @if($isRestaurant)
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5" for="restaurant_table_id">{{ __('orders.create.table_label') }}</label>
                            <select class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-indigo-500 outline-none transition" name="restaurant_table_id" id="restaurant_table_id">
                                <option value="">{{ __('orders.create.no_table') }}</option>
                                @foreach($restaurantTables as $restaurantTable)
                                    <option value="{{ $restaurantTable->id }}" @selected(old('restaurant_table_id') == $restaurantTable->id)>{{ $restaurantTable->name }} ({{ $restaurantTable->capacity }} {{ __('orders.create.seats') }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">{{ __('orders.create.priority_label') }}</label>
                        <select class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-indigo-500 outline-none transition" name="priority" id="priority" required>
                            <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>{{ __('sales.create.modals.prio_low') }}</option>
                            <option value="medium" {{ old('priority', 'medium') == 'medium' ? 'selected' : '' }}>{{ __('orders.create.prio_medium') }}</option>
                            <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>{{ __('sales.create.modals.prio_high') }}</option>
                            <option value="urgent" {{ old('priority') == 'urgent' ? 'selected' : '' }}>{{ __('sales.create.modals.prio_urgent') }}</option>
                        </select>
                    </div>
                </div>

                <!-- Pagamento e Finalização -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-4">
                    <div class="flex items-center space-x-3 border-b border-slate-100 dark:border-slate-800 pb-3">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-600 dark:text-emerald-400 text-xs">
                            <i class="fa-solid fa-wallet"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white font-heading">{{ __('orders.create.total_deposit') }}</h3>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 tracking-wider">{{ __('orders.create.total_estimated') }}</label>
                        <input type="text" class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 rounded-xl text-emerald-600 dark:text-emerald-400 font-mono font-bold text-base" id="estimated-amount-display" readonly value="0,00 MT">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">{{ __('orders.create.advance_deposit') }}</label>
                        <input type="number" step="0.01" min="0" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs font-mono font-bold focus:ring-2 focus:ring-emerald-500 outline-none transition" name="advance_payment" id="advance_payment" value="{{ old('advance_payment', 0) }}">
                    </div>

                    <div class="border-t border-slate-100 dark:border-slate-800 pt-3 flex items-center justify-between">
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-bold">{{ __('orders.create.remaining_balance') }}</span>
                        <span class="text-base font-black font-mono text-rose-600 dark:text-rose-400" id="remaining-amount">MT 0,00</span>
                    </div>

                    <button type="submit" class="w-full py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md shadow-emerald-600/20 active:scale-95 transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>{{ __('orders.create.save_order') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    <script>
        // C13 SEC-14: nomes vêm de dados escritos pelos utilizadores; escapar antes de os pôr em innerHTML.
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        let itemIndex = 0;
        let cartItems = [];

        function addItemToCart() {
            const select = document.getElementById('product-select');
            const productId = select.value;
            if (!productId) return;

            const option = select.options[select.selectedIndex];
            const productName = option.dataset.name;
            const productPrice = parseFloat(option.dataset.price);

            cartItems.push({
                index: itemIndex,
                product_id: parseInt(productId),
                item_name: productName,
                quantity: 1,
                unit_price: productPrice,
                description: ''
            });

            const tbody = document.getElementById('cart-items');
            const newRow = document.createElement('tr');
            newRow.id = `item-row-${itemIndex}`;
            newRow.dataset.cartIndex = cartItems.length - 1;
            newRow.className = 'hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition';
            newRow.innerHTML = `
                <td class="p-3 text-slate-900 dark:text-white font-semibold">${escapeHtml(productName)}</td>
                <td class="p-3 text-center">
                    <input type="number" class="w-20 px-2 py-1 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-white text-xs font-mono text-center focus:ring-1 focus:ring-indigo-500 outline-none" data-field="quantity" value="1" min="1" onchange="updateItemAndTotals(this)">
                </td>
                <td class="p-3 text-right">
                    <input type="number" step="0.01" class="w-24 px-2 py-1 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-white text-xs font-mono text-right focus:ring-1 focus:ring-indigo-500 outline-none" data-field="unit_price" value="${productPrice.toFixed(2)}" onchange="updateItemAndTotals(this)">
                </td>
                <td class="p-3 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400 item-total">MT ${productPrice.toFixed(2)}</td>
                <td class="p-3 text-center">
                    <button aria-label="{{ __('layout.a11y.remove_item') }}" type="button" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:dark:bg-rose-500/20 text-xs transition" onclick="removeItem(${itemIndex})">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(newRow);
            itemIndex++;
            updateTotals();
            select.value = '';
        }

        function updateItemAndTotals(input) {
            const row = input.closest('tr');
            const cartIdx = parseInt(row.dataset.cartIndex);
            const field = input.dataset.field;
            const value = parseFloat(input.value) || 0;

            if (cartItems[cartIdx]) {
                cartItems[cartIdx][field] = value;
            }
            updateTotals();
        }

        function removeItem(index) {
            const row = document.getElementById(`item-row-${index}`);
            if (row) {
                const cartIdx = parseInt(row.dataset.cartIndex);
                cartItems[cartIdx] = null;
                row.remove();
            }
            updateTotals();
        }

        function updateTotals() {
            let totalAmount = 0;
            const rows = document.querySelectorAll('#cart-items tr');

            rows.forEach(row => {
                const quantityInput = row.querySelector('input[data-field="quantity"]');
                const priceInput = row.querySelector('input[data-field="unit_price"]');
                const totalCell = row.querySelector('.item-total');

                const quantity = parseInt(quantityInput.value) || 0;
                const price = parseFloat(priceInput.value) || 0;
                const itemTotal = quantity * price;

                totalCell.textContent = `MT ${itemTotal.toFixed(2).replace('.', ',')}`;
                totalAmount += itemTotal;
            });

            const advancePayment = parseFloat(document.getElementById('advance_payment').value) || 0;
            const remainingAmount = Math.max(0, totalAmount - advancePayment);

            document.getElementById('estimated-amount-display').value = `${totalAmount.toFixed(2).replace('.', ',')} MT`;
            document.getElementById('remaining-amount').textContent = `MT ${remainingAmount.toFixed(2).replace('.', ',')}`;
            document.getElementById('estimated_amount').value = totalAmount.toFixed(2);
        }

        document.getElementById('advance_payment')?.addEventListener('input', updateTotals);

        document.getElementById('order-form').addEventListener('submit', function(e) {
            const validItems = cartItems.filter(item => item !== null);
            if (validItems.length === 0) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', text: @js(__('orders.create.js_add_item')) });
                return false;
            }
            document.getElementById('items-json').value = JSON.stringify(validItems);
        });
    </script>
@endpush
