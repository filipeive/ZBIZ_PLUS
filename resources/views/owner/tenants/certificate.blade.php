@extends('layouts.app')

@section('title', __('owner.certificate.meta_title', ['name' => $tenant->name]))
@section('page-title', __('owner.certificate.meta_page_title'))

@php
    $targetPhone = $tenant->users()->first()?->phone ?? $tenant->phone ?? '';
    $rawPhone = preg_replace('/[^0-9]/', '', $targetPhone);
    if (strlen($rawPhone) === 9 && str_starts_with($rawPhone, '8')) {
        $rawPhone = '258' . $rawPhone;
    }
    $smsNotice = __('owner.certificate.sms_notice', [
        'name' => $tenant->name,
        'plan' => $license->plan?->name ?? __('owner.certificate.plan_business'),
        'code' => $license->key_code,
        'validity' => $license->expires_at?->format('d/m/Y') ?? __('owner.certificate.sms_lifetime'),
        'url' => url('/license/activate'),
    ]);
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6" x-data="{
    copiedKey: false,
    copiedMsg: false,
    copyKey(text) {
        navigator.clipboard.writeText(text);
        this.copiedKey = true;
        setTimeout(() => this.copiedKey = false, 2500);
    },
    copyMessage(text) {
        navigator.clipboard.writeText(text);
        this.copiedMsg = true;
        setTimeout(() => this.copiedMsg = false, 2500);
    }
}">
    <!-- Actions Bar (Hidden on print) -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 bg-surface-card border border-border-default rounded-3xl p-5 shadow-sm backdrop-blur-xl print:hidden">
        <div class="flex items-center gap-3">
            <a href="{{ route('owner.tenants.show', $tenant) }}" class="px-3.5 py-2 rounded-xl bg-surface-base hover:bg-surface-hover text-content-dimmed hover:text-content-main text-xs font-bold transition flex items-center gap-1.5 border border-border-default shadow-sm" title="{{ __('owner.certificate.back_title') }}">
                <i class="fa-solid fa-arrow-left"></i>
                <span class="hidden sm:inline">{{ __('owner.certificate.back_btn') }}</span>
            </a>
            <span class="text-xs text-content-dimmed">{{ __('owner.certificate.issued_for_prefix') }} <strong class="text-content-main">{{ $tenant->name }}</strong></span>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <button type="button" @click="copyKey('{{ $license->key_code }}')" 
                    class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-400 text-white font-bold text-xs transition flex items-center gap-1.5 shadow-sm"
                    title="{{ __('owner.certificate.copy_key_title') }}">
                <i class="fa-solid" :class="copiedKey ? 'fa-check' : 'fa-copy'"></i>
                <span x-text="copiedKey ? '{{ __('owner.certificate.key_copied') }}' : '{{ __('owner.certificate.copy_key') }}'" class="hidden sm:inline"></span>
            </button>
            @if($rawPhone)
                <a href="https://wa.me/{{ $rawPhone }}?text={{ rawurlencode($smsNotice) }}" target="_blank"
                   class="px-3.5 py-2 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-500 border border-emerald-500/30 font-bold text-xs transition flex items-center gap-1.5"
                   title="{{ __('owner.certificate.whatsapp_title') }}">
                    <i class="fa-brands fa-whatsapp text-sm"></i>
                    <span class="hidden sm:inline">WhatsApp</span>
                </a>
            @endif
            <button type="button" @click="copyMessage(`{{ addslashes($smsNotice) }}`)" 
                    class="px-3.5 py-2 rounded-xl bg-surface-base hover:bg-surface-hover text-content-dimmed hover:text-content-main font-bold text-xs transition flex items-center gap-1.5 border border-border-default shadow-sm"
                    title="{{ __('owner.certificate.copy_sms_title') }}">
                <i class="fa-solid" :class="copiedMsg ? 'fa-check text-emerald-400' : 'fa-comment-sms'"></i>
                <span x-text="copiedMsg ? '{{ __('owner.certificate.msg_copied') }}' : '{{ __('owner.certificate.copy_sms') }}'" class="hidden sm:inline"></span>
            </button>
            <a href="{{ route('owner.tenants.licenses.certificate-pdf', [$tenant, $license]) }}" 
               class="px-3.5 py-2 rounded-xl bg-emerald-400/10 hover:bg-emerald-400/20 text-emerald-400 border border-emerald-400/30 font-bold text-xs transition flex items-center gap-1.5"
               title="{{ __('owner.certificate.download_pdf_title') }}">
                <i class="fa-solid fa-file-pdf"></i>
                <span class="hidden sm:inline">{{ __('owner.certificate.download_pdf_btn') }}</span>
            </a>
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-surface-base hover:bg-surface-hover text-content-main font-bold text-xs transition flex items-center gap-1.5 border border-border-default shadow-sm" title="{{ __('owner.certificate.print_title') }}">
                <i class="fa-solid fa-print"></i>
                <span class="hidden sm:inline">{{ __('owner.certificate.print_btn') }}</span>
            </button>
        </div>
    </div>

    <!-- Printable Certificate Document Card -->
    <div class="bg-surface-card border-2 border-emerald-400/40 rounded-3xl p-8 sm:p-12 shadow-2xl relative overflow-hidden print:border-slate-300 print:bg-white print:text-black print:p-6 print:shadow-none">
        
        <!-- Watermark / Background Accent -->
        <div class="absolute -right-20 -top-20 w-80 h-80 rounded-full bg-emerald-400/5 blur-3xl pointer-events-none print:hidden"></div>
        <div class="absolute -left-20 -bottom-20 w-80 h-80 rounded-full bg-emerald-400/5 blur-3xl pointer-events-none print:hidden"></div>

        <!-- Header -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between border-b border-border-default print:border-slate-300 pb-8 gap-6">
            <div class="flex items-center space-x-4">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white text-2xl font-black shadow-xl print:border print:border-slate-400">
                    <i class="fa-solid fa-bolt"></i>
                </div>
                <div>
                    <div class="text-2xl font-black font-heading tracking-tight text-content-main print:text-black">
                        ZBIZ<span class="text-emerald-400 print:text-emerald-700">+</span>
                    </div>
                    <p class="text-xs uppercase tracking-widest text-content-dimmed font-bold print:text-slate-600">Enterprise Cloud & POS Suite · Moçambique</p>
                </div>
            </div>

            <div class="sm:text-right">
                <span class="inline-block px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-emerald-400/10 text-emerald-400 border border-emerald-400/30 print:border-slate-400 print:text-black">
                    {{ __('owner.certificate.badge_official') }}
                </span>
                <p class="text-[11px] text-content-dimmed font-mono mt-1 print:text-slate-600">Ref: ZB-LIC-{{ str_pad($license->id, 6, '0', STR_PAD_LEFT) }}</p>
            </div>
        </div>

        <!-- Certificate Body -->
        <div class="py-8 space-y-8">
            <div class="text-center space-y-2 max-w-2xl mx-auto">
                <h1 class="text-xl sm:text-2xl font-black font-heading text-content-main print:text-black">
                    {{ __('owner.certificate.cert_h1') }}
                </h1>
                <p class="text-xs text-content-dimmed leading-relaxed print:text-slate-600">
                    {{ __('owner.certificate.cert_desc_prefix') }} <strong class="text-content-main print:text-black">ZBIZ+</strong> {{ __('owner.certificate.cert_desc_suffix') }}
                </p>
            </div>

            <!-- License Key In Mega Display Box -->
            <div class="p-6 rounded-2xl bg-surface-base border-2 border-dashed border-emerald-400/40 text-center space-y-3 print:bg-slate-50 print:border-slate-400 shadow-inner">
                <span class="text-[10px] uppercase font-black tracking-widest text-emerald-400 print:text-emerald-700 block">
                    {{ __('owner.certificate.key_box_label') }}
                </span>
                <div class="text-2xl sm:text-3xl font-black font-mono tracking-widest text-content-main print:text-black select-all py-1">
                    {{ $license->key_code }}
                </div>
                <div class="flex items-center justify-center gap-2 print:hidden">
                    <button type="button" @click="copyKey('{{ $license->key_code }}')" 
                            class="px-3 py-1.5 rounded-lg bg-emerald-400/10 hover:bg-emerald-400/20 text-emerald-400 border border-emerald-400/30 text-xs font-bold transition flex items-center gap-1.5">
                        <i class="fa-solid" :class="copiedKey ? 'fa-check' : 'fa-copy'"></i>
                        <span x-text="copiedKey ? '{{ __('owner.certificate.copied_short') }}' : '{{ __('owner.certificate.copy_key') }}'"></span>
                    </button>
                    @if($rawPhone)
                    <a href="https://wa.me/{{ $rawPhone }}?text={{ rawurlencode($smsNotice) }}" target="_blank"
                       class="px-3 py-1.5 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-500 border border-emerald-500/30 text-xs font-bold transition flex items-center gap-1.5">
                        <i class="fa-brands fa-whatsapp text-sm"></i>
                        <span>{{ __('owner.certificate.send_whatsapp_btn') }}</span>
                    </a>
                    @endif
                </div>
                <p class="text-[11px] text-content-dimmed print:text-slate-600">
                    {{ __('owner.certificate.activate_hint_prefix') }} (<code class="font-bold text-content-main print:text-black">/license/activate</code>) {{ __('owner.certificate.activate_hint_suffix') }}
                </p>
            </div>

            <!-- Details Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 bg-surface-base/50 p-6 rounded-2xl border border-border-default/80 print:bg-slate-50 print:border-slate-300">
                <div class="space-y-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-content-dimmed print:text-slate-700">{{ __('owner.certificate.entity_licensed') }}</h3>
                    <div class="space-y-1 text-xs">
                        <div class="text-content-main print:text-black font-bold text-sm">{{ $tenant->name }}</div>
                        <div class="text-content-dimmed print:text-slate-600">NUIT: <span class="font-mono font-bold text-content-main print:text-black">{{ $tenant->nuit ?? __('owner.certificate.nuit_na') }}</span></div>
                        <div class="text-content-dimmed print:text-slate-600">{{ __('owner.certificate.sector_prefix') }} <span class="capitalize text-content-main print:text-black">{{ $tenant->business_type }}</span></div>
                        <div class="text-content-dimmed print:text-slate-600">{{ __('owner.certificate.email_prefix') }} <span class="text-content-main print:text-black">{{ $tenant->email ?? '-' }}</span></div>
                    </div>
                </div>

                <div class="space-y-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-content-dimmed print:text-slate-700">{{ __('owner.certificate.plan_specs') }}</h3>
                    <div class="space-y-1 text-xs">
                        <div class="text-content-main print:text-black font-bold text-sm">{{ $license->plan?->name ?? __('owner.certificate.plan_standard') }}</div>
                        <div class="text-content-dimmed print:text-slate-600">{{ __('owner.certificate.op_mode_prefix') }} <span class="font-bold uppercase text-content-main print:text-black">{{ $license->mode }}</span></div>
                        <div class="text-content-dimmed print:text-slate-600">{{ __('owner.certificate.validity_prefix') }} <span class="font-mono font-bold text-emerald-400 print:text-emerald-700">{{ $license->starts_at?->format('d/m/Y') }} {{ __('owner.certificate.range_a') }} {{ $license->expires_at?->format('d/m/Y') }}</span></div>
                        <div class="text-content-dimmed print:text-slate-600">{{ __('owner.certificate.current_status_prefix') }} <span class="font-bold uppercase text-emerald-400 print:text-emerald-700">{{ $license->status }}</span></div>
                    </div>
                </div>
            </div>

            <!-- Verification & Digital Signature -->
            <div class="border-t border-border-default print:border-slate-300 pt-6 space-y-3 text-[11px] text-content-dimmed print:text-slate-600">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                    <div>
                        <span class="text-content-dimmed/80 font-bold uppercase text-[9px] block">{{ __('owner.certificate.digital_sig_label') }}</span>
                        <span class="font-mono text-[10px] text-content-main print:text-black break-all">{{ substr($license->key_hash, 0, 48) }}...</span>
                    </div>
                    <div class="sm:text-right">
                        <span class="text-content-dimmed/80 font-bold uppercase text-[9px] block">{{ __('owner.certificate.issued_by_label') }}</span>
                        <span class="text-content-main print:text-black font-bold">{{ $license->issuer?->name ?? __('owner.certificate.issuer_default') }} ({{ $license->created_at->format('d/m/Y H:i') }})</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Signatures -->
        <div class="border-t border-border-default print:border-slate-300 pt-8 mt-4 grid grid-cols-2 gap-8 text-center text-xs">
            <div class="space-y-1">
                <div class="border-b border-border-default print:border-slate-400 pb-8"></div>
                <div class="font-bold text-content-main print:text-black mt-2">{{ __('owner.certificate.sign_owner_role') }}</div>
                <div class="text-[10px] text-content-dimmed">ZBIZ+ SaaS Moçambique</div>
            </div>
            <div class="space-y-1">
                <div class="border-b border-border-default print:border-slate-400 pb-8"></div>
                <div class="font-bold text-content-main print:text-black mt-2">{{ __('owner.certificate.sign_rep_role') }}</div>
                <div class="text-[10px] text-content-dimmed">{{ $tenant->name }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
