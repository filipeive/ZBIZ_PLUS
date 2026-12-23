@extends('layouts.app')

@section('title', __('customers.edit.title', ['name' => $customer->name]))
@section('page-title', __('customers.edit.page_title'))

@php
    $theme = tenant_theme();
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    
    <!-- Page Header D1/D2 -->
    <x-ui.page-header 
        :title="__('customers.edit.heading')" 
        :subtitle="__('customers.edit.subtitle', ['name' => $customer->name, 'id' => $customer->id])"
    >
        <x-slot:actions>
            <a href="{{ route('customers.show', $customer->id) }}" 
               class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 font-bold text-xs transition flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-arrow-left"></i>
                <span>{{ __('customers.edit.back') }}</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Form Card -->
    <x-ui.card>
        <form method="POST" action="{{ route('customers.update', $customer->id) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Section 1: Dados Pessoais / Identificação -->
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-200 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-id-card text-emerald-500"></i>
                    <span>{{ __('customers.form.sec_identity') }}</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Nome Completo -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            {{ __('customers.form.name') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               name="name" 
                               value="{{ old('name', $customer->name) }}" 
                               required 
                               class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none font-medium transition">
                        @error('name') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                    </div>

                    <!-- Telefone -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            {{ __('customers.form.phone') }}
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 text-xs">
                                <i class="fa-solid fa-phone"></i>
                            </span>
                            <input type="text" 
                                   name="phone" 
                                   value="{{ old('phone', $customer->phone) }}" 
                                   placeholder="+258 84 123 4567"
                                   class="w-full pl-9 pr-4 py-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none font-medium font-mono transition">
                        </div>
                        @error('phone') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            {{ __('customers.form.email') }}
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 text-xs">
                                <i class="fa-solid fa-envelope"></i>
                            </span>
                            <input type="email" 
                                   name="email" 
                                   value="{{ old('email', $customer->email) }}" 
                                   placeholder="{{ __('customers.form.email_ph') }}"
                                   class="w-full pl-9 pr-4 py-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none font-medium transition">
                        </div>
                        @error('email') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                    </div>

                    <!-- NUIT -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            {{ __('customers.form.nuit') }}
                        </label>
                        <input type="text" 
                               name="nuit" 
                               value="{{ old('nuit', $customer->nuit) }}" 
                               placeholder="{{ __('customers.form.nuit_ph') }}" 
                               maxlength="15"
                               class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none font-medium font-mono transition">
                        <span class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 block">{{ __('customers.form.nuit_hint') }}</span>
                        @error('nuit') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                    </div>

                    <!-- Tipo & Número de Documento -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                                {{ __('customers.form.doc_type') }}
                            </label>
                            <select name="document_type" 
                                    class="w-full px-3 py-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none transition font-medium">
                                <option value="BI" {{ old('document_type', $customer->document_type) == 'BI' ? 'selected' : '' }}>BI</option>
                                <option value="DIRE" {{ old('document_type', $customer->document_type) == 'DIRE' ? 'selected' : '' }}>DIRE</option>
                                <option value="Passaporte" {{ old('document_type', $customer->document_type) == 'Passaporte' ? 'selected' : '' }}>{{ __('customers.form.doc_passport') }}</option>
                                <option value="NUIT" {{ old('document_type', $customer->document_type) == 'NUIT' ? 'selected' : '' }}>NUIT</option>
                                <option value="Outro" {{ old('document_type', $customer->document_type) == 'Outro' ? 'selected' : '' }}>{{ __('customers.form.doc_other') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                                {{ __('customers.form.doc_number') }}
                            </label>
                            <input type="text" 
                                   name="document_number" 
                                   value="{{ old('document_number', $customer->document_number) }}" 
                                   placeholder="{{ __('customers.form.doc_number_ph') }}"
                                   class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none font-medium transition">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 2: Política de Crédito & Estado -->
            <div class="pt-6 border-t border-slate-100 dark:border-slate-800">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-200 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-credit-card text-amber-500"></i>
                    <span>{{ __('customers.form.sec_credit') }}</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-center">
                    <!-- Limite de Crédito -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            {{ __('customers.form.credit_limit') }}
                        </label>
                        <div class="relative">
                            <input type="number" 
                                   step="0.01" 
                                   min="0" 
                                   name="credit_limit" 
                                   value="{{ old('credit_limit', $customer->credit_limit) }}" 
                                   placeholder="0.00"
                                   class="w-full pl-4 pr-12 py-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none font-medium font-mono transition">
                            <span class="absolute inset-y-0 right-0 pr-4 flex items-center text-xs font-bold text-slate-400">MT</span>
                        </div>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 block">
                            {{ __('customers.edit.current_debt_prefix') }} 
                            <strong class="{{ $customer->current_debt > 0 ? 'text-rose-500' : 'text-slate-700 dark:text-slate-300' }}">
                                {{ number_format($customer->current_debt, 2, ',', '.') }} MT
                            </strong>
                        </span>
                        @error('credit_limit') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                    </div>

                    <!-- Estado Ativo (Toggle Switch) -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200 block">{{ __('customers.form.is_active') }}</span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 block mt-0.5">{{ __('customers.form.is_active_hint') }}</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" class="sr-only peer" {{ old('is_active', $customer->is_active) ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Section 3: Localização & Notas -->
            <div class="pt-6 border-t border-slate-100 dark:border-slate-800">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-200 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-map-location-dot text-sky-500"></i>
                    <span>{{ __('customers.form.sec_location') }}</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Morada / Endereço -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            {{ __('customers.form.address') }}
                        </label>
                        <input type="text" 
                               name="address" 
                               value="{{ old('address', $customer->address) }}" 
                               placeholder="{{ __('customers.form.address_ph') }}"
                               class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none font-medium transition">
                        @error('address') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                    </div>

                    <!-- Observações -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            {{ __('customers.form.notes') }}
                        </label>
                        <textarea name="notes" 
                                  rows="3" 
                                  placeholder="{{ __('customers.form.notes_ph') }}"
                                  class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none font-medium transition">{{ old('notes', $customer->notes) }}</textarea>
                        @error('notes') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="pt-6 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                <a href="{{ route('customers.show', $customer->id) }}" 
                   class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs rounded-xl transition">
                    {{ __('customers.form.cancel') }}
                </a>
                <button type="submit" 
                        class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl shadow-md shadow-emerald-600/20 transition flex items-center gap-2 active:scale-95">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>{{ __('customers.edit.update') }}</span>
                </button>
            </div>
        </form>
    </x-ui.card>

</div>
@endsection
