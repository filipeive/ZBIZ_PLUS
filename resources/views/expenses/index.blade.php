@extends('layouts.app')

@section('title', $pageTitle ?? __('expenses.index.title_fallback'))
@section('page-title', $pageSubtitle ?? __('expenses.index.subtitle_fallback'))

@php
    $theme = tenant_theme();
@endphp

@section('content')
<div class="space-y-6" x-data="{ 
    metricsCollapsed: localStorage.getItem('expenses_metrics_collapsed') === 'true',
    toggleMetrics() {
        this.metricsCollapsed = !this.metricsCollapsed;
        localStorage.setItem('expenses_metrics_collapsed', this.metricsCollapsed);
    },
    showModal: {{ ($errors->any() && old('_form_mode', 'create') === 'create') ? 'true' : 'false' }}, 
    showEditModal: {{ ($errors->any() && old('_form_mode') === 'edit') ? 'true' : 'false' }},
    editAction: @js(old('_edit_action', '')),
    editExpense: {
        id: @js(old('_edit_expense_id', '')),
        description: @js(old('description', '')),
        expense_category_id: @js((string) old('expense_category_id', '')),
        financial_account_id: @js((string) old('financial_account_id', '')),
        amount: @js((string) old('amount', '')),
        expense_date: @js(old('expense_date', date('Y-m-d'))),
        receipt_number: @js((string) old('receipt_number', '')),
        notes: @js((string) old('notes', '')),
        product_id: @js((string) old('product_id', '')),
        quantity: @js((int) old('quantity', 1)),
        receipt_file_url: ''
    },
    editIsStockPurchase: {{ (old('_form_mode') === 'edit' && old('product_id')) ? 'true' : 'false' }},
    openEditModal(data) {
        this.editAction = data.update_url;
        this.editExpense = {
            id: data.id || '',
            description: data.description || '',
            expense_category_id: data.expense_category_id || '',
            financial_account_id: data.financial_account_id || '',
            amount: data.amount || '',
            expense_date: data.expense_date || '{{ date('Y-m-d') }}',
            receipt_number: data.receipt_number || '',
            notes: data.notes || '',
            product_id: data.product_id || '',
            quantity: data.quantity || 1,
            receipt_file_url: data.receipt_file_url || ''
        };
        this.editIsStockPurchase = Boolean(data.product_id);
        if (this.$refs.editReceiptFile) {
            this.$refs.editReceiptFile.value = '';
        }
        this.showEditModal = true;
    },
    showCategoryModal: false,
    newCatName: '',
    newCatDesc: '',
    newCatOperational: true,
    isSavingCat: false,
    catError: '',
    catSuccess: '',
    filterOpen: false,
    viewMode: window.innerWidth < 1024 ? 'grid' : (localStorage.getItem('preferredView_expenses') || 'table'),
    saveCategory() {
        if (!this.newCatName.trim()) {
            this.catError = '{{ __('expenses.index.js_cat_required') }}';
            return;
        }
        this.isSavingCat = true;
        this.catError = '';
        this.catSuccess = '';
        fetch('{{ route('expense-categories.store') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                name: this.newCatName,
                description: this.newCatDesc,
                is_operational: this.newCatOperational ? 1 : 0
            })
        })
        .then(res => res.json().then(data => ({ status: res.status, ok: res.ok, body: data })))
        .then(res => {
            this.isSavingCat = false;
            if (res.ok && res.body.success) {
                const cat = res.body.category;
                const select = this.$refs.categorySelect;
                const opt = new Option(cat.name + (cat.is_operational ? ' {{ __('expenses.index.operational_tag') }}' : ''), cat.id, true, true);
                select.add(opt);
                select.value = cat.id;
                this.catSuccess = '{{ __('expenses.index.js_cat_added') }}';
                setTimeout(() => {
                    this.showCategoryModal = false;
                    this.newCatName = '';
                    this.newCatDesc = '';
                    this.catSuccess = '';
                }, 700);
            } else {
                this.catError = res.body.message || (res.body.errors ? Object.values(res.body.errors)[0][0] : '{{ __('expenses.index.js_cat_error') }}');
            }
        })
        .catch(err => {
            this.isSavingCat = false;
            this.catError = '{{ __('expenses.index.js_cat_comm_error') }}';
        });
    }
}">
    
    <!-- Top Action & Navigation Header -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-lg font-black font-heading text-white flex items-center gap-2">
                    <i class="fa-solid fa-money-bill-wave text-rose-400"></i> {{ $pageTitle ?? __('expenses.index.header_fallback') }}
                </h2>
                @if(isset($pageMode) && $pageMode === 'operational')
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30 uppercase tracking-wide">
                        {{ __('expenses.index.badge_operational') }}
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-400 mt-1">{{ $pageSubtitle ?? __('expenses.index.header_subtitle_fallback') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            <!-- View Switcher -->
            <div class="bg-slate-950 border border-slate-800 rounded-2xl p-1 flex items-center gap-1 shadow-inner">
                <button @click="viewMode = 'grid'; localStorage.setItem('preferredView_expenses', 'grid')" :class="viewMode === 'grid' ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-400 hover:text-white'" class="px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5" :title="__('expenses.index.view_grid_title')">
                    <i class="fa-solid fa-border-all"></i> {{ __('expenses.index.view_grid') }}
                </button>
                <button @click="viewMode = 'table'; localStorage.setItem('preferredView_expenses', 'table')" :class="viewMode === 'table' ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-400 hover:text-white'" class="px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5" :title="__('expenses.index.view_table_title')">
                    <i class="fa-solid fa-list"></i> {{ __('expenses.index.view_table') }}
                </button>
            </div>

            <!-- Botão Filtros -->
            <button @click="filterOpen = !filterOpen" type="button" class="px-3.5 py-2 rounded-2xl bg-slate-800/90 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-bold border border-slate-700/80 transition flex items-center gap-1.5 shadow-sm" :title="__('expenses.index.filters_title')"><i class="fa-solid fa-filter text-slate-400"></i> <span class="hidden sm:inline">{{ __('expenses.index.filters') }}</span></button>

            @if(App\Helpers\PermissionHelper::userCan('manage_expenses') || App\Helpers\PermissionHelper::userCan('manage_categories'))
                <a href="{{ route('expense-categories.index') }}" class="px-3.5 py-2 rounded-2xl bg-slate-800/90 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-bold border border-slate-700/80 transition flex items-center gap-1.5 shadow-sm" :title="__('expenses.index.categories_title')"><i class="fa-solid fa-tags text-indigo-400"></i> <span class="hidden sm:inline">{{ __('expenses.index.categories') }}</span></a>
            @endif

            @if(App\Helpers\PermissionHelper::userCan('create_expenses'))
                <button @click="showModal = true" class="px-4 py-2 rounded-2xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow-md hover:scale-105 active:scale-95 transition flex items-center gap-2" :title="__('expenses.index.new_expense_title')"><i class="fa-solid fa-plus"></i> <span class="hidden sm:inline">{{ __('expenses.index.new_expense') }}</span></button>
            @endif
        </div>
    </div>

    <!-- Collapsible KPI Section -->
    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-400 flex items-center gap-1.5">
                <i class="fa-solid fa-chart-pie text-slate-500"></i> {{ __('expenses.index.metrics_period') }}
            </span>
            <button @click="toggleMetrics()" type="button" class="text-xs font-bold text-slate-400 hover:text-white transition flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-800/80 hover:bg-slate-800 border border-slate-700/60">
                <i class="fa-solid" :class="metricsCollapsed ? 'fa-eye' : 'fa-eye-slash'"></i>
                <span x-text="metricsCollapsed ? '{{ __('expenses.index.show_metrics') }}' : '{{ __('expenses.index.hide_metrics') }}'"></span>
            </button>
        </div>

        <!-- 1-Line Compact Summary Bar (When Collapsed) -->
        <div x-show="metricsCollapsed" x-cloak class="bg-slate-900/90 border border-slate-800 rounded-2xl px-5 py-3 shadow-lg flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('expenses.index.compact_total') }}</span>
                <span class="font-black text-rose-400 font-mono">{{ number_format($totalExpenses ?? 0, 2, ',', '.') }} MT</span>
            </div>
            <div class="hidden sm:block text-slate-700">|</div>
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('expenses.index.compact_avg') }}</span>
                <span class="font-black text-amber-400 font-mono">{{ number_format($averageExpense ?? 0, 2, ',', '.') }} MT</span>
            </div>
            <div class="hidden sm:block text-slate-700">|</div>
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('expenses.index.compact_highest') }}</span>
                <span class="font-black text-purple-400 font-mono">{{ number_format($highestExpense ?? 0, 2, ',', '.') }} MT</span>
            </div>
            <div class="hidden sm:block text-slate-700">|</div>
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('expenses.index.compact_lowest') }}</span>
                <span class="font-black text-emerald-400 font-mono">{{ number_format($lowestExpense ?? 0, 2, ',', '.') }} MT</span>
            </div>
        </div>

        <!-- Full Cards Grid (When Expanded) -->
        <div x-show="!metricsCollapsed" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Despesas -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl relative overflow-hidden group">
                <div class="w-1.5 h-full absolute left-0 top-0 bg-rose-500"></div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">{{ __('expenses.index.stat_total') }}</span>
                    <div class="w-8 h-8 rounded-xl bg-rose-500/10 text-rose-400 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-money-bill-wave"></i>
                    </div>
                </div>
                <div class="text-xl font-black font-heading text-rose-400 font-mono">
                    {{ number_format($totalExpenses ?? 0, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">MT</span>
                </div>
                <span class="text-[10px] text-slate-500 block mt-1">{{ __('expenses.index.stat_total_desc') }}</span>
            </div>

            <!-- Média por Despesa -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl relative overflow-hidden group">
                <div class="w-1.5 h-full absolute left-0 top-0 bg-amber-500"></div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">{{ __('expenses.index.stat_avg') }}</span>
                    <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-chart-line"></i>
                    </div>
                </div>
                <div class="text-xl font-black font-heading text-amber-400 font-mono">
                    {{ number_format($averageExpense ?? 0, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">MT</span>
                </div>
                <span class="text-[10px] text-slate-500 block mt-1">{{ __('expenses.index.stat_avg_desc') }}</span>
            </div>

            <!-- Maior Despesa -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl relative overflow-hidden group">
                <div class="w-1.5 h-full absolute left-0 top-0 bg-purple-500"></div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">{{ __('expenses.index.stat_highest') }}</span>
                    <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-400 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-arrow-up-right-dots"></i>
                    </div>
                </div>
                <div class="text-xl font-black font-heading text-purple-400 font-mono">
                    {{ number_format($highestExpense ?? 0, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">MT</span>
                </div>
                <span class="text-[10px] text-slate-500 block mt-1">{{ __('expenses.index.stat_highest_desc') }}</span>
            </div>

            <!-- Menor Despesa -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl relative overflow-hidden group">
                <div class="w-1.5 h-full absolute left-0 top-0 bg-emerald-500"></div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">{{ __('expenses.index.stat_lowest') }}</span>
                    <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-arrow-down-left-dots"></i>
                    </div>
                </div>
                <div class="text-xl font-black font-heading text-emerald-400 font-mono">
                    {{ number_format($lowestExpense ?? 0, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">MT</span>
                </div>
                <span class="text-[10px] text-slate-500 block mt-1">{{ __('expenses.index.stat_lowest_desc') }}</span>
            </div>
        </div>
    </div>

    <!-- Filter Form Bar -->
    <div x-show="filterOpen" x-transition class="p-4 bg-slate-950 border border-slate-800 rounded-3xl shadow-lg">
        <form method="GET" action="{{ route('expenses.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">{{ __('expenses.index.filter_dates') }}</label>
                <div class="grid grid-cols-2 gap-1.5">
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="px-2.5 py-1.5 bg-slate-900 border border-slate-800 rounded-xl text-xs text-white outline-none focus:ring-1 focus:ring-rose-500">
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="px-2.5 py-1.5 bg-slate-900 border border-slate-800 rounded-xl text-xs text-white outline-none focus:ring-1 focus:ring-rose-500">
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">{{ __('expenses.index.filter_search') }}</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('expenses.index.filter_search_ph') }}" class="w-full px-3 py-1.5 bg-slate-900 border border-slate-800 rounded-xl text-xs text-white outline-none focus:ring-1 focus:ring-rose-500">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="w-full py-2 bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs rounded-xl transition shadow-sm">{{ __('expenses.index.filter_submit') }}</button>
                <a href="{{ route('expenses.index') }}" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">{{ __('expenses.index.filter_clear') }}</a>
            </div>
        </form>
    </div>

    <!-- GRID VIEW CARDS -->
    <div x-show="viewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
        @forelse($expenses as $expense)
            @php
                $expenseDate = $expense->transaction_date ?? $expense->expense_date;
                $formattedDate = $expenseDate ? \Carbon\Carbon::parse($expenseDate)->format('d/m/Y') : '-';
                $categoryName = $expense->category?->name ?? ($expense->reference?->category?->name ?? __('expenses.index.cat_fallback'));
                $receiptNum = $expense->receipt_number ?? ($expense->reference?->receipt_number ?? null);
                $filePath = $expense->receipt_file_path ?: ($expense->receipt_path ?: ($expense->reference?->receipt_file_path ?: $expense->reference?->receipt_path ?? null));
                $fileUrl = $expense->receipt_file_url ?: ($filePath ? asset('storage/' . $filePath) : null);
                
                $expenseModel = ($expense->reference instanceof \App\Models\Expense)
                    ? $expense->reference
                    : ($expense instanceof \App\Models\Expense ? $expense : null);
                $deleteRoute = $expenseModel ? route('expenses.destroy', $expenseModel->id) : null;
                $canEdit = $expenseModel
                    && App\Helpers\PermissionHelper::userCan('edit_expenses')
                    && (auth()->user()?->isAdmin() || (int) $expenseModel->user_id === (int) auth()->id());
                $canDelete = $deleteRoute
                    && App\Helpers\PermissionHelper::userCan('delete_expenses')
                    && (auth()->user()?->isAdmin() || (int) ($expenseModel?->user_id ?? 0) === (int) auth()->id());
                $editPayload = $canEdit ? [
                    'id' => $expenseModel->id,
                    'update_url' => route('expenses.update', $expenseModel->id),
                    'description' => $expenseModel->description,
                    'expense_category_id' => (string) ($expenseModel->expense_category_id ?? ''),
                    'financial_account_id' => (string) ($expenseModel->financial_account_id ?? ''),
                    'amount' => number_format((float) $expenseModel->amount, 2, '.', ''),
                    'expense_date' => optional($expenseModel->expense_date)->format('Y-m-d') ?? date('Y-m-d'),
                    'receipt_number' => (string) ($expenseModel->receipt_number ?? ''),
                    'notes' => (string) ($expenseModel->notes ?? ''),
                    'product_id' => $expenseModel->product_id ? (string) $expenseModel->product_id : '',
                    'quantity' => (int) ($expenseModel->quantity ?? 1),
                    'receipt_file_url' => $fileUrl ?? '',
                ] : null;
            @endphp
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl flex flex-col justify-between hover:border-slate-700 transition group relative overflow-hidden">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-10 h-10 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-400 flex items-center justify-center text-sm font-bold">
                            <i class="fa-solid fa-receipt"></i>
                        </div>
                        
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border border-slate-700 bg-slate-800 text-slate-300 capitalize">
                                {{ $expense->payment_method ?? __('expenses.index.pm_cash') }}
                            </span>
                            <span class="text-[11px] font-mono text-slate-400">{{ $formattedDate }}</span>
                        </div>
                    </div>

                    <h3 class="text-base font-black text-white font-heading">
                        {{ $expense->description }}
                    </h3>
                    <p class="text-xs text-slate-400 mt-1">
                        <i class="fa-solid fa-tag text-slate-500 mr-1"></i> {{ $categoryName }}
                        @if($expense->account)
                            <span class="text-slate-600 mx-1">•</span>
                            <i class="fa-solid fa-wallet text-slate-500 mr-1"></i> {{ $expense->account->name }}
                        @endif
                    </p>

                    @if($receiptNum || $fileUrl)
                        <div class="flex items-center gap-2 mt-2 text-[11px] font-mono text-slate-400">
                            @if($receiptNum)
                                <span>{{ __('expenses.index.doc_label') }} {{ $receiptNum }}</span>
                            @endif
                            @if($fileUrl)
                                <a href="{{ $fileUrl }}" target="_blank" class="inline-flex items-center gap-1 text-emerald-400 hover:text-emerald-300 font-sans font-medium text-[10px] bg-emerald-500/10 px-1.5 py-0.5 rounded border border-emerald-500/20 transition" :title="__('expenses.index.attachment_title')">
                                    <i class="fa-solid fa-paperclip"></i> {{ __('expenses.index.attachment') }}
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="mt-5 pt-4 border-t border-slate-800/80 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] text-slate-500 font-bold block uppercase">{{ __('expenses.index.amount_paid') }}</span>
                        <span class="text-base font-black text-rose-400 font-mono">- {{ number_format($expense->amount, 2, ',', '.') }} MT</span>
                    </div>

                    <div class="inline-flex items-center justify-end gap-1.5">
                        @if($canEdit)
                            <button type="button"
                                    @click='openEditModal(@json($editPayload))'
                                    class="w-8 h-8 rounded-xl bg-slate-800 text-slate-400 hover:text-amber-400 flex items-center justify-center transition cursor-pointer"
                                    :title="__('expenses.index.edit_expense')">
                                <i class="fa-solid fa-pen-to-square text-xs"></i>
                            </button>
                        @endif

                        @if($canDelete)
                            <form method="POST" action="{{ $deleteRoute }}" data-confirm="{{ __('expenses.index.delete_confirm') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-8 h-8 rounded-xl bg-slate-800 text-slate-400 hover:text-rose-400 flex items-center justify-center transition cursor-pointer" :title="__('expenses.index.delete_expense')">
                                    <i class="fa-solid fa-trash text-xs"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center text-slate-500 bg-slate-900/50 border border-dashed border-slate-800 rounded-3xl">
                <i class="fa-solid fa-money-bill-transfer text-4xl mb-3 text-slate-600"></i>
                <p class="text-sm">{{ __('expenses.index.empty_period') }}</p>
            </div>
        @endforelse
    </div>

    <!-- TABLE VIEW -->
    <div x-show="viewMode === 'table'" class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl overflow-hidden space-y-4">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px] tracking-wider">
                        <th class="pb-3">{{ __('expenses.index.th_date') }}</th>
                        <th class="pb-3">{{ __('expenses.index.th_description') }}</th>
                        <th class="pb-3">{{ __('expenses.index.th_category') }}</th>
                        <th class="pb-3">{{ __('expenses.index.th_receipt') }}</th>
                        <th class="pb-3">{{ __('expenses.index.th_method') }}</th>
                        <th class="pb-3">{{ __('expenses.index.th_account') }}</th>
                        <th class="pb-3 text-right">{{ __('expenses.index.th_amount') }}</th>
                        <th class="pb-3 text-right">{{ __('expenses.index.th_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($expenses as $expense)
                        @php
                            $expenseDate = $expense->transaction_date ?? $expense->expense_date;
                            $formattedDate = $expenseDate ? \Carbon\Carbon::parse($expenseDate)->format('d/m/Y') : '-';
                            $categoryName = $expense->category?->name ?? ($expense->reference?->category?->name ?? __('expenses.index.cat_fallback'));
                            $receiptNum = $expense->receipt_number ?? ($expense->reference?->receipt_number ?? '-');
                            $filePath = $expense->receipt_file_path ?: ($expense->receipt_path ?: ($expense->reference?->receipt_file_path ?: $expense->reference?->receipt_path ?? null));
                            $fileUrl = $expense->receipt_file_url ?: ($filePath ? asset('storage/' . $filePath) : null);
                            
                            $expenseModel = ($expense->reference instanceof \App\Models\Expense)
                                ? $expense->reference
                                : ($expense instanceof \App\Models\Expense ? $expense : null);
                            $deleteRoute = $expenseModel ? route('expenses.destroy', $expenseModel->id) : null;
                            $canEdit = $expenseModel
                                && App\Helpers\PermissionHelper::userCan('edit_expenses')
                                && (auth()->user()?->isAdmin() || (int) $expenseModel->user_id === (int) auth()->id());
                            $canDelete = $deleteRoute
                                && App\Helpers\PermissionHelper::userCan('delete_expenses')
                                && (auth()->user()?->isAdmin() || (int) ($expenseModel?->user_id ?? 0) === (int) auth()->id());
                            $editPayload = $canEdit ? [
                                'id' => $expenseModel->id,
                                'update_url' => route('expenses.update', $expenseModel->id),
                                'description' => $expenseModel->description,
                                'expense_category_id' => (string) ($expenseModel->expense_category_id ?? ''),
                                'financial_account_id' => (string) ($expenseModel->financial_account_id ?? ''),
                                'amount' => number_format((float) $expenseModel->amount, 2, '.', ''),
                                'expense_date' => optional($expenseModel->expense_date)->format('Y-m-d') ?? date('Y-m-d'),
                                'receipt_number' => (string) ($expenseModel->receipt_number ?? ''),
                                'notes' => (string) ($expenseModel->notes ?? ''),
                                'product_id' => $expenseModel->product_id ? (string) $expenseModel->product_id : '',
                                'quantity' => (int) ($expenseModel->quantity ?? 1),
                                'receipt_file_url' => $fileUrl ?? '',
                            ] : null;
                            
                            $methodDisplay = match($expense->payment_method) {
                                'cash' => __('expenses.index.pm_cash'),
                                'mpesa' => __('expenses.index.pm_mpesa'),
                                'emola' => __('expenses.index.pm_emola'),
                                'mobile_money' => __('expenses.index.pm_mobile'),
                                'bank_transfer', 'transfer' => __('expenses.index.pm_transfer'),
                                'card' => __('expenses.index.pm_card'),
                                default => ucfirst($expense->payment_method ?? __('expenses.index.pm_cash'))
                            };
                            $dotColor = match($expense->payment_method) {
                                'mpesa' => 'bg-rose-500',
                                'emola' => 'bg-amber-400',
                                'bank_transfer', 'transfer', 'card' => 'bg-blue-400',
                                default => 'bg-emerald-400'
                            };
                        @endphp
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3.5 font-mono text-slate-400 whitespace-nowrap">
                                {{ $formattedDate }}
                            </td>
                            <td class="py-3.5 font-bold text-white">
                                {{ $expense->description }}
                            </td>
                            <td class="py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                    {{ $categoryName }}
                                </span>
                            </td>
                            <td class="py-3.5 font-mono text-slate-400 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span>{{ $receiptNum }}</span>
                                    @if($fileUrl)
                                        <a href="{{ $fileUrl }}" target="_blank" class="p-1 rounded-md bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500/20 transition text-[11px]" :title="__('expenses.index.attachment_title')">
                                            <i class="fa-solid fa-paperclip"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 text-slate-300 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 text-xs">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dotColor }}"></span>
                                    {{ $methodDisplay }}
                                </span>
                            </td>
                            <td class="py-3.5 text-slate-400 whitespace-nowrap">
                                {{ $expense->account?->name ?? __('expenses.index.cash_account_fallback') }}
                            </td>
                            <td class="py-3.5 text-right font-black text-rose-400 font-mono whitespace-nowrap">
                                - {{ number_format($expense->amount, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if($canEdit)
                                        <button type="button"
                                                @click='openEditModal(@json($editPayload))'
                                                class="w-8 h-8 rounded-xl bg-slate-800 text-slate-400 hover:text-amber-400 flex items-center justify-center transition cursor-pointer"
                                                :title="__('expenses.index.edit_expense')">
                                            <i class="fa-solid fa-pen-to-square text-xs"></i>
                                        </button>
                                    @endif
                                    @if($canDelete)
                                        <form method="POST" action="{{ $deleteRoute }}" data-confirm="{{ __('expenses.index.delete_confirm') }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-8 h-8 rounded-xl bg-slate-800 text-slate-400 hover:text-rose-400 flex items-center justify-center transition cursor-pointer" :title="__('expenses.index.delete_expense')">
                                                <i class="fa-solid fa-trash text-xs"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-500">
                                <i class="fa-solid fa-money-bill-transfer text-3xl mb-2 text-slate-600"></i>
                                <p>{{ __('expenses.index.empty_period') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if(method_exists($expenses, 'links'))
        <div class="mt-6 pt-4 border-t border-slate-800">
            {{ $expenses->links() }}
        </div>
    @endif

    <!-- Modal Nova Despesa -->
    <div x-cloak x-show="showModal" 
         class="fixed inset-0 z-50 overflow-y-auto" 
         aria-labelledby="modal-title" 
         role="dialog" 
         aria-modal="true">
        
        <!-- Backdrop -->
        <div x-show="showModal"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-950/80 backdrop-blur-md transition-opacity" 
             @click="showModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div x-show="showModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative transform overflow-hidden rounded-3xl bg-slate-900 border border-slate-800 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-xl p-6 sm:p-7 space-y-4">
                
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center text-sm font-bold">
                            <i class="fa-solid fa-receipt"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-black text-white font-heading">{{ __('expenses.index.modal_new_title') }}</h3>
                            <p class="text-[11px] text-slate-400">{{ __('expenses.index.modal_new_sub') }}</p>
                        </div>
                    </div>
                    <button aria-label="{{ __('layout.a11y.close') }}" type="button" @click="showModal = false" class="w-8 h-8 rounded-xl bg-slate-800/80 text-slate-400 hover:text-white flex items-center justify-center transition">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                @if($errors->any() && old('_form_mode', 'create') === 'create')
                    <div class="p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs">
                        <div class="font-bold flex items-center gap-2 mb-1 text-rose-400">
                            <i class="fa-solid fa-triangle-exclamation"></i> {{ __('expenses.index.errors_heading') }}
                        </div>
                        <ul class="list-disc list-inside space-y-0.5 text-slate-300">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_form_mode" value="create">

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('expenses.index.field_description') }}</label>
                        <input type="text" name="description" value="{{ old('description') }}" required placeholder="{{ __('expenses.index.field_description_ph') }}"
                               class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 focus:ring-rose-500 outline-none placeholder:text-slate-600">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-slate-300">{{ __('expenses.index.field_category') }}</label>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="showCategoryModal = true; catError = ''; catSuccess = ''" class="text-[11px] font-bold text-emerald-400 hover:text-emerald-300 transition flex items-center gap-1">
                                        <i class="fa-solid fa-plus-circle text-xs"></i> {{ __('expenses.index.quick_new') }}
                                    </button>
                                    @if(App\Helpers\PermissionHelper::userCan('manage_expenses') || App\Helpers\PermissionHelper::userCan('manage_categories'))
                                        <span class="text-slate-700">|</span>
                                        <a href="{{ route('expense-categories.index') }}" target="_blank" class="text-[11px] font-medium text-slate-400 hover:text-white transition flex items-center gap-1" :title="__('expenses.index.manage_title')">
                                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> {{ __('expenses.index.manage') }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                            <select name="expense_category_id" x-ref="categorySelect" required
                                    class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 focus:ring-rose-500 outline-none">
                                <option value="" disabled {{ old('expense_category_id') ? '' : 'selected' }}>{{ __('expenses.index.select_category') }}</option>
                                @foreach($categories ?? [] as $cat)
                                    <option value="{{ $cat->id }}" {{ old('expense_category_id') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }} {{ $cat->is_operational ? __('expenses.index.operational_tag') : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-slate-300">{{ __('expenses.index.field_account') }}</label>
                                @if(auth()->user()?->branch)
                                    <span class="text-[10px] text-emerald-400 font-semibold bg-emerald-500/10 px-2 py-0.5 rounded-md border border-emerald-500/20">
                                        <i class="fa-solid fa-store mr-1"></i> {{ auth()->user()->branch->name }}
                                    </span>
                                @endif
                            </div>
                            <select name="financial_account_id" required
                                    class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 focus:ring-rose-500 outline-none">
                                <option value="" disabled {{ old('financial_account_id') ? '' : 'selected' }}>{{ __('expenses.index.select_account') }}</option>
                                @foreach($financialAccounts ?? [] as $acc)
                                    @php
                                        $typeBadge = match($acc->type) {
                                            'cash' => __('expenses.index.pm_cash'),
                                            'bank' => __('expenses.index.acct_bank'),
                                            'mobile_money' => (str_contains(strtolower($acc->slug . ' ' . $acc->name), 'emola') ? __('expenses.index.pm_emola') : (str_contains(strtolower($acc->slug . ' ' . $acc->name), 'mpesa') ? __('expenses.index.pm_mpesa') : __('expenses.index.pm_mobile'))),
                                            default => __('expenses.index.acct_generic')
                                        };
                                    @endphp
                                    <option value="{{ $acc->id }}" {{ old('financial_account_id') == $acc->id ? 'selected' : ($loop->first && !old('financial_account_id') ? 'selected' : '') }}>
                                        {{ $acc->name }} ({{ $typeBadge }}) — {{ __('expenses.index.balance_label') }} {{ number_format($acc->current_balance, 2, ',', '.') }} MT
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('expenses.index.field_amount') }}</label>
                            <div class="relative">
                                <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required placeholder="0.00"
                                       class="w-full pl-3.5 pr-12 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm font-mono font-bold text-rose-400 focus:ring-2 focus:ring-rose-500 outline-none placeholder:text-slate-600">
                                <span class="absolute right-3 top-2.5 text-xs text-slate-500 font-bold">MT</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('expenses.index.field_date') }}</label>
                            <input type="date" name="expense_date" value="{{ old('expense_date', date('Y-m-d')) }}" required
                                   class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 focus:ring-rose-500 outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">
                                <i class="fa-solid fa-file-invoice text-slate-400 mr-1"></i> {{ __('expenses.index.field_receipt') }}
                            </label>
                            <input type="text" name="receipt_number" value="{{ old('receipt_number') }}" placeholder="{{ __('expenses.index.field_receipt_ph') }}"
                                   class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 focus:ring-rose-500 outline-none placeholder:text-slate-600">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">
                                <i class="fa-solid fa-paperclip text-slate-400 mr-1"></i> {{ __('expenses.index.field_file') }}
                            </label>
                            <input type="file" name="receipt_file" accept=".pdf,.jpg,.jpeg,.png"
                                   class="w-full text-xs text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-800 file:text-slate-200 hover:file:bg-slate-700 cursor-pointer bg-slate-950 border border-slate-800 rounded-xl p-1.5 focus:ring-2 focus:ring-rose-500 outline-none">
                            <span class="text-[10px] text-slate-500 mt-0.5 block">{{ __('expenses.index.file_formats') }}</span>
                        </div>
                    </div>

                    <div x-data="{ isStockPurchase: {{ old('product_id') ? 'true' : 'false' }} }" class="rounded-2xl border border-slate-800 bg-slate-950/60 p-3 space-y-2">
                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-300">
                            <input type="checkbox" x-model="isStockPurchase" class="w-4 h-4 rounded bg-slate-900 border-slate-700 text-rose-500 focus:ring-rose-500">
                            <span>{{ __('expenses.index.link_stock') }}</span>
                        </label>
                        <div x-show="isStockPurchase" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-400 mb-1">{{ __('expenses.index.field_product') }}</label>
                                <select name="product_id" class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 focus:ring-rose-500 outline-none">
                                    <option value="">{{ __('expenses.index.select_product') }}</option>
                                    @foreach($products ?? [] as $prod)
                                        <option value="{{ $prod->id }}" {{ old('product_id') == $prod->id ? 'selected' : '' }}>
                                            {{ $prod->name }} ({{ __('expenses.index.current_stock') }} {{ $prod->stock_quantity ?? 0 }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-400 mb-1">{{ __('expenses.index.field_quantity') }}</label>
                                <input type="number" min="1" name="quantity" value="{{ old('quantity', 1) }}" placeholder="1"
                                       class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 focus:ring-rose-500 outline-none font-mono">
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="button" @click="showModal = false" class="w-1/3 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl text-xs transition">{{ __('expenses.index.cancel') }}</button>
                        <button type="submit" class="w-2/3 py-2.5 bg-rose-600 hover:bg-rose-500 text-white font-bold rounded-xl text-xs shadow-md transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-floppy-disk"></i> {{ __('expenses.index.save_expense') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Editar Despesa -->
    <div x-cloak x-show="showEditModal"
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="edit-modal-title"
         role="dialog"
         aria-modal="true">

        <!-- Backdrop -->
        <div x-show="showEditModal"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-950/80 backdrop-blur-md transition-opacity"
             @click="showEditModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div x-show="showEditModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative transform overflow-hidden rounded-3xl bg-slate-900 border border-slate-800 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-xl p-6 sm:p-7 space-y-4">

                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center text-sm font-bold">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </div>
                        <div>
                            <h3 id="edit-modal-title" class="text-base font-black text-white font-heading">
                                {{ __('expenses.index.edit_expense') }} <span x-show="editExpense.id" x-text="'#' + editExpense.id" class="text-amber-400 font-mono"></span>
                            </h3>
                            <p class="text-[11px] text-slate-400">{{ __('expenses.index.edit_modal_sub') }}</p>
                        </div>
                    </div>
                    <button aria-label="{{ __('layout.a11y.close') }}" type="button" @click="showEditModal = false" class="w-8 h-8 rounded-xl bg-slate-800/80 text-slate-400 hover:text-white flex items-center justify-center transition">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                @if($errors->any() && old('_form_mode') === 'edit')
                    <div class="p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs">
                        <div class="font-bold flex items-center gap-2 mb-1 text-rose-400">
                            <i class="fa-solid fa-triangle-exclamation"></i> {{ __('expenses.index.errors_heading') }}
                        </div>
                        <ul class="list-disc list-inside space-y-0.5 text-slate-300">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form :action="editAction" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form_mode" value="edit">
                    <input type="hidden" name="_edit_expense_id" :value="editExpense.id">
                    <input type="hidden" name="_edit_action" :value="editAction">

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('expenses.index.field_description') }}</label>
                        <input type="text" name="description" x-model="editExpense.description" required
                               placeholder="{{ __('expenses.index.field_description_ph') }}"
                               class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 focus:ring-amber-500 outline-none placeholder:text-slate-600">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('expenses.index.field_category') }}</label>
                            <select name="expense_category_id" x-model="editExpense.expense_category_id" required
                                    class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 focus:ring-amber-500 outline-none">
                                <option value="" disabled>{{ __('expenses.index.select_category') }}</option>
                                @foreach($categories ?? [] as $cat)
                                    <option value="{{ $cat->id }}">
                                        {{ $cat->name }} {{ $cat->is_operational ? __('expenses.index.operational_tag') : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('expenses.index.field_account') }}</label>
                            <select name="financial_account_id" x-model="editExpense.financial_account_id" required
                                    class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 focus:ring-amber-500 outline-none">
                                <option value="" disabled>{{ __('expenses.index.select_account') }}</option>
                                @foreach($financialAccounts ?? [] as $acc)
                                    @php
                                        $typeBadge = match($acc->type) {
                                            'cash' => __('expenses.index.pm_cash'),
                                            'bank' => __('expenses.index.acct_bank'),
                                            'mobile_money' => (str_contains(strtolower($acc->slug . ' ' . $acc->name), 'emola') ? __('expenses.index.pm_emola') : (str_contains(strtolower($acc->slug . ' ' . $acc->name), 'mpesa') ? __('expenses.index.pm_mpesa') : __('expenses.index.pm_mobile'))),
                                            default => __('expenses.index.acct_generic')
                                        };
                                    @endphp
                                    <option value="{{ $acc->id }}">
                                        {{ $acc->name }} ({{ $typeBadge }}) — {{ __('expenses.index.balance_label') }} {{ number_format($acc->current_balance, 2, ',', '.') }} MT
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('expenses.index.field_amount') }}</label>
                            <div class="relative">
                                <input type="number" step="0.01" min="0.01" name="amount" x-model="editExpense.amount" required placeholder="0.00"
                                       class="w-full pl-3.5 pr-12 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm font-mono font-bold text-rose-400 focus:ring-2 focus:ring-amber-500 outline-none placeholder:text-slate-600">
                                <span class="absolute right-3 top-2.5 text-xs text-slate-500 font-bold">MT</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('expenses.index.field_date') }}</label>
                            <input type="date" name="expense_date" x-model="editExpense.expense_date" required
                                   class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 focus:ring-amber-500 outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">
                                <i class="fa-solid fa-file-invoice text-slate-400 mr-1"></i> {{ __('expenses.index.field_receipt') }}
                            </label>
                            <input type="text" name="receipt_number" x-model="editExpense.receipt_number" placeholder="{{ __('expenses.index.field_receipt_ph') }}"
                                   class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 focus:ring-amber-500 outline-none placeholder:text-slate-600">
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-slate-300">
                                    <i class="fa-solid fa-paperclip text-slate-400 mr-1"></i> {{ __('expenses.index.field_new_file') }}
                                </label>
                                <a x-show="editExpense.receipt_file_url" :href="editExpense.receipt_file_url" target="_blank"
                                   class="text-[11px] font-bold text-emerald-400 hover:text-emerald-300 flex items-center gap-1">
                                    <i class="fa-solid fa-eye text-[10px]"></i> {{ __('expenses.index.view_current') }}
                                </a>
                            </div>
                            <input type="file" name="receipt_file" x-ref="editReceiptFile" accept=".pdf,.jpg,.jpeg,.png"
                                   class="w-full text-xs text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-800 file:text-slate-200 hover:file:bg-slate-700 cursor-pointer bg-slate-950 border border-slate-800 rounded-xl p-1.5 focus:ring-2 focus:ring-amber-500 outline-none">
                            <span class="text-[10px] text-slate-500 mt-0.5 block">{{ __('expenses.index.file_formats') }}</span>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-800 bg-slate-950/60 p-3 space-y-2">
                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-300">
                            <input type="checkbox" x-model="editIsStockPurchase"
                                   @change="if (!editIsStockPurchase) { editExpense.product_id = ''; editExpense.quantity = 1; }"
                                   class="w-4 h-4 rounded bg-slate-900 border-slate-700 text-amber-500 focus:ring-amber-500">
                            <span>{{ __('expenses.index.link_stock') }}</span>
                        </label>
                        <div x-show="editIsStockPurchase" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-400 mb-1">{{ __('expenses.index.field_product') }}</label>
                                <select name="product_id" x-model="editExpense.product_id"
                                        class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 focus:ring-amber-500 outline-none">
                                    <option value="">{{ __('expenses.index.select_product') }}</option>
                                    @foreach($products ?? [] as $prod)
                                        <option value="{{ $prod->id }}">
                                            {{ $prod->name }} ({{ __('expenses.index.current_stock') }} {{ $prod->stock_quantity ?? 0 }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-400 mb-1">{{ __('expenses.index.field_quantity') }}</label>
                                <input type="number" min="1" name="quantity" x-model="editExpense.quantity" placeholder="1"
                                       class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 focus:ring-amber-500 outline-none font-mono">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('expenses.index.field_notes') }}</label>
                        <textarea name="notes" x-model="editExpense.notes" rows="2" placeholder="{{ __('expenses.index.field_notes_ph') }}"
                                  class="w-full px-3.5 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 focus:ring-amber-500 outline-none placeholder:text-slate-600"></textarea>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="button" @click="showEditModal = false" class="w-1/3 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl text-xs transition cursor-pointer">{{ __('expenses.index.cancel') }}</button>
                        <button type="submit" class="w-2/3 py-2.5 bg-amber-600 hover:bg-amber-500 text-white font-bold rounded-xl text-xs shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-floppy-disk"></i> {{ __('expenses.index.save_changes') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Mini-Modal Criação Rápida de Categoria -->
    <div x-cloak x-show="showCategoryModal" 
         class="fixed inset-0 z-[60] overflow-y-auto" 
         aria-labelledby="category-modal-title" 
         role="dialog" 
         aria-modal="true">
        
        <div x-show="showCategoryModal"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm transition-opacity" 
             @click="showCategoryModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div x-show="showCategoryModal"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="relative transform overflow-hidden rounded-3xl bg-slate-900 border border-slate-700/80 text-left shadow-2xl transition-all w-full max-w-md p-6 space-y-4">
                
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center text-xs font-bold">
                            <i class="fa-solid fa-tag"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-white font-heading">{{ __('expenses.index.cat_modal_title') }}</h3>
                            <p class="text-[11px] text-slate-400">{{ __('expenses.index.cat_modal_sub') }}</p>
                        </div>
                    </div>
                    <button aria-label="{{ __('layout.a11y.close') }}" type="button" @click="showCategoryModal = false" class="w-7 h-7 rounded-lg bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center text-xs transition">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div x-show="catError" class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-400"></i>
                    <span x-text="catError"></span>
                </div>

                <div x-show="catSuccess" class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs flex items-center gap-2">
                    <i class="fa-solid fa-check-circle text-emerald-400"></i>
                    <span x-text="catSuccess"></span>
                </div>

                <div class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('expenses.index.cat_name') }}</label>
                        <input type="text" x-model="newCatName" placeholder="{{ __('expenses.index.cat_name_ph') }}"
                               class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 focus:ring-indigo-500 outline-none placeholder:text-slate-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('expenses.index.cat_desc') }}</label>
                        <input type="text" x-model="newCatDesc" placeholder="{{ __('expenses.index.cat_desc_ph') }}"
                               class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 focus:ring-indigo-500 outline-none placeholder:text-slate-600">
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" id="modal_cat_operational" x-model="newCatOperational"
                               class="rounded bg-slate-950 border-slate-800 text-emerald-500 focus:ring-emerald-500">
                        <label for="modal_cat_operational" class="text-xs text-slate-300 select-none cursor-pointer">
                            {{ __('expenses.index.cat_operational') }} <span class="text-[10px] text-slate-500">{{ __('expenses.index.cat_operational_hint') }}</span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-800">
                    <button type="button" @click="showCategoryModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white text-xs font-bold transition">
                        {{ __('expenses.index.cancel') }}
                    </button>
                    <button type="button" @click="saveCategory()" :disabled="isSavingCat" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition flex items-center gap-2">
                        <span x-show="!isSavingCat"><i class="fa-solid fa-check mr-1"></i> {{ __('expenses.index.save_category') }}</span>
                        <span x-show="isSavingCat"><i class="fa-solid fa-spinner fa-spin mr-1"></i> {{ __('expenses.index.saving') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
