@extends('layouts.app')

@section('title', __('orders.edit.meta_title') . $order->id)
@section('page-title', __('orders.edit.meta_title') . $order->id)

@php
    $theme = tenant_theme();
    $cartItems = $order->items->map(function($it) {
        return [
            'product_id' => $it->product_id,
            'name' => $it->item_name ?? ($it->product?->name ?? __('sales.create.modals.th_article')),
            'quantity' => (float) $it->quantity,
            'price' => (float) $it->unit_price
        ];
    })->values();
@endphp

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-slate-900/80 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl">
        <div>
            <h2 class="text-lg font-black font-heading text-white flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-amber-400"></i>
                {{ __('orders.edit.header_title') }} #{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}
            </h2>
            <p class="text-xs text-slate-400">{{ __('orders.edit.subtitle') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('orders.show', $order->id) }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs rounded-xl flex items-center gap-2 transition">
                <i class="fa-solid fa-eye"></i> {{ __('orders.edit.view_order') }}
            </a>
            <a href="{{ route('orders.index') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs rounded-xl flex items-center gap-2 transition">
                <i class="fa-solid fa-arrow-left"></i> {{ __('orders.edit.back') }}
            </a>
        </div>
    </div>

    <form id="order-form" action="{{ route('orders.update', $order->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="estimated_amount" id="estimated_amount" value="{{ $order->estimated_amount }}">
        <input type="hidden" name="items" id="items-json" value="">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">

                <!-- Itens da Encomenda -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
                    <div class="flex items-center space-x-3 border-b border-slate-800 pb-4 mb-4">
                        <div class="w-8 h-8 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-400 text-xs">
                            <i class="fa-solid fa-boxes-stacked"></i>
                        </div>
                        <h3 class="text-sm font-black text-white font-heading">{{ __('orders.create.items_title') }}</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 mb-4">
                        <div class="md:col-span-9">
                            <select class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-white text-xs focus:ring-1 focus:ring-emerald-500" id="product-select">
                                <option value="">{{ __('orders.create.select_product') }}</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $product->selling_price }}">
                                        {{ $product->name }} (MT {{ number_format($product->selling_price, 2, ',', '.') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <button type="button" class="w-full py-2.5 rounded-xl {{ $theme['btn'] }} text-xs flex items-center justify-center gap-2" onclick="addItemToCart()">
                                <i class="fa-solid fa-plus"></i> {{ __('orders.create.add') }}
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-slate-800">
                        <table class="w-full text-left text-xs" id="cart-table">
                            <thead>
                                <tr class="bg-slate-950 border-b border-slate-800 text-slate-400 uppercase text-[10px] tracking-wider">
                                    <th class="p-3">{{ __('orders.create.th_item') }}</th>
                                    <th class="p-3 w-28 text-center">{{ __('orders.create.th_quantity') }}</th>
                                    <th class="p-3 text-right w-32">{{ __('orders.create.th_unit_price') }}</th>
                                    <th class="p-3 text-right w-32">{{ __('orders.create.th_subtotal') }}</th>
                                    <th class="p-3 text-center w-16">{{ __('orders.create.th_action') }}</th>
                                </tr>
                            </thead>
                            <tbody id="cart-items" class="divide-y divide-slate-800/60 bg-transparent">
                                <!-- Preenchido via JS -->
                            </tbody>
                        </table>
                    </div>
                    @error('items')
                        <p class="text-rose-400 text-xs mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Detalhes & Descrição -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl space-y-4">
                    <h3 class="text-sm font-black text-white font-heading border-b border-slate-800 pb-3">{{ __('orders.create.specs_title') }}</h3>
                    
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">{{ __('orders.edit.description_label') }}</label>
                        <textarea name="description" rows="3" required class="w-full p-3 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-1 focus:ring-emerald-500 outline-none">{{ old('description', $order->description) }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">{{ __('orders.create.internal_notes') }}</label>
                        <textarea name="notes" rows="2" class="w-full p-3 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-1 focus:ring-emerald-500 outline-none">{{ old('notes', $order->notes) }}</textarea>
                    </div>
                </div>

            </div>

            <!-- Coluna Lateral: Cliente e Valores -->
            <div class="space-y-6">
                
                <!-- Dados do Cliente -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl space-y-4">
                    <h3 class="text-sm font-black text-white font-heading border-b border-slate-800 pb-3">{{ __('orders.edit.customer_id_title') }}</h3>
                    
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">{{ __('sales.create.modals.customer_name') }}</label>
                        <input type="text" name="customer_name" value="{{ old('customer_name', $order->customer_name) }}" required class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-1 focus:ring-emerald-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">{{ __('orders.edit.phone_label') }}</label>
                        <input type="text" name="customer_phone" value="{{ old('customer_phone', $order->customer_phone) }}" class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-1 focus:ring-emerald-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">{{ __('orders.edit.delivery_date_label') }}</label>
                        <input type="date" name="delivery_date" value="{{ old('delivery_date', $order->delivery_date ? \Carbon\Carbon::parse($order->delivery_date)->format('Y-m-d') : '') }}" class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-1 focus:ring-emerald-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">{{ __('orders.edit.priority_label') }}</label>
                        <select name="priority" class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-1 focus:ring-emerald-500 outline-none">
                            <option value="low" {{ old('priority', $order->priority) === 'low' ? 'selected' : '' }}>{{ __('sales.create.modals.prio_low') }}</option>
                            <option value="medium" {{ old('priority', $order->priority) === 'medium' ? 'selected' : '' }}>{{ __('sales.create.modals.prio_medium') }}</option>
                            <option value="high" {{ old('priority', $order->priority) === 'high' ? 'selected' : '' }}>{{ __('sales.create.modals.prio_high') }}</option>
                            <option value="urgent" {{ old('priority', $order->priority) === 'urgent' ? 'selected' : '' }}>{{ __('sales.create.modals.prio_urgent') }}</option>
                        </select>
                    </div>
                </div>

                <!-- Totais e Pagamento -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl space-y-4">
                    <h3 class="text-sm font-black text-white font-heading border-b border-slate-800 pb-3">{{ __('orders.edit.financial_summary') }}</h3>
                    
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-slate-400">{{ __('orders.edit.total_estimated') }}</span>
                        <span class="text-lg font-black font-mono text-white" id="display-total">MT 0,00</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">{{ __('orders.edit.advance_paid') }}</label>
                        <input type="number" step="0.01" min="0" name="advance_payment" id="advance_payment" value="{{ old('advance_payment', $order->advance_payment) }}" oninput="updateTotals()" class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-emerald-400 font-mono focus:ring-1 focus:ring-emerald-500 outline-none">
                    </div>

                    <div class="flex justify-between items-center text-xs pt-2 border-t border-slate-800">
                        <span class="text-slate-400">{{ __('orders.edit.pending_balance') }}</span>
                        <span class="text-base font-black font-mono text-amber-400" id="display-balance">MT 0,00</span>
                    </div>

                    <button type="submit" class="w-full py-3 rounded-2xl {{ $theme['btn'] }} text-sm hover:scale-105 active:scale-95 transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-check"></i> {{ __('sales.create.modals.save_changes') }}
                    </button>
                </div>

            </div>
        </div>
    </form>
</div>

<script>
    // C13 SEC-14: nomes vêm de dados escritos pelos utilizadores; escapar antes de os pôr em innerHTML.
    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    let cart = @json($cartItems);

    function renderCart() {
        const tbody = document.getElementById('cart-items');
        tbody.innerHTML = '';

        if (cart.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="p-4 text-center text-slate-500">{{ __('orders.edit.js_no_items') }}</td></tr>`;
            updateTotals();
            return;
        }

        cart.forEach((item, index) => {
            const subtotal = item.quantity * item.price;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="p-3 font-bold text-white">${escapeHtml(item.name)}</td>
                <td class="p-3 text-center">
                    <input type="number" min="1" step="1" value="${item.quantity}" onchange="updateQty(${index}, this.value)" class="w-20 px-2 py-1 bg-slate-950 border border-slate-800 rounded-lg text-center text-white text-xs">
                </td>
                <td class="p-3 text-right font-mono text-slate-300">${item.price.toFixed(2)} MT</td>
                <td class="p-3 text-right font-mono font-bold text-white">${subtotal.toFixed(2)} MT</td>
                <td class="p-3 text-center">
                    <button aria-label="{{ __('layout.a11y.remove_item') }}" type="button" onclick="removeItem(${index})" class="w-6 h-6 rounded-md bg-rose-500/10 text-rose-400 hover:bg-rose-500/20 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-trash-can text-[10px]"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        updateTotals();
    }

    function addItemToCart() {
        const select = document.getElementById('product-select');
        const selectedOpt = select.options[select.selectedIndex];
        if (!select.value) return;

        const id = parseInt(select.value);
        const name = selectedOpt.getAttribute('data-name');
        const price = parseFloat(selectedOpt.getAttribute('data-price')) || 0;

        const existing = cart.find(item => item.product_id === id);
        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({ product_id: id, name: name, quantity: 1, price: price });
        }

        select.value = '';
        renderCart();
    }

    function updateQty(index, val) {
        const qty = parseFloat(val);
        if (qty > 0) {
            cart[index].quantity = qty;
        }
        renderCart();
    }

    function removeItem(index) {
        cart.splice(index, 1);
        renderCart();
    }

    function updateTotals() {
        let total = 0;
        cart.forEach(item => {
            total += (item.quantity * item.price);
        });

        const advance = parseFloat(document.getElementById('advance_payment').value) || 0;
        const balance = Math.max(0, total - advance);

        document.getElementById('display-total').innerText = 'MT ' + total.toLocaleString('pt-MZ', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('display-balance').innerText = 'MT ' + balance.toLocaleString('pt-MZ', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('estimated_amount').value = total;

        const formattedItems = cart.map(item => ({
            product_id: item.product_id,
            item_name: item.name,
            quantity: item.quantity,
            unit_price: item.price
        }));

        document.getElementById('items-json').value = JSON.stringify(formattedItems);
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderCart();
    });
</script>
@endsection