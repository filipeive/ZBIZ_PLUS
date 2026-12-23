@extends('layouts.app')

@section('title', __('customers.show.title', ['name' => $customer->name]))
@section('page-title', __('customers.show.page_title'))

@php
    $theme = tenant_theme();
    $paidDebtsCount = $customer->debts->where('status', 'paid')->count();
@endphp

@section('content')
<div class="space-y-6">
    
    <!-- Page Header D1/D2 -->
    <x-ui.page-header 
        title="{{ $customer->name }}" 
        :subtitle="__('customers.show.subtitle', ['nuit' => $customer->nuit ?? __('customers.show.nuit_unregistered'), 'date' => $customer->created_at->format('d/m/Y'), 'id' => $customer->id])"
    >
        <x-slot:actions>
            <a href="{{ route('customers.index') }}" 
               class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 font-bold text-xs transition flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-arrow-left"></i>
                <span>{{ __('customers.show.back') }}</span>
            </a>

            <a href="{{ route('customers.edit', $customer->id) }}" 
               class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-white font-bold text-xs shadow-md shadow-amber-500/20 transition flex items-center gap-2 active:scale-95">
                <i class="fa-solid fa-pen"></i>
                <span>{{ __('customers.show.edit') }}</span>
            </a>

            <form action="{{ route('customers.destroy', $customer->id) }}" method="POST" onsubmit="return confirm('{{ addslashes(__('customers.show.delete_confirm')) }}');">
                @csrf
                @method('DELETE')
                <button type="submit" 
                        class="px-3.5 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-500/10 dark:hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-500/30 font-bold text-xs transition flex items-center gap-1.5 active:scale-95">
                    <i class="fa-solid fa-trash-can"></i>
                    <span>{{ __('customers.show.deactivate') }}</span>
                </button>
            </form>

            <a href="{{ route('pos.index') }}" 
               class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition flex items-center gap-2 active:scale-95">
                <i class="fa-solid fa-cash-register"></i>
                <span>{{ __('customers.show.pos_sale') }}</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Dossier Content Grid: 1/3 Profile & 2/3 Financial/History -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        <!-- Left Column: Master Profile Card -->
        <x-ui.card class="lg:col-span-1 space-y-6">
            <div>
                <!-- Avatar & State -->
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div class="w-16 h-16 rounded-2xl bg-emerald-50 dark:bg-slate-800 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-slate-700 flex items-center justify-center font-black text-2xl font-heading shadow-sm">
                        {{ strtoupper(substr($customer->name, 0, 2)) }}
                    </div>
                    <div>
                        @if($customer->is_active)
                            <x-ui.badge variant="success" size="md">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 inline-block"></span> {{ __('customers.show.active') }}
                            </x-ui.badge>
                        @else
                            <x-ui.badge variant="secondary" size="md">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 mr-1.5 inline-block"></span> {{ __('customers.show.inactive') }}
                            </x-ui.badge>
                        @endif
                    </div>
                </div>

                <h2 class="text-lg font-black text-slate-900 dark:text-white font-heading">{{ $customer->name }}</h2>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-mono mt-1">
                    {{ __('customers.show.nuit_label') }} <strong class="text-slate-800 dark:text-slate-200">{{ $customer->nuit ?? __('customers.show.nuit_unregistered') }}</strong>
                </div>

                <!-- Contact & Identity Details -->
                <div class="mt-6 space-y-3 text-xs divide-y divide-slate-100 dark:divide-slate-800/80">
                    <!-- Telefone -->
                    <div class="pt-3 flex items-center justify-between gap-2">
                        <span class="text-slate-500 dark:text-slate-400 font-medium">{{ __('customers.show.phone') }}</span>
                        @if($customer->phone)
                            <div class="flex items-center gap-2">
                                <a href="tel:{{ $customer->phone }}" class="text-slate-800 dark:text-slate-200 font-mono font-bold hover:text-emerald-600 dark:hover:text-emerald-400 transition">
                                    {{ $customer->phone }}
                                </a>
                                @php
                                    $cleanPhone = preg_replace('/[^0-9]/', '', $customer->phone);
                                @endphp
                                @if(strlen($cleanPhone) >= 9)
                                    <a href="https://wa.me/{{ str_starts_with($cleanPhone, '258') ? $cleanPhone : '258' . $cleanPhone }}" target="_blank" class="text-emerald-500 hover:text-emerald-600 transition" title="{{ __('customers.show.whatsapp_title') }}">
                                        <i class="fa-brands fa-whatsapp text-sm"></i>
                                    </a>
                                @endif
                            </div>
                        @else
                            <span class="text-slate-400 italic">{{ __('customers.show.not_indicated') }}</span>
                        @endif
                    </div>

                    <!-- Email -->
                    <div class="pt-3 flex items-center justify-between gap-2">
                        <span class="text-slate-500 dark:text-slate-400 font-medium">{{ __('customers.show.email') }}</span>
                        @if($customer->email)
                            <a href="mailto:{{ $customer->email }}" class="text-slate-800 dark:text-slate-200 truncate max-w-[190px] font-medium hover:text-emerald-600 transition" title="{{ $customer->email }}">
                                {{ $customer->email }}
                            </a>
                        @else
                            <span class="text-slate-400 italic">{{ __('customers.show.not_indicated') }}</span>
                        @endif
                    </div>

                    <!-- Documento -->
                    <div class="pt-3 flex items-center justify-between gap-2">
                        <span class="text-slate-500 dark:text-slate-400 font-medium">{{ __('customers.show.document') }}</span>
                        @if($customer->document_number)
                            <span class="text-slate-800 dark:text-slate-200 font-mono font-medium">
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold">{{ $customer->document_type ?? __('customers.show.doc_fallback') }}</span>
                                {{ $customer->document_number }}
                            </span>
                        @else
                            <span class="text-slate-400 italic">{{ __('customers.show.not_indicated') }}</span>
                        @endif
                    </div>

                    <!-- Morada -->
                    <div class="pt-3 flex items-start justify-between gap-2">
                        <span class="text-slate-500 dark:text-slate-400 font-medium shrink-0">{{ __('customers.show.address') }}</span>
                        <span class="text-slate-800 dark:text-slate-200 text-right max-w-[200px] font-medium">
                            {{ $customer->address ?? __('customers.show.not_indicated_f') }}
                        </span>
                    </div>

                    <!-- Limite de Crédito Base -->
                    <div class="pt-3 flex items-center justify-between gap-2">
                        <span class="text-slate-500 dark:text-slate-400 font-medium">{{ __('customers.show.credit_ceiling') }}</span>
                        <span class="text-slate-800 dark:text-slate-200 font-mono font-bold">
                            {{ number_format($customer->credit_limit, 2, ',', '.') }} MT
                        </span>
                    </div>
                </div>

                <!-- Notas Adicionais -->
                @if($customer->notes)
                    <div class="mt-5 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800 text-xs text-slate-600 dark:text-slate-400">
                        <div class="font-bold text-slate-700 dark:text-slate-300 uppercase text-[10px] tracking-wider mb-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-note-sticky text-amber-500"></i> {{ __('customers.show.notes') }}
                        </div>
                        <p class="leading-relaxed">{{ $customer->notes }}</p>
                    </div>
                @endif
            </div>

            <!-- Quick POS Action Button -->
            <div class="pt-4 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ route('pos.index') }}" 
                   class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition flex items-center justify-center gap-2 active:scale-98">
                    <i class="fa-solid fa-cash-register"></i>
                    <span>{{ __('customers.show.start_pos') }}</span>
                </a>
            </div>
        </x-ui.card>

        <!-- Right Column: Financial KPIs & History Tabs/Tables -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- 4 Financial Stat Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.stat-card 
                    :label="__('customers.show.stat_debt')" 
                    value="{{ number_format($customer->current_debt, 2, ',', '.') }} MT"
                    icon="fa-solid fa-hand-holding-dollar"
                    color="{{ $customer->current_debt > 0 ? 'rose' : 'emerald' }}"
                    :description="__('customers.show.stat_debt_desc')"
                />

                <x-ui.stat-card 
                    :label="__('customers.show.stat_credit')" 
                    value="{{ number_format($customer->available_credit, 2, ',', '.') }} MT"
                    icon="fa-solid fa-shield-halved"
                    color="emerald"
                    :description="__('customers.show.stat_credit_desc', ['limit' => number_format($customer->credit_limit, 2, ',', '.')])"
                />

                <x-ui.stat-card 
                    :label="__('customers.show.stat_volume')" 
                    value="{{ number_format($totalPurchases, 2, ',', '.') }} MT"
                    icon="fa-solid fa-cart-shopping"
                    color="sky"
                    :description="__('customers.show.stat_volume_desc', ['count' => $salesCount])"
                />

                <x-ui.stat-card 
                    :label="__('customers.show.stat_debts_hist')" 
                    value="{{ $customer->debts->count() }}"
                    icon="fa-solid fa-clock-rotate-left"
                    color="purple"
                    :description="__('customers.show.stat_debts_hist_desc', ['count' => $paidDebtsCount])"
                />
            </div>

            <!-- Contas a Receber (Fiados) -->
            <x-ui.card :flush="true">
                <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between flex-wrap gap-2">
                    <h3 class="text-xs font-black text-slate-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-file-invoice-dollar text-rose-500"></i>
                        <span>{{ __('customers.show.debts_title') }}</span>
                    </h3>
                    <span class="text-xs font-mono text-slate-500 dark:text-slate-400">
                        {{ __('customers.show.total_prefix') }} <strong>{{ $customer->debts->count() }}</strong>
                    </span>
                </div>

                <x-ui.table wrapperClass="border-0 rounded-none">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950/80 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] tracking-wider font-bold">
                            <th class="p-3.5 text-left">{{ __('customers.show.th_date') }}</th>
                            <th class="p-3.5 text-left">{{ __('customers.show.th_desc_ref') }}</th>
                            <th class="p-3.5 text-right">{{ __('customers.show.th_original') }}</th>
                            <th class="p-3.5 text-right">{{ __('customers.show.th_balance') }}</th>
                            <th class="p-3.5 text-center">{{ __('customers.show.th_status') }}</th>
                            <th class="p-3.5 text-right">{{ __('customers.show.th_action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 bg-white dark:bg-slate-900/40">
                        @forelse($customer->debts as $debt)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                <td class="p-3.5 font-mono text-xs text-slate-600 dark:text-slate-400">
                                    {{ \Carbon\Carbon::parse($debt->debt_date)->format('d/m/Y') }}
                                </td>
                                <td class="p-3.5">
                                    <div class="font-bold text-slate-800 dark:text-slate-100 text-xs">
                                        {{ $debt->description ?? __('customers.show.debt_fallback', ['id' => $debt->id]) }}
                                    </div>
                                    @if($debt->due_date)
                                        <div class="text-[10px] text-slate-500 dark:text-slate-400 font-mono mt-0.5">
                                            {{ __('customers.show.due_prefix') }} {{ \Carbon\Carbon::parse($debt->due_date)->format('d/m/Y') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="p-3.5 text-right font-mono text-xs text-slate-700 dark:text-slate-300">
                                    {{ number_format($debt->original_amount, 2, ',', '.') }} MT
                                </td>
                                <td class="p-3.5 text-right font-mono text-xs font-bold {{ $debt->remaining_amount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    {{ number_format($debt->remaining_amount, 2, ',', '.') }} MT
                                </td>
                                <td class="p-3.5 text-center">
                                    @if($debt->status === 'paid' || $debt->remaining_amount <= 0)
                                        <x-ui.badge variant="success" size="sm">{{ __('customers.show.status_paid') }}</x-ui.badge>
                                    @elseif($debt->status === 'partially_paid')
                                        <x-ui.badge variant="warning" size="sm">{{ __('customers.show.status_partial') }}</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="danger" size="sm">{{ __('customers.show.status_pending') }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="p-3.5 text-right">
                                    <a href="{{ route('debts.show', $debt->id) }}" 
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-sky-600 dark:text-sky-400 text-xs font-bold inline-flex items-center gap-1 transition shadow-sm">
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                        <span>{{ __('customers.show.details') }}</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-slate-500 dark:text-slate-400">
                                    <i class="fa-solid fa-hand-holding-dollar text-2xl text-slate-400 block mb-2"></i>
                                    {{ __('customers.show.empty_debts') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </x-ui.card>

            <!-- Histórico Recente de Compras & Faturas -->
            <x-ui.card :flush="true">
                <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between flex-wrap gap-2">
                    <h3 class="text-xs font-black text-slate-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-receipt text-emerald-500"></i>
                        <span>{{ __('customers.show.sales_title') }}</span>
                    </h3>
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        {{ __('customers.show.last_ops') }}
                    </span>
                </div>

                <x-ui.table wrapperClass="border-0 rounded-none">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950/80 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] tracking-wider font-bold">
                            <th class="p-3.5 text-left">{{ __('customers.show.th_date') }}</th>
                            <th class="p-3.5 text-left">{{ __('customers.show.th_doc_no') }}</th>
                            <th class="p-3.5 text-left">{{ __('customers.show.th_method') }}</th>
                            <th class="p-3.5 text-right">{{ __('customers.show.th_total') }}</th>
                            <th class="p-3.5 text-right">{{ __('customers.show.th_docs') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 bg-white dark:bg-slate-900/40">
                        @forelse($customer->sales as $sale)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                <td class="p-3.5 font-mono text-xs text-slate-600 dark:text-slate-400">
                                    {{ $sale->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="p-3.5">
                                    <div class="font-bold text-slate-900 dark:text-white font-mono text-xs">
                                        {{ $sale->invoice_number ?? ('#' . str_pad($sale->id, 6, '0', STR_PAD_LEFT)) }}
                                    </div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400">
                                        {{ $sale->official_invoice_title }}
                                    </div>
                                </td>
                                <td class="p-3.5 uppercase text-xs font-medium text-slate-700 dark:text-slate-300">
                                    {{ $sale->formatted_payment_method }}
                                </td>
                                <td class="p-3.5 text-right font-black font-mono text-xs text-emerald-600 dark:text-emerald-400">
                                    {{ number_format($sale->total_amount, 2, ',', '.') }} MT
                                </td>
                                <td class="p-3.5 text-right">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        <a href="{{ route('pos.receipt', $sale->id) }}" target="_blank" 
                                           class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-sky-600 dark:text-sky-400 text-xs font-bold inline-flex items-center gap-1 transition shadow-sm" 
                                           title="{{ __('customers.show.thermal_title') }}">
                                            <i class="fa-solid fa-print text-[11px]"></i>
                                            <span class="hidden sm:inline">{{ __('customers.show.thermal') }}</span>
                                        </a>
                                        <a href="{{ route('sales.invoice-pdf', $sale->id) }}" target="_blank" 
                                           class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-emerald-600 dark:text-emerald-400 text-xs font-bold inline-flex items-center gap-1 transition shadow-sm" 
                                           title="{{ __('customers.show.a4_title') }}">
                                            <i class="fa-solid fa-file-pdf text-[11px]"></i>
                                            <span class="hidden sm:inline">{{ __('customers.show.a4') }}</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-500 dark:text-slate-400">
                                    <i class="fa-solid fa-receipt text-2xl text-slate-400 block mb-2"></i>
                                    {{ __('customers.show.empty_sales') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </x-ui.card>

        </div>
    </div>

</div>
@endsection
