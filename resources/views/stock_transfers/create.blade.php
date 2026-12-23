@extends('layouts.app')

@section('title', __('stock_transfers.new'))
@section('page-title', __('stock_transfers.new'))
@section('title-icon', 'fa-right-left')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('stock-transfers.index') }}">{{ __('stock_transfers.title') }}</a></li>
    <li class="breadcrumb-item active">{{ __('stock_transfers.new') }}</li>
@endsection

@section('content')
<div class="mx-auto max-w-7xl space-y-5"
     x-data="{
         fromBranchId: '{{ old('from_branch_id', $currentBranchId ?? ($branches->first()->id ?? '')) }}',
         toBranchId: '{{ old('to_branch_id', '') }}',
         search: '',
         products: @js($productsPayload),
         stockMap: @js($stockByProductAndBranch),
         cart: [],
         notes: @js(old('notes', '')),
         availableFor(productId) {
             if (!this.fromBranchId) return 0;
             return Number(this.stockMap[productId + ':' + this.fromBranchId] ?? 0);
         },
         get filteredProducts() {
             if (!this.fromBranchId) return [];
             const term = this.search.trim().toLowerCase();
             return this.products.filter(p => {
                 if (this.availableFor(p.id) <= 0) return false;
                 if (!term) return true;
                 return p.name.toLowerCase().includes(term) || (p.sku || '').toLowerCase().includes(term);
             });
         },
         inCart(productId) {
             return this.cart.find(i => i.product_id === productId);
         },
         onSourceChange() {
             // Drop or clamp cart items that are no longer available in the new source branch
             this.cart = this.cart.filter(item => this.availableFor(item.product_id) > 0).map(item => {
                 const max = this.availableFor(item.product_id);
                 return { ...item, quantity: Math.min(item.quantity, max), max };
             });
         },
         addProduct(p) {
             const max = this.availableFor(p.id);
             if (max <= 0) return;
             const existing = this.inCart(p.id);
             if (existing) {
                 if (existing.quantity < max) {
                     existing.quantity = Math.round((existing.quantity + 1) * 1000) / 1000;
                     if (existing.quantity > max) existing.quantity = max;
                 } else {
                     Swal.fire({ icon: 'warning', text: @js(__('stock_transfers.js_max_stock')) });
                 }
                 return;
             }
             this.cart.push({
                 product_id: p.id,
                 name: p.name,
                 sku: p.sku,
                 unit: p.unit,
                 quantity: max >= 1 ? 1 : max,
                 max,
             });
         },
         increment(item) {
             const max = this.availableFor(item.product_id);
             if (item.quantity + 1 <= max) {
                 item.quantity = Math.round((Number(item.quantity) + 1) * 1000) / 1000;
             } else {
                 item.quantity = max;
                 Swal.fire({ icon: 'warning', text: @js(__('stock_transfers.js_max_stock')) });
             }
         },
         decrement(item) {
             const next = Math.round((Number(item.quantity) - 1) * 1000) / 1000;
             if (next <= 0) {
                 this.removeItem(item.product_id);
                 return;
             }
             item.quantity = next;
         },
         clampQty(item) {
             const max = this.availableFor(item.product_id);
             let q = Number(item.quantity);
             if (!Number.isFinite(q) || q <= 0) q = 0.001;
             if (q > max) q = max;
             item.quantity = Math.round(q * 1000) / 1000;
         },
         removeItem(productId) {
             this.cart = this.cart.filter(i => i.product_id !== productId);
         },
         clearCart() {
             this.cart = [];
         },
         get sameBranch() {
             return this.fromBranchId && this.toBranchId && String(this.fromBranchId) === String(this.toBranchId);
         },
         get totalQty() {
             return this.cart.reduce((sum, i) => sum + Number(i.quantity || 0), 0);
         },
         fmt(n) {
             return new Intl.NumberFormat(undefined, { maximumFractionDigits: 3 }).format(Number(n || 0));
         },
         submitGuide(e) {
             if (this.sameBranch) {
                 e.preventDefault();
                 Swal.fire({ icon: 'warning', text: @js(__('stock_transfers.same_branch')) });
                 return;
             }
             if (this.cart.length === 0) {
                 e.preventDefault();
                 Swal.fire({ icon: 'warning', text: @js(__('stock_transfers.js_empty_cart')) });
                 return;
             }
         }
     }">

    {{-- Header --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('stock-transfers.index') }}"
               class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 transition hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-300">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>{{ __('stock_transfers.back') }}
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('stock_transfers.new') }}</h1>
            <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">{{ __('stock_transfers.confirm_help') }}</p>
        </div>
    </header>

    @if($branches->count() < 2)
        <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200">{{ __('stock_transfers.branches_required') }}</div>
    @elseif($products->isEmpty())
        <div role="status" class="rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">{{ __('stock_transfers.products_required') }}</div>
    @else
        @if($errors->any())
            <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-200">
                <p class="font-semibold">{{ __('stock_transfers.errors_title') }}</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Branch Selector Bar --}}
        <div class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-2 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <label for="from_branch_id" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('stock_transfers.from_branch') }}</label>
                <select id="from_branch_id" x-model="fromBranchId" @change="onSourceChange()"
                        class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm font-medium text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    <option value="">{{ __('stock_transfers.select') }}</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}{{ $branch->code ? ' · ' . $branch->code : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="to_branch_id" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('stock_transfers.to_branch') }}</label>
                <select id="to_branch_id" x-model="toBranchId"
                        class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm font-medium text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    <option value="">{{ __('stock_transfers.select') }}</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}{{ $branch->code ? ' · ' . $branch->code : '' }}</option>
                    @endforeach
                </select>
                <p x-show="sameBranch" x-cloak class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-300">{{ __('stock_transfers.same_branch') }}</p>
            </div>
        </div>

        {{-- POS-Style 2-Column Layout --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-start">
            {{-- Left: Searchable Product Grid --}}
            <section class="lg:col-span-7 space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:p-5 dark:border-slate-800 dark:bg-slate-900">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400" aria-hidden="true"></i>
                    <input type="text"
                           x-model="search"
                           placeholder="{{ __('stock_transfers.search_placeholder') }}"
                           class="min-h-11 w-full rounded-xl border border-slate-300 bg-slate-50 pl-10 pr-4 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:focus:bg-slate-950">
                </div>

                <template x-if="!fromBranchId">
                    <div class="rounded-xl border border-dashed border-slate-300 px-4 py-12 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        {{ __('stock_transfers.select_source_first') }}
                    </div>
                </template>

                <template x-if="fromBranchId && filteredProducts.length === 0">
                    <div class="rounded-xl border border-dashed border-slate-300 px-4 py-12 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        {{ __('stock_transfers.no_products_found') }}
                    </div>
                </template>

                <div x-show="fromBranchId && filteredProducts.length > 0" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <template x-for="p in filteredProducts" :key="p.id">
                        <div class="flex flex-col justify-between rounded-xl border p-3.5 transition"
                             :class="inCart(p.id) ? 'border-indigo-500 bg-indigo-50/40 dark:border-indigo-500/60 dark:bg-indigo-500/10' : 'border-slate-200 bg-white hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-950/50 dark:hover:border-indigo-500/40'">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 font-mono text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"
                                          x-text="fmt(availableFor(p.id)) + ' ' + p.unit"></span>
                                    <span x-show="inCart(p.id)" class="rounded-full bg-indigo-600 px-2 py-0.5 text-[10px] font-bold text-white"
                                          x-text="inCart(p.id) ? fmt(inCart(p.id).quantity) : ''"></span>
                                </div>
                                <h3 class="mt-2 line-clamp-2 text-sm font-semibold text-slate-900 dark:text-white" x-text="p.name"></h3>
                                <p x-show="p.sku" class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400" x-text="p.sku"></p>
                            </div>
                            <button type="button" @click="addProduct(p)"
                                    class="mt-3 inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-indigo-500 cursor-pointer">
                                <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i>
                                <span x-text="inCart(p.id) ? @js(__('stock_transfers.added')) : @js(__('stock_transfers.add_to_guide'))"></span>
                            </button>
                        </div>
                    </template>
                </div>
            </section>

            {{-- Right: Dispatch Guide Cart --}}
            <form method="POST" action="{{ route('stock-transfers.store') }}" @submit="submitGuide($event)"
                  class="lg:col-span-5 space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 dark:border-slate-800 dark:bg-slate-900">
                @csrf
                <input type="hidden" name="from_branch_id" :value="fromBranchId">
                <input type="hidden" name="to_branch_id" :value="toBranchId">
                <input type="hidden" name="items_json" :value="JSON.stringify(cart.map(i => ({ product_id: i.product_id, quantity: Number(i.quantity) })))">

                <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('stock_transfers.cart_title') }}</h2>
                        <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300" x-text="cart.length"></span>
                    </div>
                    <button type="button" x-show="cart.length > 0" @click="clearCart()"
                            class="text-xs font-semibold text-rose-600 hover:text-rose-500 dark:text-rose-400 cursor-pointer">
                        {{ __('stock_transfers.cart_clear') }}
                    </button>
                </div>

                <template x-if="cart.length === 0">
                    <div class="rounded-xl border border-dashed border-slate-300 px-4 py-10 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        <i class="fa-solid fa-boxes-packing mb-2 text-2xl text-slate-300 dark:text-slate-600" aria-hidden="true"></i>
                        <p>{{ __('stock_transfers.cart_empty') }}</p>
                    </div>
                </template>

                <div x-show="cart.length > 0" class="max-h-96 space-y-2.5 overflow-y-auto pr-1">
                    <template x-for="item in cart" :key="item.product_id">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950/60">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-semibold text-slate-900 dark:text-white" x-text="item.name"></p>
                                    <p class="text-[10px] text-slate-500 dark:text-slate-400" x-text="@js(__('stock_transfers.available')) + ': ' + fmt(availableFor(item.product_id)) + ' ' + item.unit"></p>
                                </div>
                                <button type="button" @click="removeItem(item.product_id)"
                                        aria-label="{{ __('layout.a11y.remove_item') }}"
                                        class="text-slate-400 hover:text-rose-500 transition cursor-pointer">
                                    <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="mt-2.5 flex items-center gap-2">
                                <button type="button" @click="decrement(item)" aria-label="−"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 cursor-pointer">−</button>
                                <input type="number" step="0.001" min="0.001" :max="availableFor(item.product_id)"
                                       x-model="item.quantity" @blur="clampQty(item)"
                                       class="h-8 w-24 rounded-lg border border-slate-300 bg-white px-2 text-center font-mono text-xs font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                                <button type="button" @click="increment(item)" aria-label="+"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 cursor-pointer">+</button>
                                <span class="ml-auto text-[11px] font-medium text-slate-500 dark:text-slate-400" x-text="item.unit"></span>
                            </div>
                        </div>
                    </template>
                </div>

                <div>
                    <label for="notes" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('stock_transfers.notes') }}</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="500" x-model="notes"
                              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white"></textarea>
                    <p class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">{{ __('stock_transfers.notes_hint') }}</p>
                </div>

                <div class="flex items-center justify-between border-t border-slate-200 pt-3 text-xs dark:border-slate-800">
                    <span class="font-semibold text-slate-600 dark:text-slate-400">{{ __('stock_transfers.total_qty') }}</span>
                    <span class="font-mono text-base font-black text-slate-900 dark:text-white" x-text="fmt(totalQty)"></span>
                </div>

                <button type="submit"
                        :disabled="cart.length === 0 || !fromBranchId || !toBranchId || sameBranch"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    <span>{{ __('stock_transfers.submit') }}</span>
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
