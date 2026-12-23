@extends('layouts.app')

@section('title', __('debts.create.meta_title'))
@section('page-title', __('debts.create.meta_page_title'))

@php
    $theme = tenant_theme();
@endphp

@section('content')
<div class="space-y-6">
    
    <!-- Page Header D1/D2 -->
    <x-ui.page-header 
        title="{{ __('debts.create.header_title_prefix') }} {{ $type === 'product' ? __('debts.create.type_products') : __('debts.create.type_money') }}"
        subtitle="{{ __('debts.create.header_subtitle') }}"
    >
        <x-slot:actions>
            <a href="{{ route('debts.index') }}" 
               class="px-4 py-2.5 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs rounded-xl flex items-center gap-2 border border-slate-200 dark:border-slate-700 shadow-sm transition">
                <i class="fa-solid fa-arrow-left"></i>
                <span>{{ __('debts.create.back_to_debts') }}</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Formulário -->
    <form action="{{ route('debts.store') }}" method="POST" id="debt-form" class="space-y-6">
        @csrf
        <input type="hidden" name="debt_type" value="{{ $type }}">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">

                <!-- Informações do Devedor -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-7 shadow-sm">
                    <div class="flex items-center space-x-3 border-b border-slate-100 dark:border-slate-800 pb-4 mb-4">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-600 dark:text-emerald-400 text-xs">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white font-heading">
                            {{ $type === 'product' ? __('debts.create.client_info') : __('debts.create.debtor_info') }}
                        </h3>
                    </div>

                    @if ($type === 'product')
                        <!-- Dívida de Produtos -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">{{ __('debts.create.label_customer_name') }}</label>
                                <input type="text" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 outline-none transition"
                                    name="customer_name" value="{{ old('customer_name') }}" required>
                                @error('customer_name')
                                    <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">{{ __('debts.create.label_phone') }}</label>
                                <input type="text" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 outline-none transition font-mono"
                                    name="customer_phone" value="{{ old('customer_phone') }}">
                                @error('customer_phone')
                                    <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">{{ __('debts.create.label_document_nuit_bi') }}</label>
                                <input type="text" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 outline-none transition font-mono" 
                                    name="customer_document" value="{{ old('customer_document') }}">
                            </div>
                        </div>
                    @else
                        <!-- Dívida de Dinheiro -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">{{ __('debts.create.label_select_employee') }}</label>
                                    <label class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400 cursor-pointer">
                                        <input type="checkbox" id="is-external" name="is_external" class="rounded bg-slate-50 dark:bg-slate-950 border-slate-200 dark:border-slate-800 text-emerald-600 focus:ring-emerald-500">
                                        <span>{{ __('debts.create.label_external_person') }}</span>
                                    </label>
                                </div>
                                <select class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 outline-none transition"
                                    name="employee_id" id="employee-select">
                                    <option value="">{{ __('debts.create.opt_choose_employee') }}</option>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}" data-name="{{ $employee->name }}"
                                            {{ old('employee_id') == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->name }} - {{ $employee->email }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('employee_id')
                                    <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">{{ __('debts.create.label_full_name') }}</label>
                                <input type="text" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 outline-none transition"
                                    name="employee_name" id="employee-name" value="{{ old('employee_name') }}" required>
                                @error('employee_name')
                                    <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">{{ __('debts.create.label_phone') }}</label>
                                <input type="text" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 outline-none transition font-mono" 
                                    name="employee_phone" value="{{ old('employee_phone') }}">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">{{ __('debts.create.label_document') }}</label>
                                <input type="text" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 outline-none transition font-mono" 
                                    name="employee_document" value="{{ old('employee_document') }}">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">{{ __('debts.create.label_debt_amount') }}</label>
                                <input type="number" step="0.01" min="0.01"
                                    class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-sm font-mono font-bold focus:ring-2 focus:ring-emerald-500 outline-none transition" 
                                    name="amount" value="{{ old('amount') }}" required>
                                @error('amount')
                                    <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif
                </div>

                @if ($type === 'product')
                    <!-- Produtos a Fiado -->
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-7 shadow-sm">
                        <div class="flex items-center space-x-3 border-b border-slate-100 dark:border-slate-800 pb-4 mb-4">
                            <div class="w-8 h-8 rounded-xl bg-blue-500/10 border border-blue-500/20 flex items-center justify-center text-blue-500 dark:text-blue-400 text-xs">
                                <i class="fa-solid fa-boxes-stacked"></i>
                            </div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white font-heading">{{ __('debts.create.products_section_title') }}</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 mb-4">
                            <div class="md:col-span-9">
                                <select class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 outline-none transition" id="product-select">
                                    <option value="">{{ __('debts.create.opt_select_product') }}</option>
                                    @foreach ($products as $product)
                                        @if ($product->stock_quantity > 0 || $product->type === 'service')
                                            <option value="{{ $product->id }}" 
                                                data-name="{{ $product->name }}"
                                                data-price="{{ $product->selling_price }}"
                                                data-stock="{{ $product->stock_quantity ?? 999 }}"
                                                data-type="{{ $product->type }}"
                                                @if ($product->stock_quantity <= 0 && $product->type === 'product') disabled @endif>
                                                {{ $product->name }} - MT {{ number_format($product->selling_price, 2, ',', '.') }}
                                                @if ($product->stock_quantity > 0)
                                                    ({{ $product->stock_quantity }} {{ __('debts.create.in_stock_suffix') }})
                                                @elseif ($product->type === 'product')
                                                    ({{ __('debts.create.opt_no_stock') }})
                                                @endif
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-3">
                                <button type="button" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-sm transition active:scale-95" onclick="addProduct()">
                                    <i class="fa-solid fa-plus"></i> {{ __('debts.create.btn_add') }}
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
                            <table class="w-full text-left text-xs" id="products-table">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-950/80 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] tracking-wider">
                                        <th class="p-3">{{ __('debts.create.th_product') }}</th>
                                        <th class="p-3 w-28">{{ __('debts.create.th_quantity') }}</th>
                                        <th class="p-3 text-right w-32">{{ __('debts.create.th_unit_price') }}</th>
                                        <th class="p-3 text-right w-32">{{ __('debts.create.th_subtotal') }}</th>
                                        <th class="p-3 text-center w-20">{{ __('debts.create.th_action') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="products-tbody" class="divide-y divide-slate-100 dark:divide-slate-800 bg-transparent">
                                    <!-- Produtos via JS -->
                                </tbody>
                                <tfoot>
                                    <tr class="bg-slate-50 dark:bg-slate-950/90 border-t border-slate-200 dark:border-slate-800">
                                        <td colspan="3" class="p-3 text-right font-bold text-slate-700 dark:text-slate-300 uppercase text-[10px]">{{ __('debts.create.total_general') }}</td>
                                        <td class="p-3 text-right font-black text-emerald-600 dark:text-emerald-400 font-mono text-sm" id="products-total">MT 0,00</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <input type="hidden" name="products" id="products-json">
                        @error('products')
                            <p class="text-rose-500 text-xs mt-2">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <!-- Detalhes da Dívida -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-7 shadow-sm">
                    <div class="flex items-center space-x-3 border-b border-slate-100 dark:border-slate-800 pb-4 mb-4">
                        <div class="w-8 h-8 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-500 dark:text-amber-400 text-xs">
                            <i class="fa-solid fa-info-circle"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white font-heading">{{ __('debts.create.terms_section_title') }}</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">{{ __('debts.create.label_debt_date') }}</label>
                            <input type="date" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 outline-none transition font-mono"
                                name="debt_date" value="{{ old('debt_date', date('Y-m-d')) }}" required>
                            @error('debt_date')
                                <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">{{ __('debts.create.label_due_date') }}</label>
                            <input type="date" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 outline-none transition font-mono"
                                name="due_date" value="{{ old('due_date') }}">
                            @error('due_date')
                                <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">{{ __('debts.create.label_description') }}</label>
                            <textarea class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs placeholder-slate-400 focus:ring-2 focus:ring-emerald-500 outline-none transition" name="description" rows="2" required>{{ old('description') }}</textarea>
                            @error('description')
                                <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">{{ __('debts.create.label_notes') }}</label>
                            <textarea class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs placeholder-slate-400 focus:ring-2 focus:ring-emerald-500 outline-none transition" name="notes" rows="2">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Resumo Lateral -->
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm sticky top-24 space-y-4">
                    <div class="flex items-center space-x-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-600 dark:text-emerald-400 text-xs">
                            <i class="fa-solid fa-calculator"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white font-heading">{{ __('debts.create.summary_title') }}</h3>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500 dark:text-slate-400">{{ __('debts.create.summary_type_label') }}</span>
                        <span class="font-bold text-slate-800 dark:text-slate-100">{{ $type === 'product' ? __('debts.create.summary_type_products') : __('debts.create.summary_type_money') }}</span>
                    </div>

                    @if ($type === 'product')
                        <div>
                            <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">{{ __('debts.create.summary_total_items') }}</span>
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100" id="summary-items">0 {{ __('debts.create.products_word') }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">{{ __('debts.create.summary_amount_total') }}</span>
                            <div class="text-xl font-black font-mono text-emerald-600 dark:text-emerald-400 mt-0.5" id="summary-total">MT 0,00</div>
                        </div>
                    @endif

                    <div class="border-t border-slate-100 dark:border-slate-800 pt-3">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">{{ __('debts.create.label_initial_payment') }}</label>
                        <input type="number" step="0.01" min="0" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white text-xs font-mono focus:ring-2 focus:ring-emerald-500 outline-none transition"
                            name="initial_payment" value="{{ old('initial_payment') }}" placeholder="0,00">
                        <span class="text-[10px] text-slate-400 mt-1 block">{{ __('debts.create.initial_payment_hint') }}</span>
                    </div>

                    <button type="submit" class="w-full py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md shadow-emerald-600/20 active:scale-95 transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i> {{ __('debts.create.btn_submit') }}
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

        let productsCart = [];

        document.getElementById('is-external')?.addEventListener('change', function() {
            const employeeSelect = document.getElementById('employee-select');
            const employeeName = document.getElementById('employee-name');
            if (this.checked) {
                employeeSelect.value = '';
                employeeSelect.disabled = true;
                employeeName.value = '';
                employeeName.readOnly = false;
                employeeName.placeholder = '{{ __('debts.create.ph_external_name') }}';
            } else {
                employeeSelect.disabled = false;
                employeeName.readOnly = true;
                employeeName.placeholder = '';
            }
        });

        document.getElementById('employee-select')?.addEventListener('change', function() {
            const selected = this.options[this.selectedIndex];
            const employeeName = document.getElementById('employee-name');
            employeeName.value = selected.dataset.name || '';
        });

        function addProduct() {
            const select = document.getElementById('product-select');
            const option = select.options[select.selectedIndex];
            if (!option.value) {
                Swal.fire({ icon: 'warning', text: @js(__('debts.create.js_select_product')) });
                return;
            }
            if (option.disabled) {
                Swal.fire({ icon: 'warning', text: @js(__('debts.create.js_no_stock')) });
                return;
            }

            const productType = option.dataset.type;
            const stock = productType === 'service' ? 9999 : parseInt(option.dataset.stock);

            const product = {
                product_id: parseInt(option.value),
                name: option.dataset.name,
                unit_price: parseFloat(option.dataset.price),
                stock: stock,
                quantity: 1
            };

            const existing = productsCart.find(p => p.product_id === product.product_id);
            if (existing) {
                if (existing.quantity < product.stock) {
                    existing.quantity++;
                } else {
                    Swal.fire({ icon: 'warning', text: @js(__('debts.create.js_max_stock')) + product.name });
                    return;
                }
            } else {
                productsCart.push(product);
            }

            updateCart();
            select.value = '';
        }

        function removeProduct(index) {
            productsCart.splice(index, 1);
            updateCart();
        }

        function updateQuantity(index, value) {
            const qty = parseInt(value);
            if (qty > 0 && qty <= productsCart[index].stock) {
                productsCart[index].quantity = qty;
                updateCart();
            }
        }

        function updateCart() {
            const tbody = document.getElementById('products-tbody');
            let total = 0;
            tbody.innerHTML = '';
            productsCart.forEach((item, index) => {
                const subtotal = item.quantity * item.unit_price;
                total += subtotal;
                tbody.innerHTML += `
                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition">
                        <td class="p-3 text-slate-900 dark:text-white font-semibold">${escapeHtml(item.name)}</td>
                        <td class="p-3">
                            <input type="number" class="w-20 px-2 py-1 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-white text-xs font-mono text-center focus:ring-1 focus:ring-emerald-500 outline-none" 
                                   value="${item.quantity}" min="1" max="${item.stock}"
                                   onchange="updateQuantity(${index}, this.value)">
                        </td>
                        <td class="p-3 text-right font-mono text-slate-600 dark:text-slate-300">MT ${item.unit_price.toFixed(2)}</td>
                        <td class="p-3 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400">MT ${subtotal.toFixed(2)}</td>
                        <td class="p-3 text-center">
                            <button aria-label="{{ __('layout.a11y.remove_item') }}" type="button" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 text-xs transition" onclick="removeProduct(${index})">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });

            document.getElementById('products-total').textContent = `MT ${total.toFixed(2)}`;
            document.getElementById('summary-items').textContent = `${productsCart.length} {{ __('debts.create.products_word') }}`;
            document.getElementById('summary-total').textContent = `MT ${total.toFixed(2)}`;
            document.getElementById('products-json').value = JSON.stringify(productsCart);
        }

        document.getElementById('debt-form').addEventListener('submit', function(e) {
            @if ($type === 'product')
                if (productsCart.length === 0) {
                    e.preventDefault();
                    Swal.fire({ icon: 'warning', text: @js(__('debts.create.js_add_one_product')) });
                    return false;
                }
            @endif
        });
    </script>
@endpush
