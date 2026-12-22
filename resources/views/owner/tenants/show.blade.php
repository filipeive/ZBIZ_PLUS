@extends('layouts.app')

@section('title', __('owner.tenants_show.meta_title', ['name' => $tenant->name]))
@section('page-title', __('owner.tenants_show.meta_page_title'))

@php
    $theme = tenant_theme();
    $latestLicense = $tenant->licenseKeys->first();
@endphp

@section('content')
<div class="space-y-6" x-data="{ 
    copiedKey: false, 
    copiedToken: false,
    copiedKeyId: null,
    copyToClipboard(text, isToken = false) {
        navigator.clipboard.writeText(text);
        if (isToken) {
            this.copiedToken = true;
            setTimeout(() => this.copiedToken = false, 2500);
        } else {
            this.copiedKey = true;
            setTimeout(() => this.copiedKey = false, 2500);
        }
    },
    copyRowKey(text, id) {
        navigator.clipboard.writeText(text);
        this.copiedKeyId = id;
        setTimeout(() => this.copiedKeyId = null, 2500);
    }
}">
    <!-- Top Bar with Compact Mobile Actions -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 bg-surface-card border border-border-default rounded-3xl p-5 shadow-sm backdrop-blur-xl">
        <div class="flex items-center space-x-3.5">
            <div class="w-12 h-12 rounded-2xl bg-emerald-400/10 border border-emerald-400/20 flex items-center justify-center text-emerald-400 flex-shrink-0 shadow-inner">
                <i class="fa-solid fa-building-shield text-xl"></i>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-base sm:text-lg font-black font-heading text-content-main">{{ $tenant->name }}</h2>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border {{ $tenant->status === 'active' ? 'bg-emerald-500/10 text-emerald-500 border-emerald-500/30' : ($tenant->status === 'pending' ? 'bg-amber-500/10 text-amber-500 border-amber-500/30' : 'bg-rose-500/10 text-rose-500 border-rose-500/30') }}">
                        {{ $tenant->status }}
                    </span>
                </div>
                <p class="text-xs text-content-dimmed font-mono mt-0.5">
                    {{ $tenant->slug }} · {{ $tenant->email ?? __('owner.tenants_show.no_email') }} · NUIT: {{ $tenant->nuit ?? __('owner.tenants_show.nuit_na') }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <!-- Impersonate Support Button -->
            <form method="POST" action="{{ route('owner.tenants.impersonate', $tenant) }}" class="inline">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-surface-base hover:bg-surface-hover text-sky-400 hover:text-sky-300 text-xs font-bold transition flex items-center gap-1.5 border border-border-default shadow-sm" title="{{ __('owner.tenants_show.support_title') }}">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span class="hidden sm:inline">{{ __('owner.tenants_show.support_btn') }}</span>
                </button>
            </form>

            @if($latestLicense)
                <a href="{{ route('owner.tenants.licenses.certificate', [$tenant, $latestLicense]) }}" 
                   class="px-3.5 py-2 rounded-xl bg-surface-base hover:bg-surface-hover text-content-main text-xs font-bold transition flex items-center gap-1.5 border border-border-default shadow-sm"
                   title="{{ __('owner.tenants_show.cert_view_title') }}">
                    <i class="fa-solid fa-file-shield text-emerald-400"></i>
                    <span class="hidden sm:inline">{{ __('owner.tenants_show.cert_btn') }}</span>
                </a>
                <a href="{{ route('owner.tenants.licenses.certificate-pdf', [$tenant, $latestLicense]) }}" 
                   class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-400 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm"
                   title="{{ __('owner.tenants_show.cert_pdf_title') }}">
                    <i class="fa-solid fa-file-pdf"></i>
                    <span class="hidden sm:inline">{{ __('owner.tenants_show.download_pdf_btn') }}</span>
                </a>
            @endif

            <!-- Quick Lifecycle Testing Actions -->
            @if($tenant->license_status === 'expired' || $tenant->status === 'suspended')
                <form method="POST" action="{{ route('owner.tenants.reactivate', $tenant) }}" class="inline">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-500 border border-emerald-500/30 text-xs font-bold transition flex items-center gap-1.5 shadow-sm" onclick="return confirm('{{ __('owner.tenants_show.confirm_reactivate_year') }}')" title="{{ __('owner.tenants_show.reactivate_year_title') }}">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span class="hidden sm:inline">{{ __('owner.tenants_show.reactivate_year_btn') }}</span>
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('owner.tenants.simulate-expiration', $tenant) }}" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl bg-amber-500/10 hover:bg-amber-500/20 text-amber-500 border border-amber-500/30 text-xs font-bold transition flex items-center gap-1.5" onclick="return confirm('{{ __('owner.tenants_show.confirm_simulate_exp') }}')" title="{{ __('owner.tenants_show.simulate_exp_title') }}">
                        <i class="fa-solid fa-hourglass-end"></i>
                        <span class="hidden sm:inline">{{ __('owner.tenants_show.simulate_exp_btn') }}</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('owner.tenants.suspend', $tenant) }}" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-500 border border-rose-500/30 text-xs font-bold transition flex items-center gap-1.5" onclick="return confirm('{{ __('owner.tenants_show.confirm_suspend') }}')" title="{{ __('owner.tenants_show.suspend_title') }}">
                        <i class="fa-solid fa-ban"></i>
                        <span class="hidden sm:inline">{{ __('owner.tenants_show.suspend_btn') }}</span>
                    </button>
                </form>
            @endif

            <a href="{{ route('owner.tenants.index') }}" class="px-3.5 py-2 rounded-xl bg-surface-base hover:bg-surface-hover text-content-dimmed hover:text-content-main text-xs font-bold transition flex items-center gap-1.5 border border-border-default shadow-sm" title="{{ __('owner.tenants_show.back_title') }}">
                <i class="fa-solid fa-arrow-left"></i>
                <span class="hidden sm:inline">{{ __('owner.tenants_show.back_btn') }}</span>
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="rounded-3xl border border-rose-500/30 bg-rose-500/10 p-5 text-xs text-rose-500 space-y-1.5 shadow-sm">
            <div class="font-bold flex items-center gap-2 text-sm">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>{{ __('owner.tenants_show.errors_title') }}</span>
            </div>
            @foreach($errors->all() as $error)
                <div class="pl-6">• {{ $error }}</div>
            @endforeach
        </div>
    @endif

    <!-- Pending Pre-Registration Approval Card -->
    @if($tenant->status === 'pending')
        <div class="rounded-3xl border border-amber-500/40 bg-amber-500/10 p-6 space-y-4 shadow-xl" x-data="{ trialDays: 14 }">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500/20 flex items-center justify-center text-amber-400">
                        <i class="fa-solid fa-hourglass-half text-lg animate-pulse"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-amber-300 font-heading">{{ __('owner.tenants_show.pending_title') }}</h3>
                        <p class="text-xs text-content-dimmed">{{ __('owner.tenants_show.pending_desc_prefix') }} <strong>{{ $tenant->phone }}</strong>.</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('owner.tenants.approve-trial', $tenant) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-2">
                @csrf
                <div>
                    <label class="block text-[10px] uppercase font-bold text-content-dimmed mb-1">{{ __('owner.tenants_show.field_trial_days') }}</label>
                    <input type="number" name="trial_days" x-model="trialDays" min="1" max="365" required class="w-full px-3.5 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-[10px] uppercase font-bold text-content-dimmed mb-1">{{ __('owner.tenants_show.field_approved_plan') }}</label>
                    <select name="plan_id" required class="w-full px-3.5 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        @foreach($plans as $p)
                            <option value="{{ $p->id }}" {{ ($tenant->currentSubscription?->plan_id === $p->id) ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] uppercase font-bold text-content-dimmed mb-1">{{ __('owner.tenants_show.field_new_password') }}</label>
                    <input type="text" name="temp_password" placeholder="{{ __('owner.tenants_show.ph_new_password') }}" class="w-full px-3.5 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs rounded-xl transition flex items-center justify-center gap-1.5 shadow-md">
                        <i class="fa-solid fa-check"></i>
                        <span>{{ __('owner.tenants_show.approve_fire_sms_btn') }}</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- License Just Issued Alert Card -->
    @if(session('issued_license_key_code') || session('issued_license_token'))
        <div class="rounded-3xl border border-emerald-400/30 bg-emerald-400/10 p-6 space-y-4 shadow-xl">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-emerald-400/20 flex items-center justify-center text-emerald-400">
                        <i class="fa-solid fa-key text-sm"></i>
                    </div>
                    <div>
                        <div class="text-sm font-black text-emerald-400 font-heading">{{ __('owner.tenants_show.issued_title') }}</div>
                        <p class="text-xs text-content-dimmed">{{ __('owner.tenants_show.issued_desc') }}</p>
                    </div>
                </div>
            </div>

            @if(session('issued_license_key_code'))
                <div class="p-4 rounded-2xl bg-surface-base border border-emerald-400/30 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-content-dimmed block">{{ __('owner.tenants_show.issued_key_label') }}</span>
                        <span class="text-lg sm:text-xl font-black font-mono text-content-main tracking-wider select-all">{{ session('issued_license_key_code') }}</span>
                    </div>
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <button type="button" @click="copyToClipboard('{{ session('issued_license_key_code') }}', false)" 
                                class="flex-1 sm:flex-initial px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-400 text-white font-bold text-xs transition flex items-center justify-center gap-2 shadow-md">
                            <i class="fa-solid" :class="copiedKey ? 'fa-check' : 'fa-copy'"></i>
                            <span x-text="copiedKey ? '{{ __('owner.tenants_show.key_copied') }}' : '{{ __('owner.tenants_show.copy_serial') }}'"></span>
                        </button>
                    </div>
                </div>
            @endif

            @if(session('issued_license_token'))
                <div class="pt-2" x-data="{ showRawToken: false }">
                    <button type="button" @click="showRawToken = !showRawToken" class="text-xs text-content-dimmed hover:text-emerald-400 flex items-center gap-1.5 transition">
                        <i class="fa-solid" :class="showRawToken ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                        <span x-text="showRawToken ? '{{ __('owner.tenants_show.token_hide') }}' : '{{ __('owner.tenants_show.token_show') }}'"></span>
                    </button>
                    <div x-show="showRawToken" x-transition class="mt-3 space-y-2">
                        <textarea readonly rows="3" class="w-full bg-surface-base border border-border-default rounded-2xl p-3 text-[11px] text-content-dimmed font-mono">{{ session('issued_license_token') }}</textarea>
                        <button type="button" @click="copyToClipboard('{{ session('issued_license_token') }}', true)" 
                                class="px-4 py-2 rounded-xl bg-surface-card hover:bg-surface-hover text-content-dimmed hover:text-content-main text-xs font-bold transition flex items-center gap-2 border border-border-default">
                            <i class="fa-solid" :class="copiedToken ? 'fa-check text-emerald-400' : 'fa-copy'"></i>
                            <span x-text="copiedToken ? '{{ __('owner.tenants_show.token_copied') }}' : '{{ __('owner.tenants_show.copy_token') }}'"></span>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Edit Tenant Form -->
        <form method="POST" action="{{ route('owner.tenants.update', $tenant) }}" class="xl:col-span-2 bg-surface-card border border-border-default rounded-3xl p-6 shadow-sm space-y-5">
            @csrf
            @method('PUT')
            
            <div class="border-b border-border-default/80 pb-3 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-black font-heading text-content-main">{{ __('owner.tenants_show.edit_title') }}</h3>
                    <p class="text-xs text-content-dimmed mt-0.5">{{ __('owner.tenants_show.edit_desc') }}</p>
                </div>
                <div class="w-8 h-8 rounded-xl bg-surface-base flex items-center justify-center text-content-dimmed">
                    <i class="fa-solid fa-sliders text-sm"></i>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="space-y-1">
                    <span class="text-[10px] uppercase text-content-dimmed font-bold">{{ __('owner.tenants_show.field_trade_name') }}</span>
                    <input name="name" value="{{ old('name', $tenant->name) }}" required class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                </label>
                <label class="space-y-1">
                    <span class="text-[10px] uppercase text-content-dimmed font-bold">{{ __('owner.tenants_show.field_contact_email') }}</span>
                    <input name="email" value="{{ old('email', $tenant->email) }}" type="email" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                </label>
                <label class="space-y-1">
                    <span class="text-[10px] uppercase text-content-dimmed font-bold">{{ __('owner.tenants_show.field_phone') }}</span>
                    <input name="phone" value="{{ old('phone', $tenant->phone) }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                </label>
                <label class="space-y-1">
                    <span class="text-[10px] uppercase text-content-dimmed font-bold">{{ __('owner.tenants_show.field_nuit') }}</span>
                    <input name="nuit" value="{{ old('nuit', $tenant->nuit) }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                </label>
                <label class="space-y-1">
                    <span class="text-[10px] uppercase text-content-dimmed font-bold">{{ __('owner.tenants_show.field_sector') }}</span>
                    <select name="business_type" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                        @foreach(['retail' => __('owner.common.sectors.retail'), 'pharmacy' => __('owner.common.sectors.pharmacy'), 'reprography' => __('owner.common.sectors.reprography'), 'restaurant' => __('owner.common.sectors.restaurant'), 'services' => __('owner.common.sectors.services'), 'other' => __('owner.common.sectors.other_short')] as $value => $label)
                            <option value="{{ $value }}" {{ old('business_type', $tenant->business_type) === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="text-[10px] uppercase text-content-dimmed font-bold">{{ __('owner.tenants_show.field_account_status') }}</span>
                    <select name="status" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                        @foreach(['trial' => __('owner.tenants_show.edit_status_trial'), 'active' => __('owner.tenants_show.edit_status_active'), 'suspended' => __('owner.tenants_show.edit_status_suspended'), 'cancelled' => __('owner.tenants_show.edit_status_cancelled')] as $value => $label)
                            <option value="{{ $value }}" {{ old('status', $tenant->status) === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="text-[10px] uppercase text-content-dimmed font-bold">{{ __('owner.tenants_show.field_install_mode') }}</span>
                    <select name="installation_mode" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                        @foreach(['cloud' => __('owner.tenants_show.install_mode_cloud'), 'local_online' => __('owner.tenants_show.install_mode_local_online'), 'offline' => __('owner.tenants_show.install_mode_offline')] as $value => $label)
                            <option value="{{ $value }}" {{ old('installation_mode', $tenant->installation_mode ?? 'cloud') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="text-[10px] uppercase text-content-dimmed font-bold">{{ __('owner.tenants_show.field_expiry_date') }}</span>
                    <input name="license_expires_at" type="date" value="{{ old('license_expires_at', $tenant->license_expires_at?->format('Y-m-d')) }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                </label>
                <label class="space-y-1 md:col-span-2">
                    <span class="text-[10px] uppercase text-content-dimmed font-bold">{{ __('owner.tenants_show.field_subscription_plan') }}</span>
                    <select name="plan_id" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                        <option value="">{{ __('owner.tenants_show.keep_current_plan') }}</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" {{ old('plan_id', $tenant->currentSubscription?->plan_id) == $plan->id ? 'selected' : '' }}>
                                {{ $plan->name }} ({{ number_format($plan->monthly_price, 2, ',', '.') }} {{ __('owner.tenants_show.per_month_suffix') }})
                            </option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="flex items-center justify-end pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-400 text-white font-bold text-xs shadow-sm hover:scale-[1.02] transition flex items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>{{ __('owner.tenants_show.save_btn') }}</span>
                </button>
            </div>
        </form>

        <!-- Tenant Overview Card -->
        <div class="bg-surface-card border border-border-default rounded-3xl p-6 shadow-sm space-y-5 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="border-b border-border-default/80 pb-3 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-black font-heading text-content-main">{{ __('owner.tenants_show.metrics_title') }}</h3>
                        <p class="text-xs text-content-dimmed mt-0.5">{{ __('owner.tenants_show.metrics_desc') }}</p>
                    </div>
                    <div class="w-8 h-8 rounded-xl bg-surface-base flex items-center justify-center text-content-dimmed">
                        <i class="fa-solid fa-chart-pie text-sm"></i>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2.5 text-center">
                    <div class="rounded-2xl bg-surface-base border border-border-default p-3">
                        <div class="text-lg font-black text-content-main">{{ $tenant->branches->count() }}</div>
                        <div class="text-[10px] text-content-dimmed font-bold uppercase tracking-wider">{{ __('owner.tenants_show.stat_branches') }}</div>
                    </div>
                    <div class="rounded-2xl bg-surface-base border border-border-default p-3">
                        <div class="text-lg font-black text-content-main">{{ $tenant->users->count() }}</div>
                        <div class="text-[10px] text-content-dimmed font-bold uppercase tracking-wider">{{ __('owner.tenants_show.stat_users') }}</div>
                    </div>
                    <div class="rounded-2xl bg-surface-base border border-border-default p-3">
                        <div class="text-lg font-black text-emerald-400">{{ $tenant->licenseKeys->count() }}</div>
                        <div class="text-[10px] text-content-dimmed font-bold uppercase tracking-wider">{{ __('owner.tenants_show.stat_licenses') }}</div>
                    </div>
                </div>
                
                <div class="text-xs text-content-dimmed space-y-3 border-t border-border-default/80 pt-4">
                    <div class="flex justify-between items-center">
                        <span class="text-content-dimmed font-medium">{{ __('owner.tenants_show.current_plan_label') }}</span> 
                        <span class="font-bold text-content-main">{{ $tenant->currentSubscription?->plan?->name ?? __('owner.tenants_show.no_plan') }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-content-dimmed font-medium">{{ __('owner.tenants_show.license_status_label') }}</span> 
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border {{ $tenant->license_status === 'active' ? 'bg-emerald-500/10 text-emerald-500 border-emerald-500/30' : 'bg-rose-500/10 text-rose-500 border-rose-500/30' }}">
                            {{ $tenant->license_status ?? 'active' }}
                        </span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-content-dimmed font-medium">{{ __('owner.tenants_show.due_date_label') }}</span> 
                        <span class="font-mono text-content-main font-bold">{{ $tenant->license_expires_at?->format('d/m/Y') ?? __('owner.tenants_show.no_expiry') }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-content-dimmed font-medium">{{ __('owner.tenants_show.mode_label') }}</span> 
                        <span class="font-mono text-content-main uppercase text-[11px] font-bold">{{ $tenant->installation_mode ?? 'cloud' }}</span>
                    </div>
                </div>
            </div>

            <div class="p-3 rounded-2xl bg-surface-base/80 border border-border-default text-[11px] text-content-dimmed flex items-center gap-2.5">
                <i class="fa-solid fa-shield-halved text-emerald-400 text-sm"></i>
                <span>{{ __('owner.tenants_show.crypto_note') }}</span>
            </div>
        </div>
    </div>

    <!-- License Generator & History -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Issue License Form -->
        <form method="POST" action="{{ route('owner.tenants.licenses.issue', $tenant) }}" class="bg-surface-card border border-border-default rounded-3xl p-6 shadow-sm space-y-4">
            @csrf
            <div>
                <h3 class="text-sm font-black font-heading text-content-main flex items-center gap-2">
                    <i class="fa-solid fa-key text-emerald-400"></i>
                    <span>{{ __('owner.tenants_show.issue_title') }}</span>
                </h3>
                <p class="text-[11px] text-content-dimmed mt-0.5">{{ __('owner.tenants_show.issue_desc') }}</p>
            </div>

            <div>
                <label class="block text-[10px] uppercase font-bold text-content-dimmed mb-1">{{ __('owner.tenants_show.field_license_plan') }}</label>
                <select name="plan_id" required class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}" {{ $tenant->currentSubscription?->plan_id === $plan->id ? 'selected' : '' }}>{{ $plan->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] uppercase font-bold text-content-dimmed mb-1">{{ __('owner.tenants_show.field_op_mode') }}</label>
                <select name="mode" required class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                    <option value="offline">{{ __('owner.tenants_show.gen_mode_offline') }}</option>
                    <option value="local_online">{{ __('owner.tenants_show.gen_mode_online') }}</option>
                    <option value="cloud">{{ __('owner.tenants_show.gen_mode_cloud') }}</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] uppercase font-bold text-content-dimmed mb-1">{{ __('owner.tenants_show.field_start') }}</label>
                    <input name="starts_at" type="date" value="{{ now()->format('Y-m-d') }}" required class="w-full px-3 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                </div>
                <div>
                    <label class="block text-[10px] uppercase font-bold text-content-dimmed mb-1">{{ __('owner.tenants_show.field_expiry') }}</label>
                    <input name="expires_at" type="date" value="{{ now()->addYear()->format('Y-m-d') }}" required class="w-full px-3 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-[10px] uppercase font-bold text-content-dimmed mb-1">{{ __('owner.tenants_show.field_issued_to') }}</label>
                <input name="issued_to" value="{{ $tenant->name }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-[10px] uppercase font-bold text-content-dimmed mb-1">{{ __('owner.tenants_show.field_internal_notes') }}</label>
                <textarea name="notes" rows="2" placeholder="{{ __('owner.tenants_show.ph_notes') }}" class="w-full px-3.5 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-2 focus:ring-emerald-400 focus:outline-none"></textarea>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-400 text-white font-bold text-xs shadow-sm transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>{{ __('owner.tenants_show.generate_btn') }}</span>
            </button>
        </form>

        <!-- License History Table -->
        <div class="xl:col-span-2 bg-surface-card border border-border-default rounded-3xl p-6 shadow-sm overflow-hidden space-y-4 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-border-default/80 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-surface-base flex items-center justify-center text-emerald-400">
                            <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-black font-heading text-content-main">{{ __('owner.tenants_show.history_title') }}</h3>
                            <p class="text-xs text-content-dimmed">{{ __('owner.tenants_show.history_desc') }}</p>
                        </div>
                        @if($archivedLicensesCount > 0)
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-surface-base text-content-dimmed border border-border-default ml-1">
                                {{ trans_choice('owner.tenants_show.archived_count', $archivedLicensesCount, ['count' => $archivedLicensesCount]) }}
                            </span>
                        @endif
                    </div>

                    <div>
                        @if($showArchived)
                            <a href="{{ route('owner.tenants.show', $tenant) }}" 
                               class="px-3 py-1.5 rounded-xl bg-surface-base hover:bg-surface-hover text-content-dimmed hover:text-content-main font-bold text-xs border border-border-default transition flex items-center gap-1.5"
                               title="{{ __('owner.tenants_show.hide_archived_title') }}">
                                <i class="fa-solid fa-eye-slash text-content-dimmed"></i>
                                <span class="hidden sm:inline">{{ __('owner.tenants_show.hide_archived_btn') }}</span>
                            </a>
                        @else
                            <a href="{{ route('owner.tenants.show', [$tenant, 'show_archived' => 1]) }}" 
                               class="px-3 py-1.5 rounded-xl bg-surface-base hover:bg-surface-hover text-content-dimmed hover:text-content-main font-bold text-xs border border-border-default transition flex items-center gap-1.5"
                               title="{{ __('owner.tenants_show.view_archived_title') }}">
                                <i class="fa-solid fa-box-archive text-teal-400"></i>
                                <span class="hidden sm:inline">{{ __('owner.tenants_show.view_archived_btn', ['count' => $archivedLicensesCount]) }}</span>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-border-default text-content-dimmed uppercase text-[10px] tracking-wider">
                                <th class="pb-3">{{ __('owner.tenants_show.th_serial') }}</th>
                                <th class="pb-3">{{ __('owner.tenants_show.th_plan') }}</th>
                                <th class="pb-3">{{ __('owner.tenants_show.th_mode') }}</th>
                                <th class="pb-3">{{ __('owner.tenants_show.th_status') }}</th>
                                <th class="pb-3">{{ __('owner.tenants_show.th_validity') }}</th>
                                <th class="pb-3 text-right">{{ __('owner.tenants_show.th_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-default/60">
                            @forelse($tenant->licenseKeys as $license)
                                <tr class="hover:bg-surface-hover/50 transition {{ $license->trashed() ? 'opacity-60 bg-surface-base/40' : '' }}">
                                    <td class="py-3">
                                        <div class="font-mono font-bold {{ $license->trashed() ? 'text-content-dimmed line-through' : 'text-emerald-400' }} flex items-center gap-1.5">
                                            <span>{{ $license->key_code }}</span>
                                            <button type="button" @click="copyRowKey('{{ $license->key_code }}', {{ $license->id }})" title="{{ __('owner.tenants_show.copy_serial_title') }}" class="text-content-dimmed hover:text-content-main transition">
                                                <i class="fa-solid" :class="copiedKeyId === {{ $license->id }} ? 'fa-check text-emerald-400' : 'fa-copy text-[11px]'"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="py-3 font-semibold text-content-main">{{ $license->plan?->name ?? __('owner.tenants_show.no_plan') }}</td>
                                    <td class="py-3 text-content-dimmed uppercase text-[10px] font-mono">{{ $license->mode }}</td>
                                    <td class="py-3">
                                        @if($license->trashed())
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border bg-surface-base text-content-dimmed border-border-default">
                                                {{ __('owner.tenants_show.status_archived') }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border {{ $license->status === 'active' || $license->status === 'issued' ? 'bg-emerald-500/10 text-emerald-500 border-emerald-500/30' : 'bg-rose-500/10 text-rose-500 border-rose-500/30' }}">
                                                {{ $license->status }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 text-content-dimmed font-mono text-[11px]">{{ $license->starts_at?->format('d/m/Y') }} - {{ $license->expires_at?->format('d/m/Y') }}</td>
                                    <td class="py-3 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            @php
                                                $destRowPhone = preg_replace('/[^0-9]/', '', $tenant->users()->first()?->phone ?? $tenant->phone ?? '');
                                                if (strlen($destRowPhone) === 9 && str_starts_with($destRowPhone, '8')) {
                                                    $destRowPhone = '258' . $destRowPhone;
                                                }
                                                $rowSmsMsg = __('owner.tenants_show.sms_message', ['name' => $tenant->name, 'plan' => $license->plan?->name ?? __('owner.tenants_show.sms_default_plan'), 'code' => $license->key_code, 'validity' => $license->expires_at?->format('d/m/Y') ?? __('owner.tenants_show.sms_lifetime'), 'url' => url('/license/activate')]);
                                            @endphp
                                            @if(!$license->trashed() && $destRowPhone)
                                                <a href="https://wa.me/{{ $destRowPhone }}?text={{ rawurlencode($rowSmsMsg) }}" target="_blank"
                                                   class="px-2 py-1.5 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-500 border border-emerald-500/30 text-[11px] font-bold transition flex items-center gap-1"
                                                   title="{{ __('owner.tenants_show.whatsapp_title') }}">
                                                    <i class="fa-brands fa-whatsapp text-xs"></i>
                                                    <span class="hidden sm:inline">WhatsApp</span>
                                                </a>
                                            @endif

                                            <a href="{{ route('owner.tenants.licenses.certificate', [$tenant, $license]) }}" 
                                               class="px-2.5 py-1.5 rounded-lg bg-surface-base hover:bg-surface-hover text-content-dimmed hover:text-content-main font-bold text-[11px] border border-border-default transition flex items-center gap-1"
                                               title="{{ __('owner.tenants_show.cert_official_title') }}">
                                                <i class="fa-solid fa-file-shield text-emerald-400"></i>
                                                <span class="hidden sm:inline">{{ __('owner.tenants_show.cert_btn') }}</span>
                                            </a>

                                            <a href="{{ route('owner.tenants.licenses.certificate-pdf', [$tenant, $license]) }}" 
                                               class="px-2.5 py-1.5 rounded-lg bg-emerald-400/10 hover:bg-emerald-400/20 text-emerald-400 font-bold text-[11px] border border-emerald-400/30 transition flex items-center gap-1"
                                               title="{{ __('owner.tenants_show.cert_pdf_download_title') }}">
                                                <i class="fa-solid fa-file-pdf"></i>
                                                <span class="hidden sm:inline">PDF</span>
                                            </a>

                                            @if($license->trashed())
                                                <form method="POST" action="{{ route('owner.tenants.licenses.restore', [$tenant, $license->id]) }}" onsubmit="return confirm('{{ __('owner.tenants_show.confirm_restore') }}')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-teal-500/10 hover:bg-teal-500/20 text-teal-300 border border-teal-500/30 font-bold text-[11px] transition flex items-center gap-1" title="{{ __('owner.tenants_show.restore_title') }}">
                                                        <i class="fa-solid fa-trash-arrow-up"></i>
                                                        <span class="hidden sm:inline">{{ __('owner.tenants_show.restore_btn') }}</span>
                                                    </button>
                                                </form>
                                            @else
                                                @if($license->status !== 'revoked')
                                                    <form method="POST" action="{{ route('owner.tenants.licenses.revoke', [$tenant, $license]) }}" onsubmit="return confirm('{{ __('owner.tenants_show.confirm_revoke') }}')">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-500 border border-rose-500/30 font-bold text-[11px] transition flex items-center gap-1" title="{{ __('owner.tenants_show.revoke_title') }}">
                                                            <i class="fa-solid fa-ban"></i>
                                                            <span class="hidden sm:inline">{{ __('owner.tenants_show.revoke_btn') }}</span>
                                                        </button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('owner.tenants.licenses.reactivate', [$tenant, $license]) }}" onsubmit="return confirm('{{ __('owner.tenants_show.confirm_reactivate_license') }}')">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-500 border border-emerald-500/30 font-bold text-[11px] transition flex items-center gap-1" title="{{ __('owner.tenants_show.reactivate_license_title') }}">
                                                            <i class="fa-solid fa-rotate-left"></i>
                                                            <span class="hidden sm:inline">{{ __('owner.tenants_show.reactivate_btn') }}</span>
                                                        </button>
                                                    </form>

                                                    <form method="POST" action="{{ route('owner.tenants.licenses.archive', [$tenant, $license]) }}" onsubmit="return confirm('{{ __('owner.tenants_show.confirm_archive') }}')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-surface-base hover:bg-rose-500/10 text-content-dimmed hover:text-rose-500 border border-border-default hover:border-rose-500/30 font-bold text-[11px] transition flex items-center gap-1" title="{{ __('owner.tenants_show.archive_title') }}">
                                                            <i class="fa-solid fa-box-archive"></i>
                                                            <span class="hidden sm:inline">{{ __('owner.tenants_show.archive_btn') }}</span>
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-content-dimmed">
                                        <i class="fa-solid fa-key text-2xl text-content-dimmed/40 mb-2 block"></i>
                                        {{ __('owner.tenants_show.no_licenses') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
