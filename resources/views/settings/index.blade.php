@extends('layouts.app')

@section('title', __('settings.page_title'))
@section('page-title', __('settings.page_heading'))

@php
    $theme = tenant_theme();
    $activeTab = request('tab', 'empresa');
@endphp

@section('content')
<div class="space-y-6" x-data="{ 
    currentTab: '{{ $activeTab }}', 
    primaryColor: '{{ $settings['primary_color'] ?? $theme['hex'] }}',
    kpisCollapsed: localStorage.getItem('settings_metrics_collapsed') === 'true',
    toggleKpis() {
        this.kpisCollapsed = !this.kpisCollapsed;
        localStorage.setItem('settings_metrics_collapsed', this.kpisCollapsed);
    }
}">

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-surface-card border border-border-default rounded-3xl p-5 shadow-xl backdrop-blur-xl">
        <div>
            <h2 class="text-lg font-black font-heading text-content-main flex items-center gap-2">
                <i class="fa-solid fa-gears {{ $theme['text_accent'] }}"></i> {{ __('settings.topbar_title') }}
            </h2>
            <p class="text-xs text-content-dimmed">{{ __('settings.topbar_subtitle') }}</p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('dashboard.index') }}" class="px-3.5 sm:px-4 py-2 bg-surface-hover hover:bg-surface-active text-content-main font-bold text-xs rounded-xl flex items-center gap-2 transition" title="{{ __('settings.back_title') }}">
                <i class="fa-solid fa-arrow-left"></i>
                <span class="hidden sm:inline">{{ __('settings.back') }}</span>
            </a>
            <button type="button" onclick="document.getElementById('settings-main-form').submit();" class="px-4 sm:px-5 py-2 rounded-xl {{ $theme['btn'] }} text-xs font-bold shadow-sm hover:scale-105 active:scale-95 transition flex items-center gap-2 cursor-pointer" title="{{ __('settings.save_title') }}">
                <i class="fa-solid fa-floppy-disk"></i>
                <span class="hidden sm:inline">{{ __('settings.save') }}</span>
            </button>
        </div>
    </div>

    <!-- Quick Stat Cards Section with Collapsible State -->
    <div class="space-y-3">
        <!-- Compact 1-line Summary Bar (when collapsed) -->
        <div x-show="kpisCollapsed" x-cloak class="bg-surface-card/60 backdrop-blur-xl border border-border-default/60 rounded-2xl px-4 py-2.5 flex items-center justify-between text-xs">
            <div class="flex items-center gap-3 sm:gap-6 flex-wrap">
                <span class="text-content-dimmed font-medium flex items-center gap-1.5 cursor-pointer hover:text-content-main transition" @click="currentTab = 'empresa'" title="{{ __('settings.kpi_company_title') }}">
                    <i class="fa-solid fa-building text-emerald-400"></i>
                    {{ __('settings.kpi_company_label') }} <strong class="text-content-main font-bold">{{ $tenant?->name ?? __('settings.company_fallback') }}</strong>
                </span>
                <span class="text-content-dimmed font-medium flex items-center gap-1.5 cursor-pointer hover:text-content-main transition" @click="currentTab = 'fiscal'" title="{{ __('settings.kpi_fiscal_title') }}">
                    <i class="fa-solid fa-file-invoice-dollar text-blue-400"></i>
                    {{ __('settings.nuit_label') }} <strong class="text-content-main font-bold font-mono">{{ $tenant?->nuit ?? $settings['company_nuit'] ?? __('settings.na') }}</strong>
                </span>
                <span class="text-content-dimmed font-medium flex items-center gap-1.5 cursor-pointer hover:text-content-main transition" @click="currentTab = 'pos'" title="{{ __('settings.kpi_pos_title') }}">
                    <i class="fa-solid fa-receipt text-amber-400"></i>
                    {{ __('settings.kpi_pos_label') }} <strong class="text-content-main font-bold">{{ __('settings.receipt_size_prefix') }} {{ $settings['receipt_paper_size'] ?? '80mm' }}</strong>
                </span>
                <span class="text-content-dimmed font-medium hidden md:flex items-center gap-1.5 cursor-pointer hover:text-content-main transition" @click="currentTab = 'acesso'" title="{{ __('settings.kpi_rbac_title') }}">
                    <i class="fa-solid fa-user-shield text-indigo-400"></i>
                    {{ __('settings.rbac_label') }} <strong class="text-content-main font-bold">{{ __('settings.rbac_profiles') }}</strong>
                </span>
            </div>
            <button @click="toggleKpis()" class="text-content-dimmed hover:text-content-main text-xs font-semibold flex items-center gap-1 transition px-2 py-1 rounded-lg hover:bg-surface-hover" title="{{ __('settings.expand_title') }}">
                <span class="hidden sm:inline">{{ __('settings.expand') }}</span>
                <i class="fa-solid fa-chevron-down text-[10px]"></i>
            </button>
        </div>

        <!-- Expanded KPI Summary Cards -->
        <div x-show="!kpisCollapsed" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <!-- Empresa & Marca -->
            <div @click="currentTab = 'empresa'" class="bg-surface-card rounded-2xl p-4 border border-border-default shadow-md flex items-center gap-3 hover:border-emerald-500/50 cursor-pointer transition relative group">
                <div class="w-1.5 h-8 rounded-full bg-emerald-500 shrink-0"></div>
                <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-base font-bold shrink-0 border border-emerald-500/20">
                    <i class="fa-solid fa-building"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-content-dimmed block">{{ __('settings.card_brand_label') }}</span>
                        <button @click.stop="toggleKpis()" class="text-content-dimmed hover:text-content-main opacity-0 group-hover:opacity-100 transition text-[10px]" title="{{ __('settings.collapse_title') }}">
                            <i class="fa-solid fa-chevron-up"></i>
                        </button>
                    </div>
                    <span class="text-xs font-black text-content-main mt-0.5 block truncate">
                        {{ $tenant?->name ?? __('settings.company_fallback') }}
                    </span>
                </div>
            </div>

            <!-- NUIT & Faturação -->
            <div @click="currentTab = 'fiscal'" class="bg-surface-card rounded-2xl p-4 border border-border-default shadow-md flex items-center gap-3 hover:border-blue-500/50 cursor-pointer transition">
                <div class="w-1.5 h-8 rounded-full bg-blue-500 shrink-0"></div>
                <div class="w-10 h-10 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-base font-bold shrink-0 border border-blue-500/20">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-content-dimmed block">{{ __('settings.card_fiscal_label') }}</span>
                    <span class="text-xs font-black text-content-main mt-0.5 block font-mono">
                        {{ __('settings.nuit_label') }} {{ $tenant?->nuit ?? $settings['company_nuit'] ?? __('settings.na') }}
                    </span>
                </div>
            </div>

            <!-- POS & Impressão -->
            <div @click="currentTab = 'pos'" class="bg-surface-card rounded-2xl p-4 border border-border-default shadow-md flex items-center gap-3 hover:border-amber-500/50 cursor-pointer transition">
                <div class="w-1.5 h-8 rounded-full bg-amber-500 shrink-0"></div>
                <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-base font-bold shrink-0 border border-amber-500/20">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-content-dimmed block">{{ __('settings.card_pos_label') }}</span>
                    <span class="text-xs font-black text-content-main mt-0.5 block">
                        {{ __('settings.receipt_size_prefix') }} {{ $settings['receipt_paper_size'] ?? '80mm' }}
                    </span>
                </div>
            </div>

            <!-- Permissões RBAC -->
            <div @click="currentTab = 'acesso'" class="bg-surface-card rounded-2xl p-4 border border-border-default shadow-md flex items-center gap-3 hover:border-indigo-500/50 cursor-pointer transition">
                <div class="w-1.5 h-8 rounded-full bg-indigo-500 shrink-0"></div>
                <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-base font-bold shrink-0 border border-indigo-500/20">
                    <i class="fa-solid fa-user-shield"></i>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-content-dimmed block">{{ __('settings.card_rbac_label') }}</span>
                    <span class="text-xs font-black text-content-main mt-0.5 block">
                        {{ __('settings.rbac_roles_count') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Navigation Bar -->
    <div class="bg-surface-card rounded-2xl border border-border-default p-2 shadow-xl backdrop-blur-xl overflow-x-auto">
        <div class="flex items-center gap-2 min-w-max">
            <button type="button" @click="currentTab = 'empresa'" 
                    :class="currentTab === 'empresa' ? 'bg-emerald-600 text-white shadow-lg' : 'bg-transparent text-content-dimmed hover:text-content-main hover:bg-surface-hover'"
                    class="px-4 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2 transition cursor-pointer select-none">
                <i class="fa-solid fa-building"></i> {{ __('settings.tab_company') }}
            </button>

            <button type="button" @click="currentTab = 'fiscal'" 
                    :class="currentTab === 'fiscal' ? 'bg-blue-600 text-white shadow-lg' : 'bg-transparent text-content-dimmed hover:text-content-main hover:bg-surface-hover'"
                    class="px-4 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2 transition cursor-pointer select-none">
                <i class="fa-solid fa-file-contract"></i> {{ __('settings.tab_fiscal') }}
            </button>

            <button type="button" @click="currentTab = 'pos'" 
                    :class="currentTab === 'pos' ? 'bg-amber-600 text-white shadow-lg' : 'bg-transparent text-content-dimmed hover:text-content-main hover:bg-surface-hover'"
                    class="px-4 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2 transition cursor-pointer select-none">
                <i class="fa-solid fa-receipt"></i> {{ __('settings.tab_pos') }}
            </button>

            <button type="button" @click="currentTab = 'acesso'" 
                    :class="currentTab === 'acesso' ? 'bg-indigo-600 text-white shadow-lg' : 'bg-transparent text-content-dimmed hover:text-content-main hover:bg-surface-hover'"
                    class="px-4 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2 transition cursor-pointer select-none">
                <i class="fa-solid fa-user-shield"></i> {{ __('settings.tab_access') }}
            </button>

            <button type="button" @click="currentTab = 'seguranca'" 
                    :class="currentTab === 'seguranca' ? 'bg-sky-600 text-white shadow-lg' : 'bg-transparent text-content-dimmed hover:text-content-main hover:bg-surface-hover'"
                    class="px-4 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2 transition cursor-pointer select-none">
                <i class="fa-solid fa-shield-halved"></i> {{ __('settings.tab_security') }}
            </button>

            <button type="button" @click="currentTab = 'backups'" 
                    :class="currentTab === 'backups' ? 'bg-purple-600 text-white shadow-lg' : 'bg-transparent text-content-dimmed hover:text-content-main hover:bg-surface-hover'"
                    class="px-4 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2 transition cursor-pointer select-none">
                <i class="fa-solid fa-database"></i> {{ __('settings.tab_backups') }}
            </button>

            <button type="button" @click="currentTab = 'sync'" 
                    :class="currentTab === 'sync' ? 'bg-teal-600 text-white shadow-lg' : 'bg-transparent text-content-dimmed hover:text-content-main hover:bg-surface-hover'"
                    class="px-4 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2 transition cursor-pointer select-none">
                <i class="fa-solid fa-cloud-arrow-up"></i> {{ __('settings.tab_sync') }}
            </button>
        </div>
    </div>

    <!-- MAIN FORM CONTAINING ALL TABS -->
    <form id="settings-main-form" action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <!-- TAB 1: EMPRESA & MARCA -->
        <div x-show="currentTab === 'empresa'" class="space-y-6">
            <div class="bg-surface-card border border-border-default rounded-3xl p-6 sm:p-8 shadow-xl backdrop-blur-xl space-y-6">
                <h3 class="text-sm font-black text-content-main font-heading flex items-center gap-2 border-b border-border-default pb-3">
                    <i class="fa-solid fa-palette text-violet-400"></i> {{ __('settings.t1_heading') }}
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Logo Upload Section -->
                    <div class="space-y-4 bg-surface-base p-5 rounded-2xl border border-border-default/80">
                        <div class="flex items-center space-x-4">
                            <div class="w-20 h-20 rounded-2xl {{ !empty($theme['logo_url']) ? 'bg-white border-2 border-border-default shadow-sm' : 'bg-surface-hover border border-border-default' }} flex items-center justify-center overflow-hidden relative p-1.5 transition">
                                @if(!empty($theme['logo_url']))
                                    <img src="{{ $theme['logo_url'] }}" alt="Logo" class="w-full h-full object-contain">
                                @else
                                    <i class="fa-solid {{ $theme['icon'] }} text-emerald-400 text-2xl font-black"></i>
                                @endif
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-content-main font-heading">{{ $tenant?->name ?? __('settings.company_fallback') }}</h3>
                                <span class="text-[10px] px-2.5 py-0.5 rounded-full font-bold uppercase {{ $theme['badge'] }}">
                                    {{ $theme['sector_name'] }}
                                </span>
                                <span class="block text-[10px] text-content-dimmed mt-1">
                                    {{ !empty($theme['logo_url']) ? __('settings.logo_active_caption') : __('settings.logo_default_caption') }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.logo_upload_label') }}</label>
                            <input type="file" name="company_logo" accept="image/png,image/jpeg,image/svg+xml,image/webp"
                                   class="w-full text-xs text-content-dimmed file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-surface-hover file:text-content-main hover:file:bg-surface-active cursor-pointer">
                            <p class="text-[10px] text-content-dimmed mt-1">{{ __('settings.logo_help') }}</p>
                            @if(!empty($theme['logo_url']))
                                <div class="mt-3 p-3 rounded-2xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-between">
                                    <span class="text-xs font-bold text-rose-400 flex items-center gap-2">
                                        <i class="fa-solid fa-image"></i> {{ __('settings.logo_active') }}
                                    </span>
                                    <label class="flex items-center gap-2 cursor-pointer bg-rose-600 hover:bg-rose-700 text-white px-3 py-1.5 rounded-xl transition shadow-sm">
                                        <input type="checkbox" name="remove_logo" value="1" class="w-4 h-4 text-white rounded border-white/40 focus:ring-rose-500">
                                        <span class="text-xs font-bold">{{ __('settings.logo_remove') }}</span>
                                    </label>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Color & Business Sector -->
                    <div class="space-y-4 bg-surface-base p-5 rounded-2xl border border-border-default/80">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.primary_color_label') }}</label>
                            <div class="flex items-center gap-3">
                                <input type="color" name="primary_color" x-model="primaryColor"
                                       class="w-10 h-10 rounded-xl bg-transparent border border-border-default cursor-pointer">
                                <input type="text" name="primary_color_text" readonly x-model="primaryColor"
                                       class="flex-1 px-3.5 py-2 bg-surface-base border border-border-default rounded-xl text-xs text-content-main font-mono">
                            </div>
                            <div class="mt-2 h-2 rounded-full border border-border-default" :style="`background: linear-gradient(90deg, ${primaryColor}, rgba(15, 23, 42, 0.25))`"></div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.sector_label') }}</label>
                            <select name="business_type" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main {{ $theme['ring'] }} outline-none">
                                <option value="reprography" {{ ($tenant?->business_type ?? $settings['business_type'] ?? '') === 'reprography' ? 'selected' : '' }}>{{ __('settings.sector_reprography') }}</option>
                                <option value="pharmacy" {{ ($tenant?->business_type ?? $settings['business_type'] ?? '') === 'pharmacy' ? 'selected' : '' }}>{{ __('settings.sector_pharmacy') }}</option>
                                <option value="retail" {{ ($tenant?->business_type ?? $settings['business_type'] ?? '') === 'retail' ? 'selected' : '' }}>{{ __('settings.sector_retail') }}</option>
                                <option value="restaurant" {{ ($tenant?->business_type ?? $settings['business_type'] ?? '') === 'restaurant' ? 'selected' : '' }}>{{ __('settings.sector_restaurant') }}</option>
                                <option value="services" {{ ($tenant?->business_type ?? $settings['business_type'] ?? '') === 'services' ? 'selected' : '' }}>{{ __('settings.sector_services') }}</option>
                            </select>
                            <p class="text-[10px] text-content-dimmed mt-1">{{ __('settings.sector_help') }}</p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.currency_label') }}</label>
                            <input type="text" name="default_currency" value="{{ $tenant?->currency ?? $settings['default_currency'] ?? 'MT' }}" 
                                   class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main {{ $theme['ring'] }} outline-none">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-border-default flex justify-end">
                    <button type="submit" class="px-5 sm:px-6 py-2.5 sm:py-3 rounded-2xl {{ $theme['btn'] }} text-xs font-bold hover:scale-105 active:scale-95 transition flex items-center gap-2 shadow-lg">
                        <i class="fa-solid fa-floppy-disk"></i> {{ __('settings.save_company') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- TAB 2: FATURAÇÃO & DADOS FISCAIS -->
        <div x-show="currentTab === 'fiscal'" class="space-y-6">
            <div class="bg-surface-card border border-border-default rounded-3xl p-6 sm:p-8 shadow-xl backdrop-blur-xl space-y-6">
                <h3 class="text-sm font-black text-content-main font-heading flex items-center gap-2 border-b border-border-default pb-3">
                    <i class="fa-solid fa-building text-emerald-400"></i> {{ __('settings.t2_heading') }}
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.company_name_label') }}</label>
                        <input type="text" name="company_name" value="{{ $tenant?->name ?? $settings['company_name'] ?? '' }}" required
                               class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main {{ $theme['ring'] }} outline-none">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.nuit_field_label') }}</label>
                        <input type="text" name="company_nuit" value="{{ $tenant?->nuit ?? $settings['company_nuit'] ?? '' }}"
                               placeholder="{{ __('settings.nuit_placeholder') }}"
                               class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main font-mono {{ $theme['ring'] }} outline-none">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.phone_label') }}</label>
                        <input type="text" name="company_phone" value="{{ $tenant?->phone ?? $settings['company_phone'] ?? '' }}"
                               placeholder="{{ __('settings.phone_placeholder') }}"
                               class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main {{ $theme['ring'] }} outline-none">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.email_label') }}</label>
                        <input type="email" name="company_email" value="{{ $tenant?->email ?? $settings['company_email'] ?? '' }}"
                               placeholder="{{ __('settings.email_placeholder') }}"
                               class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main {{ $theme['ring'] }} outline-none">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.tax_label') }}</label>
                        <input type="number" step="0.1" name="tax_rate" value="{{ $settings['tax_rate'] ?? '16' }}"
                               class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main {{ $theme['ring'] }} outline-none font-mono">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.address_label') }}</label>
                        <input type="text" name="company_address" value="{{ $tenant?->address ?? $settings['company_address'] ?? '' }}"
                               placeholder="{{ __('settings.address_placeholder') }}"
                               class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main {{ $theme['ring'] }} outline-none">
                    </div>
                </div>

                <div class="pt-4 border-t border-border-default flex justify-end">
                    <button type="submit" class="px-5 sm:px-6 py-2.5 sm:py-3 rounded-2xl {{ $theme['btn'] }} text-xs font-bold hover:scale-105 active:scale-95 transition flex items-center gap-2 shadow-lg">
                        <i class="fa-solid fa-floppy-disk"></i> {{ __('settings.save_fiscal') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- TAB 3: POS & PARÂMETROS COMERCIAIS -->
        <div x-show="currentTab === 'pos'" class="space-y-6">
            <div class="bg-surface-card border border-border-default rounded-3xl p-6 sm:p-8 shadow-xl backdrop-blur-xl space-y-6">
                <h3 class="text-sm font-black text-content-main font-heading flex items-center gap-2 border-b border-border-default pb-3">
                    <i class="fa-solid fa-receipt text-amber-400"></i> {{ __('settings.t3_heading') }}
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.footer_label') }}</label>
                        <input type="text" name="receipt_footer" value="{{ $settings['receipt_footer'] ?? __('settings.default_receipt_footer') }}"
                               class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main {{ $theme['ring'] }} outline-none">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.stock_alert_label') }}</label>
                        <input type="number" name="stock_alert_threshold" value="{{ $settings['stock_alert_threshold'] ?? '5' }}"
                               class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main {{ $theme['ring'] }} outline-none font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.invoice_prefix_label') }}</label>
                        <input type="text" name="invoice_prefix" value="{{ $settings['invoice_prefix'] ?? 'FT' }}" maxlength="12"
                               class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main uppercase font-mono {{ $theme['ring'] }} outline-none">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.receipt_prefix_lbl') }}</label>
                        <input type="text" name="receipt_prefix" value="{{ $settings['receipt_prefix'] ?? 'REC' }}" maxlength="12"
                               class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main uppercase font-mono {{ $theme['ring'] }} outline-none">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.paper_label') }}</label>
                        <select name="receipt_paper_size" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main {{ $theme['ring'] }} outline-none">
                            <option value="80mm" {{ ($settings['receipt_paper_size'] ?? '80mm') === '80mm' ? 'selected' : '' }}>{{ __('settings.paper_80') }}</option>
                            <option value="58mm" {{ ($settings['receipt_paper_size'] ?? '80mm') === '58mm' ? 'selected' : '' }}>{{ __('settings.paper_58') }}</option>
                            <option value="A4" {{ ($settings['receipt_paper_size'] ?? '80mm') === 'A4' ? 'selected' : '' }}>{{ __('settings.paper_a4') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-content-dimmed mb-1.5">{{ __('settings.low_stock_label') }}</label>
                        <select name="low_stock_policy" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main {{ $theme['ring'] }} outline-none">
                            <option value="per_product" {{ ($settings['low_stock_policy'] ?? 'per_product') === 'per_product' ? 'selected' : '' }}>{{ __('settings.low_stock_product') }}</option>
                            <option value="per_branch" {{ ($settings['low_stock_policy'] ?? 'per_product') === 'per_branch' ? 'selected' : '' }}>{{ __('settings.low_stock_branch') }}</option>
                            <option value="global" {{ ($settings['low_stock_policy'] ?? 'per_product') === 'global' ? 'selected' : '' }}>{{ __('settings.low_stock_global') }}</option>
                        </select>
                    </div>

                    <div class="space-y-3 pt-2 sm:col-span-2">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="allow_debt" value="1" {{ ($tenant?->settings['allow_debt'] ?? $settings['allow_debt'] ?? '1') == '1' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-surface-base peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-border-default after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-500"></div>
                            <span class="ml-3 text-xs font-bold text-content-main">{{ __('settings.toggle_debt') }}</span>
                        </label>

                        <br>

                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="allow_discount" value="1" {{ ($tenant?->settings['allow_discount'] ?? $settings['allow_discount'] ?? '1') == '1' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-surface-base peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-border-default after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                            <span class="ml-3 text-xs font-bold text-content-main">{{ __('settings.toggle_discount') }}</span>
                        </label>

                        <br>

                        {{-- C12: regra de inventário auditada; por omissão, nenhuma venda deixa o stock abaixo de zero. --}}
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="allow_negative_stock" value="1" {{ ($tenant?->settings['allow_negative_stock'] ?? '0') == '1' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-surface-base peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-border-default after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-rose-500"></div>
                            <span class="ml-3 text-xs font-bold text-content-main">{{ __('settings.toggle_negative') }}</span>
                        </label>
                        <p class="ml-14 text-[11px] text-content-dimmed">{{ __('settings.negative_help') }}</p>

                        <br>

                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="enable_notifications" value="1" {{ ($settings['enable_notifications'] ?? '1') == '1' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-surface-base peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-border-default after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-sky-500"></div>
                            <span class="ml-3 text-xs font-bold text-content-main">{{ __('settings.toggle_notifications') }}</span>
                        </label>
                    </div>
                </div>

                <div class="pt-4 border-t border-border-default flex justify-end">
                    <button type="submit" class="px-5 sm:px-6 py-2.5 sm:py-3 rounded-2xl {{ $theme['btn'] }} text-xs font-bold hover:scale-105 active:scale-95 transition flex items-center gap-2 shadow-lg">
                        <i class="fa-solid fa-floppy-disk"></i> {{ __('settings.save_commercial') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- TAB 4: CONTROLE DE ACESSOS RBAC -->
        <div x-show="currentTab === 'acesso'" class="space-y-6">
            <div class="bg-surface-card border border-border-default rounded-3xl p-6 sm:p-8 shadow-xl backdrop-blur-xl space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-border-default pb-3 gap-2">
                    <div>
                        <h3 class="text-sm font-black text-content-main font-heading flex items-center gap-2">
                            <i class="fa-solid fa-user-shield text-indigo-400"></i> {{ __('settings.t4_heading') }}
                        </h3>
                        <p class="text-xs text-content-dimmed mt-0.5">{{ __('settings.t4_subtitle') }}</p>
                    </div>
                    <span class="px-3 py-1 bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 rounded-xl text-xs font-bold self-start sm:self-auto">
                        <i class="fa-solid fa-lock text-[10px] mr-1"></i> {{ __('settings.multi_tenant_rbac') }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    {{-- Regista as permissões conhecidas no momento em que o tenant guarda (ver PermissionService). --}}
                    @foreach(array_keys($allPermissions ?? []) as $knownPermKey)
                    <input type="hidden" name="role_permissions[_known][]" value="{{ $knownPermKey }}">
                    @endforeach
                    <table class="w-full text-left text-xs border-separate border-spacing-y-1">
                        <thead>
                            <tr class="text-content-dimmed uppercase text-[10px] tracking-wider font-bold">
                                <th class="pb-2 px-3">{{ __('settings.col_permission') }}</th>
                                <th class="pb-2 px-3 text-center">{{ __('settings.col_manager') }}</th>
                                <th class="pb-2 px-3 text-center">{{ __('settings.col_cashier') }}</th>
                                <th class="pb-2 px-3 text-center">{{ __('settings.col_stock') }}</th>
                                <th class="pb-2 px-3 text-center">{{ __('settings.col_staff') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-default/60">
                            @php
                                $roles = [
                                    'manager' => 'Gerente',
                                    'cashier' => 'Caixa',
                                    'stock_manager' => 'Gestor Stock',
                                    'staff' => 'Funcionário'
                                ];
                            @endphp
                            @foreach($allPermissions ?? [] as $permKey => $permLabel)
                                <tr class="hover:bg-surface-hover/40 transition rounded-xl">
                                    <td class="py-2.5 px-3 font-semibold text-content-main">
                                        <span class="block text-xs font-bold text-content-main">{{ $permLabel }}</span>
                                        <span class="text-[10px] text-content-dimmed font-mono">{{ $permKey }}</span>
                                    </td>
                                    @foreach($roles as $roleKey => $roleName)
                                        <td class="py-2.5 px-3 text-center">
                                            @php
                                                $isChecked = in_array($permKey, $rolePermissions[$roleKey] ?? []);
                                            @endphp
                                            <input type="checkbox" 
                                                   name="role_permissions[{{ $roleKey }}][]" 
                                                   value="{{ $permKey }}"
                                                   {{ $isChecked ? 'checked' : '' }}
                                                   class="w-4 h-4 text-emerald-500 bg-surface-base border-border-default rounded focus:ring-emerald-500 cursor-pointer">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="pt-4 border-t border-border-default flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <span class="text-[11px] text-content-dimmed">
                        <i class="fa-solid fa-circle-info text-sky-400 mr-1"></i> {{ __('settings.admin_note') }}
                    </span>
                    <button type="submit" class="px-5 sm:px-6 py-2.5 sm:py-3 rounded-2xl {{ $theme['btn'] }} text-xs font-bold hover:scale-105 active:scale-95 transition flex items-center gap-2 shadow-lg">
                        <i class="fa-solid fa-floppy-disk"></i> {{ __('settings.save_rbac') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- TAB 5: SEGURANÇA & DOCUMENTOS -->
        <div x-show="currentTab === 'seguranca'" class="space-y-6">
            <div class="bg-surface-card border border-border-default rounded-3xl p-6 sm:p-8 shadow-xl backdrop-blur-xl space-y-6">
                <h3 class="text-sm font-black text-content-main font-heading flex items-center gap-2 border-b border-border-default pb-3">
                    <i class="fa-solid fa-shield-halved text-sky-400"></i> {{ __('settings.t5_heading') }}
                </h3>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <a href="{{ route('document-templates.index') }}" class="p-5 bg-surface-base border border-border-default hover:border-sky-500/50 rounded-2xl transition flex items-center justify-between group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-sky-500/10 text-sky-400 flex items-center justify-center font-bold">
                                <i class="fa-solid fa-file-contract"></i>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-content-main group-hover:text-sky-400 transition">{{ __('settings.doc_templates') }}</h4>
                                <p class="text-[10px] text-content-dimmed">{{ __('settings.doc_templates_desc') }}</p>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-xs text-content-dimmed group-hover:text-sky-400 transition"></i>
                    </a>

                    <a href="{{ route('users.activity') }}" class="p-5 bg-surface-base border border-border-default hover:border-purple-500/50 rounded-2xl transition flex items-center justify-between group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-purple-500/10 text-purple-400 flex items-center justify-center font-bold">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-content-main group-hover:text-purple-400 transition">{{ __('settings.audit_logs') }}</h4>
                                <p class="text-[10px] text-content-dimmed">{{ __('settings.audit_logs_desc') }}</p>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-xs text-content-dimmed group-hover:text-purple-400 transition"></i>
                    </a>
                </div>
            </div>
        </div>

    </form>

    <!-- TAB 6: BACKUPS & CÓPIA DE SEGURANÇA -->
    <div x-show="currentTab === 'backups'" class="space-y-6">
        <div class="bg-surface-card border border-border-default rounded-3xl p-6 sm:p-8 shadow-xl backdrop-blur-xl space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-border-default pb-4">
                <div>
                    <h3 class="text-sm font-black text-content-main font-heading flex items-center gap-2">
                        <i class="fa-solid fa-database text-purple-400"></i> {{ __('settings.t6_heading') }}
                    </h3>
                    <p class="text-xs text-content-dimmed mt-1">
                        {{ __('settings.t6_subtitle') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    @if($canCreateBackup ?? false)
                    <form action="{{ route('admin.backup.create') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3.5 sm:px-4 py-2 sm:py-2.5 bg-surface-hover hover:bg-surface-active text-content-main border border-border-default font-bold text-xs rounded-xl shadow-lg transition flex items-center gap-2 cursor-pointer" title="{{ __('settings.create_local_title') }}">
                            <i class="fa-solid fa-download text-purple-400"></i>
                            <span class="hidden sm:inline">{{ __('settings.create_local') }}</span>
                        </button>
                    </form>
                    <form action="{{ route('admin.backup.create_and_push') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-4 sm:px-5 py-2 sm:py-2.5 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-500 hover:to-indigo-500 text-white font-bold text-xs rounded-xl shadow-lg shadow-purple-600/30 transition flex items-center gap-2 cursor-pointer" title="{{ __('settings.create_push_title') }}">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span class="hidden sm:inline">{{ __('settings.create_push') }}</span>
                        </button>
                    </form>
                    @else
                    <p class="text-[11px] text-content-dimmed max-w-xs">
                        <i class="fa-solid fa-lock mr-1"></i>
                        {{ __('settings.backups_locked') }}
                    </p>
                    @endif
                </div>
            </div>

            <!-- Tabela de Backups Existentes -->
            <div class="bg-surface-base border border-border-default/80 rounded-2xl overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-surface-card text-content-dimmed font-bold uppercase tracking-wider text-[10px] border-b border-border-default">
                        <tr>
                            <th class="py-3 px-4">{{ __('settings.col_file') }}</th>
                            <th class="py-3 px-3">{{ __('settings.col_size') }}</th>
                            <th class="py-3 px-3">{{ __('settings.col_date') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('settings.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-default/60 font-sans">
                        @forelse($backups ?? [] as $b)
                            <tr class="hover:bg-surface-hover/30 transition">
                                <td class="py-3 px-4 font-mono font-bold text-content-main flex items-center gap-2">
                                    <i class="fa-solid fa-file-code text-purple-400"></i>
                                    {{ $b['filename'] }}
                                    @if(($b['scope'] ?? '') === 'platform')
                                        <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-rose-500/10 text-rose-400" title="{{ __('settings.platform_badge_title') }}">{{ __('settings.platform_badge') }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 font-mono text-content-dimmed">{{ $b['size'] }}</td>
                                <td class="py-3 px-3 text-content-dimmed">{{ $b['date'] }}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <form action="{{ route('admin.backup.cloud_push', $b['uuid']) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" 
                                                class="px-2.5 sm:px-3 py-1.5 bg-teal-500/10 hover:bg-teal-500/20 text-teal-400 border border-teal-500/20 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5 mr-2 cursor-pointer"
                                                title="{{ __('settings.push_cloud_title') }}">
                                            <i class="fa-solid fa-cloud-arrow-up"></i>
                                            <span class="hidden sm:inline">{{ __('settings.push_cloud') }}</span>
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.backup.download', $b['uuid']) }}" 
                                       class="px-2.5 sm:px-3 py-1.5 bg-blue-500/10 hover:bg-blue-500/20 text-blue-400 border border-blue-500/20 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5 mr-2"
                                       title="{{ __('settings.download_title') }}">
                                        <i class="fa-solid fa-download"></i>
                                        <span class="hidden sm:inline">{{ __('settings.download') }}</span>
                                    </a>
                                    <form action="{{ route('admin.backup.delete', $b['uuid']) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('settings.confirm_delete_backup') }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="px-2.5 sm:px-3 py-1.5 bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer"
                                                title="{{ __('settings.delete_backup_title') }}">
                                            <i class="fa-solid fa-trash"></i>
                                            <span class="hidden sm:inline">{{ __('settings.delete') }}</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 text-center text-content-dimmed">
                                    <i class="fa-solid fa-server text-3xl text-content-dimmed mb-2"></i>
                                    <p class="text-xs">{{ __('settings.backups_empty') }}</p>
                                    <p class="text-[11px] text-content-dimmed mt-1">{{ __('settings.backups_empty_hint') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Dicas de Segurança e Boas Práticas -->
            <div class="p-4 rounded-2xl bg-surface-base border border-border-default/80 text-xs text-content-dimmed space-y-1.5">
                <strong class="text-content-main flex items-center gap-1.5">
                    <i class="fa-solid fa-shield-halved text-emerald-400"></i> {{ __('settings.best_practices') }}
                </strong>
                <p>
                    {{ __('settings.best_practices_text') }}
                </p>
            </div>
        </div>
    </div>

    <!-- TAB 7: SINCRONIZAÇÃO COM A NUVEM -->
    <div x-show="currentTab === 'sync'" class="space-y-6" x-data="{
        testing: false,
        testResult: null,
        testSuccess: false,
        testLatency: null,
        testCloud() {
            this.testing = true;
            this.testResult = null;
            // C9.3: o servidor testa sempre o destino e o token já guardados; nada é enviado pelo browser.
            fetch('{{ route('admin.sync.test_connection') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({})
            })
            .then(res => res.json().then(data => ({ status: res.status, ok: res.ok, data })))
            .then(res => {
                this.testing = false;
                this.testSuccess = res.ok && res.data.success;
                this.testResult = res.data.message;
                this.testLatency = res.data.latency_ms;
            })
            .catch(err => {
                this.testing = false;
                this.testSuccess = false;
                this.testResult = '{{ __('settings.js_test_error') }}' + err.message;
            });
        }
    }">
        <div class="bg-surface-card border border-border-default rounded-3xl p-6 sm:p-8 shadow-xl backdrop-blur-xl space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-border-default pb-5">
                <div>
                    <h3 class="text-sm font-black text-content-main font-heading flex items-center gap-2">
                        <i class="fa-solid fa-cloud-arrow-up text-teal-400"></i> {{ __('settings.t7_heading') }}
                    </h3>
                    <p class="text-xs text-content-dimmed mt-1">
                        {{ __('settings.t7_subtitle') }}
                    </p>
                </div>
                
                <div class="flex items-center gap-3">
                    <form action="{{ route('admin.sync.push') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-4 sm:px-5 py-2.5 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 font-black text-xs shadow-lg shadow-teal-500/20 hover:scale-105 active:scale-95 transition flex items-center gap-2 cursor-pointer" title="{{ __('settings.sync_now_title') }}">
                            <i class="fa-solid fa-rotate"></i>
                            <span class="hidden sm:inline">{{ __('settings.sync_now') }}</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Status Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 rounded-2xl bg-surface-base border border-border-default/80">
                    <span class="text-[10px] uppercase font-bold text-content-dimmed block">{{ __('settings.card_pending_sales') }}</span>
                    <div class="text-2xl font-black text-content-main mt-1">
                        {{ $pendingSyncSales ?? 0 }}
                    </div>
                    <span class="text-[11px] {{ ($pendingSyncSales ?? 0) > 0 ? 'text-amber-400' : 'text-emerald-400' }} mt-1 block font-medium">
                        <i class="fa-solid {{ ($pendingSyncSales ?? 0) > 0 ? 'fa-clock' : 'fa-circle-check' }} mr-1"></i>
                        {{ ($pendingSyncSales ?? 0) > 0 ? __('settings.awaiting_batch') : __('settings.sales_synced') }}
                    </span>
                </div>

                <div class="p-4 rounded-2xl bg-surface-base border border-border-default/80">
                    <span class="text-[10px] uppercase font-bold text-content-dimmed block">{{ __('settings.card_movements') }}</span>
                    <div class="text-2xl font-black text-content-main mt-1">
                        {{ $pendingSyncMovements ?? 0 }}
                    </div>
                    <span class="text-[11px] {{ ($pendingSyncMovements ?? 0) > 0 ? 'text-amber-400' : 'text-emerald-400' }} mt-1 block font-medium">
                        <i class="fa-solid {{ ($pendingSyncMovements ?? 0) > 0 ? 'fa-clock' : 'fa-circle-check' }} mr-1"></i>
                        {{ ($pendingSyncMovements ?? 0) > 0 ? __('settings.awaiting_batch') : __('settings.stock_synced') }}
                    </span>
                </div>

                <div class="p-4 rounded-2xl bg-surface-base border border-border-default/80">
                    <span class="text-[10px] uppercase font-bold text-content-dimmed block">{{ __('settings.card_catalog') }}</span>
                    <div class="text-2xl font-black text-content-main mt-1">
                        {{ $totalLocalProducts ?? 0 }} <span class="text-xs font-normal text-content-dimmed">{{ __('settings.items_word') }}</span>
                    </div>
                    <span class="text-[11px] text-teal-400 mt-1 block font-medium">
                        <i class="fa-solid fa-tags mr-1"></i> {{ $totalLocalCategories ?? 0 }} {{ __('settings.categories_active') }}
                    </span>
                </div>

                <div class="p-4 rounded-2xl bg-surface-base border border-border-default/80">
                    <span class="text-[10px] uppercase font-bold text-content-dimmed block">{{ __('settings.card_last_sync') }}</span>
                    <div class="text-sm font-black text-content-main mt-2 font-mono truncate">
                        {{ $lastSyncAt ?? __('settings.never_synced') }}
                    </div>
                    <span class="text-[11px] text-content-dimmed mt-1 block truncate" title="{{ $settings['cloud_sync_url'] ?? config('services.sync.cloud_url') }}">
                        <i class="fa-solid fa-server text-teal-400 mr-1"></i> {{ \Illuminate\Support\Str::limit($settings['cloud_sync_url'] ?? config('services.sync.cloud_url'), 25) }}
                    </span>
                </div>
            </div>

            <!-- Zero-Config License & Auto-Sync Banner -->
            <div class="p-4 rounded-2xl bg-gradient-to-r from-teal-950/40 via-surface-card to-surface-base border border-teal-500/20 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-teal-500/10 border border-teal-500/20 text-teal-400 flex items-center justify-center text-lg flex-shrink-0">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                    </div>
                    <div>
                        <div class="text-xs font-bold text-content-main flex items-center gap-2">
                            <span>{{ __('settings.zero_config') }}</span>
                            <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-teal-500/10 text-teal-300 border border-teal-500/30">
                                {{ !empty($activeLicenseSuffix) ? __('settings.license_ending') . ' ' . $activeLicenseSuffix : __('settings.no_license') }}
                            </span>
                        </div>
                        <p class="text-[11px] text-content-dimmed mt-0.5">
                            {{ __('settings.zero_config_text') }}
                        </p>
                    </div>
                </div>
                <a href="{{ route('license.activate') }}" class="px-4 py-2 rounded-xl bg-teal-500/10 hover:bg-teal-500/20 text-teal-300 border border-teal-500/30 text-xs font-bold transition flex items-center gap-1.5 flex-shrink-0" title="{{ __('settings.activate_title') }}">
                    <i class="fa-solid fa-key"></i>
                    <span class="hidden sm:inline">{{ __('settings.activate') }}</span>
                </a>
            </div>

            <!-- Formulário de Configuração de Ligação com a Nuvem -->
            <div class="p-5 rounded-2xl bg-surface-base border border-border-default/80 space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-black uppercase tracking-wider text-content-main flex items-center gap-2">
                        <i class="fa-solid fa-plug text-teal-400"></i> {{ __('settings.conn_heading') }}
                    </h4>
                    <span class="text-[10px] bg-surface-hover text-content-dimmed px-2 py-0.5 rounded font-mono">
                        {{ __('settings.tenant_slug') }} {{ $tenant?->slug ?? 'local' }}
                    </span>
                </div>

                @if(!($canManageIntegrations ?? false))
                    <p class="text-[11px] text-content-dimmed">
                        <i class="fa-solid fa-lock mr-1"></i>
                        {{ __('settings.token_label') }} <strong>{{ ($secretStatus['cloud_sync_token_configured'] ?? false) ? __('settings.token_configured') : __('settings.token_not_configured') }}</strong>.
                        {{ __('settings.perm_note') }}
                    </p>
                @endif
                <form action="{{ route('admin.sync.settings.update') }}" method="POST" class="space-y-4">
                    @csrf
                    <fieldset @disabled(!($canManageIntegrations ?? false)) class="space-y-4">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="cloud_sync_url_input" class="block text-xs font-bold text-content-main mb-1.5">
                                {{ __('settings.endpoint_label') }}
                            </label>
                            <input type="url" 
                                   id="cloud_sync_url_input" 
                                   name="cloud_sync_url" 
                                   value="{{ $settings['cloud_sync_url'] ?? config('services.sync.cloud_url', 'https://zbizplus.online/api/sync/ingest') }}" 
                                   required
                                   placeholder="https://zbizplus.online/api/sync/ingest"
                                   class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main placeholder:text-content-dimmed focus:ring-2 focus:ring-teal-500/50 outline-none font-mono">
                            <span class="text-[10px] text-content-dimmed mt-1 block">{{ __('settings.endpoint_help') }}</span>
                        </div>

                        <div>
                            <label for="cloud_sync_token_input" class="block text-xs font-bold text-content-main mb-1.5">
                                {{ __('settings.token_field_label') }}
                            </label>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded mb-1.5 inline-block {{ ($secretStatus['cloud_sync_token_configured'] ?? false) ? 'bg-emerald-500/10 text-emerald-400' : 'bg-amber-500/10 text-amber-400' }}">
                                {{ ($secretStatus['cloud_sync_token_configured'] ?? false) ? __('settings.token_configured_cap') : __('settings.token_not_configured_cap') }}
                            </span>
                            <input type="password"
                                   id="cloud_sync_token_input"
                                   name="cloud_sync_token"
                                   value=""
                                   autocomplete="new-password"
                                   minlength="16"
                                   placeholder="{{ __('settings.token_placeholder') }}"
                                   class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-xs text-content-main placeholder:text-content-dimmed focus:ring-2 focus:ring-teal-500/50 outline-none font-mono">
                            <span class="text-[10px] text-content-dimmed mt-1 block">{{ __('settings.token_help') }}</span>
                            <label class="text-[10px] text-content-dimmed mt-1 flex items-center gap-1.5">
                                <input type="checkbox" name="clear_cloud_sync_token" value="1"> {{ __('settings.token_clear') }}
                            </label>
                        </div>
                    </div>

                    </fieldset>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                        <div class="flex items-center gap-2">
                            <button type="button" 
                                    @click="testCloud()" 
                                    :disabled="testing"
                                    class="px-3.5 sm:px-4 py-2 bg-surface-hover hover:bg-surface-active text-teal-300 font-bold text-xs rounded-xl flex items-center gap-2 transition disabled:opacity-50 cursor-pointer" title="{{ __('settings.test_conn_title') }}">
                                <i class="fa-solid fa-signal" :class="testing ? 'fa-spin' : ''"></i>
                                <span x-text="testing ? '{{ __('settings.testing_msg') }}' : '{{ __('settings.test_conn') }}'"></span>
                            </button>

                            <template x-if="testResult">
                                <span class="text-xs px-3 py-1.5 rounded-xl border flex items-center gap-1.5 font-bold"
                                      :class="testSuccess ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border-rose-500/20'">
                                    <i class="fa-solid" :class="testSuccess ? 'fa-circle-check' : 'fa-triangle-exclamation'"></i>
                                    <span x-text="testResult"></span>
                                    <template x-if="testLatency">
                                        <span class="text-[10px] text-content-dimmed font-mono" x-text="'(' + testLatency + 'ms)'"></span>
                                    </template>
                                </span>
                            </template>
                        </div>

                        @if($canManageIntegrations ?? false)
                        <button type="submit" class="px-4 sm:px-5 py-2 rounded-xl bg-surface-hover hover:bg-surface-active text-content-main font-bold text-xs shadow-sm hover:scale-105 active:scale-95 transition flex items-center gap-2 cursor-pointer border border-border-default" title="{{ __('settings.save_cloud') }}">
                            <i class="fa-solid fa-floppy-disk text-teal-400"></i>
                            <span class="hidden sm:inline">{{ __('settings.save_cloud') }}</span>
                        </button>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Informações Técnicas & Agendador Automático -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 rounded-2xl bg-surface-base border border-border-default/80 text-xs text-content-dimmed space-y-2">
                    <strong class="text-content-main flex items-center gap-1.5">
                        <i class="fa-solid fa-clock text-teal-400"></i> {{ __('settings.scheduler_heading') }}
                    </strong>
                    <p>
                        {{ __('settings.sched_a') }} <strong>{{ __('settings.sched_mins') }}</strong> {{ __('settings.sched_b') }}
                    </p>
                    <div class="bg-surface-card p-2.5 rounded-xl border border-border-default font-mono text-[11px] text-content-main flex items-center justify-between">
                        <span>php artisan zbiz:sync-push</span>
                        <span class="text-[10px] text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded border border-emerald-500/20 font-bold">{{ __('settings.every_5min') }}</span>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-surface-base border border-border-default/80 text-xs text-content-dimmed space-y-2">
                    <strong class="text-content-main flex items-center gap-1.5">
                        <i class="fa-solid fa-shield-halved text-teal-400"></i> {{ __('settings.idem_heading') }}
                    </strong>
                    <p>
                        {{ __('settings.idem_a') }} (<code class="text-teal-300 font-mono">offline_id</code>){{ __('settings.idem_b') }}
                    </p>
                    <p class="text-[11px] text-content-dimmed">
                        {{ __('settings.slug_mapping') }} (<code class="text-content-dimmed font-mono">{{ $tenant?->slug ?? 'slug' }}</code>).
                    </p>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
