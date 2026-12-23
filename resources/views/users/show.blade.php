@extends('layouts.app')

@section('title', __('users.show.title', ['name' => $user->name]))
@section('page-title', __('users.show.page_title'))

@php
    $theme = tenant_theme();
@endphp

@section('content')
<div class="space-y-6" x-data="{ 
    showPayModal: false, 
    showUploadModal: false,
    selectedPaymentId: null 
}">

    <!-- Top Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-surface-card border border-border-default rounded-3xl p-5 shadow-xl backdrop-blur-xl">
        <div class="flex items-center space-x-4">
            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-14 h-14 rounded-2xl object-cover border border-border-default shadow-md">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-black font-heading text-content-main">{{ $user->name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase border {{ $user->is_active ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30' : 'bg-rose-500/10 text-rose-400 border-rose-500/30' }}">
                        {{ $user->status_display }}
                    </span>
                </div>
                <div class="text-xs text-content-dimmed font-mono mt-0.5">{{ $user->email }} &bull; {{ __('users.show.cargo_label') }} <span class="text-content-main font-bold">{{ $user->job_title ?: $user->role_display }}</span></div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if (auth()->user()->canEdit($user))
                <a href="{{ route('users.edit', $user) }}" class="px-3.5 sm:px-4 py-2 bg-surface-hover hover:bg-surface-active text-amber-400 border border-border-default font-bold text-xs rounded-xl flex items-center gap-2 transition" title="{{ __('users.details.edit_user') }}">
                    <i class="fa-solid fa-pen-to-square"></i>
                    <span class="hidden sm:inline">{{ __('users.index.edit') }}</span>
                </a>
            @endif
            <a href="{{ route('users.index') }}" class="px-3.5 sm:px-4 py-2 bg-surface-hover hover:bg-surface-active text-content-main font-bold text-xs rounded-xl flex items-center gap-2 transition" title="{{ __('users.show.back_title') }}">
                <i class="fa-solid fa-arrow-left"></i>
                <span class="hidden sm:inline">{{ __('users.create.back') }}</span>
            </a>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- User Information Column -->
        <div class="space-y-6">
            <div class="bg-surface-card border border-border-default rounded-3xl p-6 shadow-xl backdrop-blur-xl space-y-4">
                <h3 class="text-sm font-black text-content-main font-heading border-b border-border-default pb-3 flex items-center gap-2">
                    <i class="fa-solid fa-id-card text-emerald-400"></i> {{ __('users.show.ficha') }}
                </h3>

                <div class="space-y-3 text-xs">
                    <div class="flex justify-between py-1.5 border-b border-border-default/60">
                        <span class="text-content-dimmed font-bold">{{ __('users.show.code') }}</span>
                        <span class="text-content-main font-mono font-bold">{{ $user->employee_code ?: '-' }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-border-default/60">
                        <span class="text-content-dimmed font-bold">{{ __('users.edit.phone') }}</span>
                        <span class="text-content-main">{{ $user->phone ?: '-' }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-border-default/60">
                        <span class="text-content-dimmed font-bold">{{ __('users.show.document_bi') }}</span>
                        <span class="text-content-main font-mono">{{ $user->document_number ?: '-' }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-border-default/60">
                        <span class="text-content-dimmed font-bold">{{ __('users.index.th_salary') }}</span>
                        <span class="text-emerald-400 font-mono font-black">{{ $user->monthly_salary ? $user->formatted_monthly_salary : __('users.show.salary_undefined') }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-border-default/60">
                        <span class="text-content-dimmed font-bold">{{ __('users.create.hire_date') }}</span>
                        <span class="text-content-main">{{ $user->hire_date ? $user->hire_date->format('d/m/Y') : '-' }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-border-default/60">
                        <span class="text-content-dimmed font-bold">{{ __('users.index.th_last_login') }}</span>
                        <span class="text-content-main">{{ $user->last_login_formatted }}</span>
                    </div>
                </div>

                <div class="pt-2">
                    <a href="{{ route('users.temporary-passwords', $user) }}" class="w-full py-2.5 rounded-xl bg-surface-hover hover:bg-surface-active text-content-main font-bold text-xs flex items-center justify-center gap-2 transition" title="{{ __('users.show.temp_pw_title') }}">
                        <i class="fa-solid fa-key text-amber-400"></i> {{ __('users.show.temp_pw') }}
                    </a>
                </div>
            </div>
        </div>

        <!-- Payments and Activities Column -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Salários e Pagamentos -->
            <div class="bg-surface-card border border-border-default rounded-3xl p-6 shadow-xl backdrop-blur-xl">
                <div class="flex items-center justify-between border-b border-border-default pb-4 mb-4">
                    <h3 class="text-sm font-black text-content-main font-heading flex items-center gap-2">
                        <i class="fa-solid fa-money-bill-wave text-emerald-400"></i> {{ __('users.show.pay_history') }}
                    </h3>
                    @if(auth()->user()->canEdit($user) && userCan('manage_finances'))
                        <button type="button" @click="showPayModal = true" class="px-3 sm:px-3.5 py-1.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 font-bold text-xs hover:bg-emerald-500/20 transition flex items-center gap-1.5" title="{{ __('users.show.pay_new_title') }}">
                            <i class="fa-solid fa-plus"></i>
                            <span class="hidden sm:inline">{{ __('users.show.pay_new') }}</span>
                        </button>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-border-default text-content-dimmed uppercase text-[10px] tracking-wider">
                                <th class="pb-2.5">{{ __('users.show.th_date') }}</th>
                                <th class="pb-2.5">{{ __('users.show.th_month') }}</th>
                                <th class="pb-2.5">{{ __('users.show.th_account') }}</th>
                                <th class="pb-2.5 text-right">{{ __('users.show.th_amount') }}</th>
                                <th class="pb-2.5 text-center">{{ __('users.show.th_receipt') }}</th>
                                <th class="pb-2.5 text-right">{{ __('users.index.th_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-default/60">
                            @forelse($user->salaryPayments as $payment)
                                <tr class="hover:bg-surface-hover/30 transition">
                                    <td class="py-3 font-mono text-content-dimmed">{{ $payment->payment_date->format('d/m/Y') }}</td>
                                    <td class="py-3 font-bold text-content-main">{{ $payment->reference_month ? $payment->reference_month->format('m/Y') : '-' }}</td>
                                    <td class="py-3 text-content-dimmed">{{ $payment->account->name ?? '-' }}</td>
                                    <td class="py-3 text-right font-mono font-bold text-emerald-400">MT {{ number_format($payment->amount, 2, ',', '.') }}</td>
                                    <td class="py-3 text-center">
                                        @if($payment->signed_receipt_path)
                                            <a href="{{ Storage::url($payment->signed_receipt_path) }}" target="_blank" class="px-2 py-1 rounded bg-emerald-500/20 text-emerald-400 text-[10px] font-bold">{{ __('users.show.receipt_signed') }}</a>
                                        @else
                                            <span class="text-content-dimmed text-[10px]">{{ __('users.show.receipt_pending') }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 text-right">
                                        <div class="inline-flex items-center gap-1">
                                            <a href="{{ route('users.salary-payments.receipt', ['user' => $user->id, 'payment' => $payment->id]) }}" target="_blank" class="w-7 h-7 rounded-lg bg-surface-hover hover:bg-surface-active text-content-dimmed hover:text-content-main flex items-center justify-center text-xs transition" title="{{ __('users.show.print_receipt') }}">
                                                <i class="fa-solid fa-print"></i>
                                            </a>
                                            <button type="button" @click="selectedPaymentId = {{ $payment->id }}; showUploadModal = true" class="w-7 h-7 rounded-lg bg-surface-hover hover:bg-surface-active text-emerald-400 flex items-center justify-center text-xs transition" title="{{ __('users.show.upload_photo') }}">
                                                <i class="fa-solid fa-upload"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-6 text-center text-content-dimmed">{{ __('users.show.no_payments') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Atividades Recentes -->
            <div class="bg-surface-card border border-border-default rounded-3xl p-6 shadow-xl backdrop-blur-xl">
                <div class="flex items-center justify-between border-b border-border-default pb-3 mb-4">
                    <h3 class="text-sm font-black text-content-main font-heading flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-blue-400"></i> {{ __('users.show.recent_activity') }}
                    </h3>
                    <a href="{{ route('users.activity', $user) }}" class="text-xs text-emerald-400 font-bold hover:underline">{{ __('users.show.view_all') }}</a>
                </div>

                <div class="space-y-3">
                    @forelse($user->activities->take(5) as $activity)
                        <div class="p-3 rounded-2xl bg-surface-base border border-border-default text-xs flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <i class="fa-solid fa-circle-dot text-[8px] text-emerald-400"></i>
                                <span class="text-content-main">{{ $activity->description }}</span>
                            </div>
                            <span class="text-[10px] text-content-dimmed">{{ $activity->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-content-dimmed text-xs py-4 text-center">{{ __('users.show.no_activity') }}</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

    <!-- Modal Novo Pagamento Salarial -->
    <div x-cloak x-show="showPayModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
        <div @click.away="showPayModal = false" class="bg-surface-card border border-border-default rounded-3xl p-6 max-w-lg w-full shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-border-default pb-3">
                <h3 class="text-sm font-black text-content-main font-heading">{{ __('users.show.pay_modal_title', ['name' => $user->name]) }}</h3>
                <button aria-label="{{ __('layout.a11y.close') }}" @click="showPayModal = false" class="text-content-dimmed hover:text-content-main"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <form method="POST" action="{{ route('users.salary-payments.store', $user) }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-1">{{ __('users.show.account_out') }}</label>
                        <select name="financial_account_id" required class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                            @foreach($financialAccounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-1">{{ __('users.show.base_salary_mt') }}</label>
                        <input type="number" step="0.01" min="0" name="base_amount" value="{{ old('base_amount', $user->monthly_salary) }}" required class="w-full px-3.5 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs font-mono font-bold focus:ring-1 focus:ring-emerald-400">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-1">{{ __('users.show.adjust_bonus') }}</label>
                        <input type="number" step="0.01" min="-1500" max="1500" name="variable_amount" value="0" class="w-full px-3.5 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs font-mono focus:ring-1 focus:ring-emerald-400">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-1">{{ __('users.show.payment_date') }}</label>
                        <input type="date" name="payment_date" value="{{ now()->format('Y-m-d') }}" required class="w-full px-3.5 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-1">{{ __('users.show.reference_month') }}</label>
                        <input type="date" name="reference_month" value="{{ now()->startOfMonth()->format('Y-m-d') }}" class="w-full px-3.5 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-1">{{ __('users.show.notes') }}</label>
                        <textarea name="notes" rows="2" placeholder="{{ __('users.show.notes_ph') }}" class="w-full px-3.5 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400"></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-border-default">
                    <button type="button" @click="showPayModal = false" class="px-4 py-2 bg-surface-hover text-content-dimmed hover:text-content-main rounded-xl text-xs font-bold transition">{{ __('users.create.cancel') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-xl {{ $theme['btn'] }} text-xs font-bold transition shadow-lg">{{ __('users.show.confirm_payment') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Upload Recibo -->
    <div x-cloak x-show="showUploadModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
        <div @click.away="showUploadModal = false" class="bg-surface-card border border-border-default rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-border-default pb-3">
                <h3 class="text-sm font-black text-content-main font-heading">{{ __('users.show.upload_modal_title') }}</h3>
                <button aria-label="{{ __('layout.a11y.close') }}" @click="showUploadModal = false" class="text-content-dimmed hover:text-content-main"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <form :action="`/users/{{ $user->id }}/salary-payments/${selectedPaymentId}/receipt/upload`" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.show.file_label') }}</label>
                    <input type="file" name="signed_receipt" accept="image/*,.pdf" required class="w-full text-xs text-content-dimmed file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-surface-hover file:text-content-main cursor-pointer">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showUploadModal = false" class="px-4 py-2 bg-surface-hover text-content-dimmed hover:text-content-main rounded-xl text-xs font-bold transition">{{ __('users.create.cancel') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-xl {{ $theme['btn'] }} text-xs font-bold transition shadow-lg">{{ __('users.show.save_receipt') }}</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
