@extends('layouts.app')

@section('title', __('products.create.title'))
@section('page-title', __('products.create.page_title'))

@php
    $theme = tenant_theme();
    $isPharmacy = current_tenant()?->isPharmacy() ?? false;
@endphp

@section('content')
<div class="max-w-full mx-auto space-y-5" x-data="{ itemType: '{{ old('type', 'product') }}', hasBatch: {{ $isPharmacy ? 'true' : 'false' }} }">

    <x-ui.page-header
        :title="$isPharmacy ? __('products.create.header_pharmacy') : __('products.create.header_general')"
        subtitle="{{ __('products.create.subtitle') }}"
        :icon="$isPharmacy ? 'fa-solid fa-pills' : 'fa-solid fa-box-open'"
    >
        <a href="{{ route('products.index') }}"
           class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs border border-slate-200 dark:border-slate-800 transition shadow-sm">
            <i class="fa-solid fa-arrow-left"></i>
            <span>{{ __('products.create.back_catalog') }}</span>
        </a>
    </x-ui.page-header>

    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-7 shadow-sm">
        <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-4">
                <div>
                    <h2 class="text-base font-black text-slate-900 dark:text-white font-heading">
                        <span x-text="itemType === 'service' ? '{{ __('products.create.section_service') }}' : '{{ __('products.create.section_product') }}'"></span>
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('products.create.section_desc') }}</p>
                </div>

                <div class="flex items-center gap-2">
                    <span x-show="itemType === 'service'" class="px-3 py-1 rounded-full text-xs font-bold bg-teal-500/10 text-teal-600 dark:text-teal-400 border border-teal-500/30 flex items-center gap-1.5">
                        <i class="fa-solid fa-screwdriver-wrench"></i> {{ __('products.create.badge_service') }}
                    </span>
                    @if($isPharmacy)
                        <span x-show="itemType !== 'service'" class="px-3 py-1 rounded-full text-xs font-bold border {{ $theme['badge'] }} flex items-center gap-1.5">
                            <i class="fa-solid fa-pills"></i> {{ __('products.create.badge_pharmacy') }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Seletor de Ícone ou Fotografia com Conversor Invisível <= 128 KB --}}
            @include('products.partials.visual-selector', ['isPharmacy' => $isPharmacy])

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('products.create.type_label') }}</label>
                    <select name="type" x-model="itemType" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                        <option value="product">{{ __('products.create.type_product') }}</option>
                        <option value="service">{{ __('products.create.type_service') }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('products.create.category') }}</label>
                    <select name="category_id" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('products.create.supplier') }}</label>
                    <select name="supplier_id" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                        <option value="">{{ __('products.create.supplier_select') }}</option>
                        @foreach($suppliers ?? [] as $sup)
                            <option value="{{ $sup->id }}" @selected(old('supplier_id') == $sup->id)>{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                        <span x-show="itemType === 'service'">{{ __('products.create.name_service') }}</span>
                        <span x-show="itemType !== 'service'">{{ $isPharmacy ? __('products.create.name_pharma') : __('products.create.name_product') }}</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           :placeholder="itemType === 'service' ? '{{ $isPharmacy ? __('products.create.ph_service_pharma') : __('products.create.ph_service') }}' : '{{ $isPharmacy ? __('products.create.ph_product_pharma') : __('products.create.ph_product') }}'"
                           class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                    @error('name') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('products.create.barcode') }}</label>
                    <input type="text" name="barcode" value="{{ old('barcode') }}" placeholder="{{ __('products.create.barcode_ph') }}"
                           class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('products.create.sku') }}</label>
                    <input type="text" name="sku" value="{{ old('sku') }}" placeholder="{{ $isPharmacy ? __('products.create.sku_ph_pharma') : __('products.create.sku_ph') }}"
                           class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('products.create.purchase_price') }}</label>
                    <input type="number" step="0.01" name="purchase_price" value="{{ old('purchase_price', '0.00') }}"
                           class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('products.create.selling_price') }}</label>
                    <input type="number" step="0.01" name="selling_price" value="{{ old('selling_price') }}" required
                           class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none font-mono font-bold">
                </div>

                {{-- Stock Fields (Visible only for Physical Products) --}}
                <div x-show="itemType !== 'service'" class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:col-span-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('products.create.stock_initial') }}</label>
                        <input type="number" name="stock_quantity" value="{{ old('stock_quantity', 0) }}"
                               class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('products.create.stock_min') }}</label>
                        <input type="number" name="min_stock_level" value="{{ old('min_stock_level', 5) }}"
                               class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none font-mono">
                    </div>
                </div>

                {{-- Service Info Box --}}
                <div x-show="itemType === 'service'" class="sm:col-span-2 p-4 rounded-2xl bg-teal-500/10 border border-teal-500/20 flex items-start gap-3">
                    <i class="fa-solid fa-screwdriver-wrench text-teal-600 dark:text-teal-400 text-lg mt-0.5"></i>
                    <div>
                        <div class="text-xs font-bold text-teal-800 dark:text-teal-300">{{ __('products.create.service_box_title') }}</div>
                        <p class="text-[11px] text-slate-600 dark:text-slate-400 mt-0.5">{{ __('products.create.service_box_desc') }}</p>
                    </div>
                </div>
            </div>

            {{-- SECÇÃO ESPECIALIZADA: PROMOÇÃO & DESCONTO AUTOMÁTICO --}}
            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-4" x-data="{ isOnPromo: {{ old('is_on_promotion') ? 'true' : 'false' }} }">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <i class="fa-solid fa-tags text-rose-500"></i> {{ __('products.create.promo_title') }}
                        </h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('products.create.promo_desc') }}</p>
                    </div>

                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_on_promotion" value="1" x-model="isOnPromo" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 dark:bg-slate-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-rose-500"></div>
                    </label>
                </div>

                <div x-show="isOnPromo" x-transition class="p-5 rounded-2xl bg-rose-50/50 dark:bg-slate-950/80 border border-rose-200 dark:border-rose-500/20 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-rose-600 dark:text-rose-400 mb-1">
                            {{ __('products.create.promo_price') }}
                        </label>
                        <input type="number" step="0.01" name="promotional_price" value="{{ old('promotional_price') }}"
                               placeholder="{{ __('products.create.promo_price_ph') }}"
                               class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-rose-500 outline-none font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-rose-600 dark:text-rose-400 mb-1">
                            {{ __('products.create.promo_percent') }}
                        </label>
                        <input type="number" step="0.1" min="0" max="100" name="promotion_discount_percent" value="{{ old('promotion_discount_percent') }}"
                               placeholder="{{ __('products.create.promo_percent_ph') }}"
                               class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-rose-500 outline-none font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">
                            {{ __('products.create.promo_ends') }}
                        </label>
                        <input type="datetime-local" name="promotion_ends_at" value="{{ old('promotion_ends_at') }}"
                               class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-rose-500 outline-none">
                    </div>
                </div>
            </div>

            {{-- SECÇÃO ESPECIALIZADA: CONTROLO DE LOTE & VALIDADE --}}
            <div x-show="itemType !== 'service'" class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <i class="fa-solid fa-calendar-check text-emerald-500"></i> {{ __('products.create.batch_title') }}
                        </h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('products.create.batch_desc') }}</p>
                    </div>

                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" x-model="hasBatch" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 dark:bg-slate-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                    </label>
                </div>

                <div x-show="hasBatch" x-transition class="p-5 rounded-2xl bg-emerald-50/50 dark:bg-slate-950/80 border border-emerald-200 dark:border-emerald-500/20 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-emerald-700 dark:text-emerald-400 mb-1">
                            {{ __('products.create.batch_number') }}
                        </label>
                        <input type="text" name="batch_number" value="{{ old('batch_number') }}"
                               placeholder="{{ __('products.create.batch_number_ph') }}"
                               class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-emerald-700 dark:text-emerald-400 mb-1">
                            {{ __('products.create.expiry_date') }}
                        </label>
                        <input type="date" name="expiry_date" value="{{ old('expiry_date') }}"
                               class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">
                            {{ __('products.create.manufacture_date') }}
                        </label>
                        <input type="date" name="manufacture_date" value="{{ old('manufacture_date') }}"
                               class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                    </div>

                    <div class="flex items-center pt-5">
                        <div class="text-[11px] text-slate-600 dark:text-slate-400 leading-tight">
                            <i class="fa-solid fa-shield-halved text-emerald-500 mr-1"></i>
                            {{ __('products.create.alert_before') }} <strong>{{ __('products.create.alert_days') }}</strong> {{ __('products.create.alert_after') }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ route('products.index') }}"
                   class="w-1/3 py-3 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs rounded-xl text-center transition">
                    {{ __('products.create.cancel') }}
                </a>
                <button type="submit"
                        class="w-2/3 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm shadow-sm shadow-emerald-500/20 transition cursor-pointer">
                    {{ __('products.create.submit') }}
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
