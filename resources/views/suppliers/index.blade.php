@extends('layouts.app')

@section('title', __('suppliers.index.title'))
@section('page-title', __('suppliers.index.page_title'))

@php
    $theme = tenant_theme();
    $inactiveSuppliers = max(0, $totalSuppliers - $activeSuppliers);
    $totalSuppliedProducts = $suppliers->sum('products_count');
@endphp

@section('content')
<div class="space-y-6" 
     x-data="{ 
         viewMode: window.innerWidth < 1024 ? 'grid' : (localStorage.getItem('supplierViewMode') || 'table'),
         metricsCollapsed: localStorage.getItem('suppliers_metrics_collapsed') === 'true',
         toggleMetrics() {
             this.metricsCollapsed = !this.metricsCollapsed;
             localStorage.setItem('suppliers_metrics_collapsed', this.metricsCollapsed);
         }
     }">
    
    <!-- Page Header D1/D2 -->
    <x-ui.page-header 
        :title="__('suppliers.index.header')" 
        :subtitle="__('suppliers.index.subtitle')"
    >
        <x-slot:actions>
            <!-- View Switcher -->
            <div class="inline-flex items-center p-1 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-inner">
                <button type="button"
                        @click="viewMode = 'grid'; localStorage.setItem('supplierViewMode', 'grid')" 
                        :class="viewMode === 'grid' ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" 
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5"
                        :title="__('suppliers.index.view_grid_title')">
                    <i class="fa-solid fa-border-all text-[11px]"></i>
                    <span class="hidden sm:inline">{{ __('suppliers.index.view_grid') }}</span>
                </button>
                <button type="button"
                        @click="viewMode = 'table'; localStorage.setItem('supplierViewMode', 'table')" 
                        :class="viewMode === 'table' ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" 
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5"
                        :title="__('suppliers.index.view_table_title')">
                    <i class="fa-solid fa-list text-[11px]"></i>
                    <span class="hidden sm:inline">{{ __('suppliers.index.view_table') }}</span>
                </button>
            </div>

            <a href="{{ route('suppliers.create') }}" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition flex items-center gap-2 active:scale-95" :title="__('suppliers.index.new_supplier_title')"><i class="fa-solid fa-truck"></i> <span class="hidden sm:inline">{{ __('suppliers.index.new_supplier') }}</span></a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Collapsible Metrics Section -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 flex items-center gap-2">
                <i class="fa-solid fa-chart-simple text-indigo-500"></i>
                {{ __('suppliers.index.indicators') }}
            </span>
            <button type="button"
                    @click="toggleMetrics()"
                    class="text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid text-[10px]" :class="metricsCollapsed ? 'fa-chevron-down' : 'fa-chevron-up'"></i>
                <span x-text="metricsCollapsed ? '{{ __('suppliers.index.show_metrics') }}' : '{{ __('suppliers.index.hide_metrics') }}'"></span>
            </button>
        </div>

        <!-- 1-Line Compact Summary Bar (visible when collapsed) -->
        <div x-show="metricsCollapsed"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-3 shadow-sm flex items-center justify-between flex-wrap gap-3 text-xs">
            <div class="flex items-center gap-2">
                <span class="text-slate-500 dark:text-slate-400">{{ __('suppliers.index.compact_total') }}</span>
                <span class="font-bold font-mono text-slate-800 dark:text-slate-200">{{ $totalSuppliers }}</span>
            </div>
            <div class="h-3 w-px bg-slate-200 dark:bg-slate-800 hidden sm:block"></div>
            <div class="flex items-center gap-2">
                <span class="text-slate-500 dark:text-slate-400">{{ __('suppliers.index.compact_active') }}</span>
                <span class="font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ $activeSuppliers }}</span>
            </div>
            <div class="h-3 w-px bg-slate-200 dark:bg-slate-800 hidden sm:block"></div>
            <div class="flex items-center gap-2">
                <span class="text-slate-500 dark:text-slate-400">{{ __('suppliers.index.compact_inactive') }}</span>
                <span class="font-bold font-mono text-amber-600 dark:text-amber-400">{{ $inactiveSuppliers }}</span>
            </div>
            <div class="h-3 w-px bg-slate-200 dark:bg-slate-800 hidden sm:block"></div>
            <div class="flex items-center gap-2">
                <span class="text-slate-500 dark:text-slate-400">{{ __('suppliers.index.compact_products') }}</span>
                <span class="font-bold font-mono text-teal-600 dark:text-teal-400">{{ $totalSuppliedProducts }}</span>
            </div>
        </div>

        <!-- Expanded 4 KPI Cards -->
        <div x-show="!metricsCollapsed"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <x-ui.stat-card 
                :label="__('suppliers.index.stat_total')" 
                value="{{ $totalSuppliers }}"
                icon="fa-solid fa-truck-ramp-box"
                color="sky"
                :description="__('suppliers.index.stat_total_desc')"
            />

            <x-ui.stat-card 
                :label="__('suppliers.index.stat_active')" 
                value="{{ $activeSuppliers }}"
                icon="fa-solid fa-circle-check"
                color="emerald"
                :description="__('suppliers.index.stat_active_desc')"
            />

            <x-ui.stat-card 
                :label="__('suppliers.index.stat_inactive')" 
                value="{{ $inactiveSuppliers }}"
                icon="fa-solid fa-ban"
                color="amber"
                :description="__('suppliers.index.stat_inactive_desc')"
            />

            <x-ui.stat-card 
                :label="__('suppliers.index.stat_products')" 
                value="{{ $totalSuppliedProducts }}"
                icon="fa-solid fa-boxes-stacked"
                color="teal"
                :description="__('suppliers.index.stat_products_desc')"
            />
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
        <form method="GET" action="{{ route('suppliers.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            
            <!-- Search -->
            <div class="lg:col-span-7 relative">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 text-xs">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" 
                       name="search" 
                       value="{{ request('search') }}" 
                       placeholder="{{ __('suppliers.index.search_ph') }}"
                       class="w-full pl-9 pr-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:ring-2 focus:ring-emerald-500 outline-none transition">
            </div>

            <!-- Status Filter -->
            <div class="lg:col-span-3">
                <select name="status" 
                        onchange="this.form.submit()" 
                        class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-xs text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500 outline-none transition">
                    <option value="">{{ __('suppliers.index.filter_all_status') }}</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('suppliers.index.status_active') }}</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('suppliers.index.status_inactive') }}</option>
                </select>
            </div>

            <!-- Submit & Reset -->
            <div class="lg:col-span-2 flex items-center gap-2">
                <button type="submit" 
                        class="flex-1 py-2 px-3 bg-slate-800 hover:bg-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 text-white font-bold text-xs rounded-xl shadow-sm transition flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-filter text-[10px]"></i>
                    <span>{{ __('suppliers.index.filter_submit') }}</span>
                </button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('suppliers.index') }}" 
                       class="p-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white rounded-xl text-xs transition flex items-center justify-center"
                       :title="__('suppliers.index.filter_clear_title')">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Grid View -->
    <div x-show="viewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
        @forelse($suppliers as $supplier)
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 shadow-sm hover:shadow-md hover:border-slate-300 dark:hover:border-slate-700 transition flex flex-col justify-between group relative">
                <div>
                    <!-- Top Card -->
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm border border-indigo-200 dark:border-indigo-800/60 shadow-sm">
                                <i class="fa-solid fa-truck"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-900 dark:text-white text-sm leading-tight group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition font-heading">
                                    {{ $supplier->name }}
                                </h3>
                                <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                    {{ __('suppliers.index.nuit_label') }} {{ $supplier->nuit ?? __('suppliers.index.nd') }}
                                </div>
                            </div>
                        </div>

                        <form action="{{ route('suppliers.toggle-status', $supplier->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit" 
                                    class="w-3 h-3 rounded-full {{ $supplier->is_active ? 'bg-emerald-500 ring-4 ring-emerald-500/20' : 'bg-slate-300 dark:bg-slate-600 ring-4 ring-slate-400/20' }} transition" 
                                    title="{{ $supplier->is_active ? __('suppliers.index.toggle_active') : __('suppliers.index.toggle_inactive') }}"></button>
                        </form>
                    </div>

                    <!-- Contact & Info -->
                    <div class="space-y-1.5 my-3 text-xs text-slate-600 dark:text-slate-300">
                        @if($supplier->contact_person)
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-user text-slate-400 w-4 text-[11px]"></i> 
                                <span>{{ $supplier->contact_person }}</span>
                            </div>
                        @endif
                        <div class="flex items-center gap-2 font-mono">
                            <i class="fa-solid fa-phone text-slate-400 w-4 text-[11px]"></i> 
                            <span>{{ $supplier->phone ?? __('suppliers.index.no_contact') }}</span>
                        </div>
                        @if($supplier->bank_details)
                            <div class="flex items-center gap-2 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                <i class="fa-solid fa-building-columns text-slate-400 w-4 text-[11px]"></i> 
                                <span class="truncate">{{ $supplier->bank_details }}</span>
                            </div>
                        @endif
                    </div>

                    <!-- Products / Expenses Stats -->
                    <div class="grid grid-cols-2 gap-2 p-3 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-100 dark:border-slate-800 text-xs my-3 text-center">
                        <div>
                            <div class="text-[10px] uppercase font-bold text-slate-400">{{ __('suppliers.index.stat_products_label') }}</div>
                            <div class="font-bold font-mono text-slate-800 dark:text-white text-sm mt-0.5">{{ $supplier->products_count }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] uppercase font-bold text-slate-400">{{ __('suppliers.index.stat_expenses_label') }}</div>
                            <div class="font-bold font-mono text-slate-800 dark:text-white text-sm mt-0.5">{{ $supplier->expenses_count }}</div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Actions -->
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between">
                    <form action="{{ route('suppliers.toggle-status', $supplier->id) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" 
                                class="text-xs font-bold {{ $supplier->is_active ? 'text-amber-600 dark:text-amber-400 hover:underline' : 'text-emerald-600 dark:text-emerald-400 hover:underline' }} transition">
                            {{ $supplier->is_active ? __('suppliers.index.disable') : __('suppliers.index.enable') }}
                        </button>
                    </form>

                    <a href="{{ route('suppliers.edit', $supplier->id) }}" 
                       class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs transition flex items-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                        <span>{{ __('suppliers.index.edit') }}</span>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <x-ui.empty-state 
                    :title="__('suppliers.index.empty_grid_title')"
                    :description="__('suppliers.index.empty_grid_desc')"
                    icon="fa-solid fa-truck"
                >
                    <x-slot:actions>
                        <a href="{{ route('suppliers.create') }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs rounded-xl transition">
                            {{ __('suppliers.index.empty_cta') }}
                        </a>
                    </x-slot:actions>
                </x-ui.empty-state>
            </div>
        @endforelse
    </div>

    <!-- Table View -->
    <div x-show="viewMode === 'table'" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <x-ui.table wrapperClass="border-0 rounded-none">
                <thead>
                    <tr class="bg-slate-50/80 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] tracking-wider font-bold">
                        <th class="py-3.5 px-4">{{ __('suppliers.index.th_supplier') }}</th>
                        <th class="py-3.5 px-4">{{ __('suppliers.index.th_contact') }}</th>
                        <th class="py-3.5 px-4">{{ __('suppliers.index.th_bank') }}</th>
                        <th class="py-3.5 px-4 text-center">{{ __('suppliers.index.th_products') }}</th>
                        <th class="py-3.5 px-4 text-center">{{ __('suppliers.index.th_expenses') }}</th>
                        <th class="py-3.5 px-4 text-center">{{ __('suppliers.index.th_status') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('suppliers.index.th_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    @forelse($suppliers as $supplier)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 dark:text-white text-sm">{{ $supplier->name }}</div>
                                @if($supplier->contact_person)
                                    <div class="text-[11px] text-slate-400">
                                        <i class="fa-solid fa-user text-slate-400 mr-1"></i>{{ $supplier->contact_person }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="text-slate-700 dark:text-slate-300 font-mono text-xs">
                                    <i class="fa-solid fa-phone text-slate-400 mr-1 text-[10px]"></i>{{ $supplier->phone ?? __('suppliers.index.nd') }}
                                </div>
                                @if($supplier->nuit)
                                    <div class="text-[10px] text-slate-400 font-mono mt-0.5">{{ __('suppliers.index.nuit_label') }} {{ $supplier->nuit }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400 max-w-xs">
                                <div class="truncate text-xs font-mono">{{ $supplier->bank_details ?? __('suppliers.index.nd') }}</div>
                                @if($supplier->payment_terms)
                                    <div class="text-[10px] text-slate-400 mt-0.5">{{ __('suppliers.index.terms_label') }} {{ $supplier->payment_terms }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono font-bold text-slate-800 dark:text-slate-200">
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs">
                                    {{ $supplier->products_count }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono font-bold text-slate-800 dark:text-slate-200">
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs">
                                    {{ $supplier->expenses_count }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <form action="{{ route('suppliers.toggle-status', $supplier->id) }}" method="POST" class="inline-block">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" 
                                            class="cursor-pointer transition"
                                            :title="__('suppliers.index.toggle_title')">
                                        <x-ui.badge variant="{{ $supplier->is_active ? 'success' : 'neutral' }}" size="sm">
                                            {{ $supplier->is_active ? __('suppliers.index.badge_enabled') : __('suppliers.index.badge_disabled') }}
                                        </x-ui.badge>
                                    </button>
                                </form>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('suppliers.edit', $supplier->id) }}" 
                                       class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center transition" 
                                       :title="__('suppliers.index.edit_supplier')">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8">
                                <x-ui.empty-state 
                                    :title="__('suppliers.index.empty_table_title')"
                                    :description="__('suppliers.index.empty_table_desc')"
                                    icon="fa-solid fa-truck"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>
        </div>
    </div>

    <!-- Pagination -->
    @if($suppliers->hasPages())
        <div class="mt-6 pt-4 border-t border-slate-200 dark:border-slate-800">
            {{ $suppliers->links() }}
        </div>
    @endif

</div>
@endsection
