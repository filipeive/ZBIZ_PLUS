@extends('layouts.app')

@section('title', __('categories.index.title'))
@section('page-title', __('categories.index.page_title'))

@php
    $theme = tenant_theme();
    $totalCats = $categories->count();
    $activeCats = $categories->where('is_active', true)->count();
    $inactiveCats = $categories->where('is_active', false)->count();
    $totalProducts = $categories->sum('products_count');

    $availableIcons = [
        // Comidas & Restauração
        'fa-utensils' => __('categories.index.icons.fa-utensils'),
        'fa-burger' => __('categories.index.icons.fa-burger'),
        'fa-pizza-slice' => __('categories.index.icons.fa-pizza-slice'),
        'fa-bowl-food' => __('categories.index.icons.fa-bowl-food'),
        'fa-drumstick-bite' => __('categories.index.icons.fa-drumstick-bite'),
        'fa-fish' => __('categories.index.icons.fa-fish'),
        'fa-bread-slice' => __('categories.index.icons.fa-bread-slice'),
        'fa-ice-cream' => __('categories.index.icons.fa-ice-cream'),
        'fa-cake-candles' => __('categories.index.icons.fa-cake-candles'),
        'fa-carrot' => __('categories.index.icons.fa-carrot'),
        
        // Bebidas & Bar
        'fa-bottle-water' => __('categories.index.icons.fa-bottle-water'),
        'fa-glass-water' => __('categories.index.icons.fa-glass-water'),
        'fa-mug-hot' => __('categories.index.icons.fa-mug-hot'),
        'fa-beer-mug-empty' => __('categories.index.icons.fa-beer-mug-empty'),
        'fa-wine-glass' => __('categories.index.icons.fa-wine-glass'),
        'fa-martini-glass-citrus' => __('categories.index.icons.fa-martini-glass-citrus'),

        // Outros Setores
        'fa-tag' => __('categories.index.icons.fa-tag'),
        'fa-box' => __('categories.index.icons.fa-box'),
        'fa-pills' => __('categories.index.icons.fa-pills'),
        'fa-mobile-screen' => __('categories.index.icons.fa-mobile-screen'),
        'fa-laptop' => __('categories.index.icons.fa-laptop'),
        'fa-shirt' => __('categories.index.icons.fa-shirt'),
        'fa-screwdriver-wrench' => __('categories.index.icons.fa-screwdriver-wrench'),
        'fa-cart-shopping' => __('categories.index.icons.fa-cart-shopping'),
        'fa-scissors' => __('categories.index.icons.fa-scissors'),
        'fa-car' => __('categories.index.icons.fa-car'),
        'fa-store' => __('categories.index.icons.fa-store'),
        'fa-print' => __('categories.index.icons.fa-print'),
    ];
@endphp

@section('content')
<div class="space-y-6" 
     x-data="{ 
         showModal: false, 
         editMode: false, 
         categoryId: null, 
         categoryName: '', 
         categoryDesc: '', 
         categoryIcon: 'fa-tag', 
         categoryActive: true,
         searchFilter: '',
         viewMode: window.innerWidth < 1024 ? 'grid' : (localStorage.getItem('preferredView_categories') || 'table'),
         metricsCollapsed: localStorage.getItem('categories_metrics_collapsed') === 'true',
         toggleMetrics() {
             this.metricsCollapsed = !this.metricsCollapsed;
             localStorage.setItem('categories_metrics_collapsed', this.metricsCollapsed);
         },
         matchesFilter(name, desc) {
             if (!this.searchFilter.trim()) return true;
             const query = this.searchFilter.toLowerCase();
             return (name && name.toLowerCase().includes(query)) || (desc && desc.toLowerCase().includes(query));
         }
     }">
    
    <!-- Page Header D1/D2 -->
    <x-ui.page-header 
        :title="__('categories.index.header')" 
        :subtitle="__('categories.index.subtitle')"
    >
        <x-slot:actions>
            <!-- View Switcher -->
            <div class="inline-flex items-center p-1 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-inner">
                <button type="button"
                        @click="viewMode = 'grid'; localStorage.setItem('preferredView_categories', 'grid')" 
                        :class="viewMode === 'grid' ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" 
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5"
                        :title="__('categories.index.view_grid_title')">
                    <i class="fa-solid fa-border-all text-[11px]"></i>
                    <span class="hidden sm:inline">{{ __('categories.index.view_grid') }}</span>
                </button>
                <button type="button"
                        @click="viewMode = 'table'; localStorage.setItem('preferredView_categories', 'table')" 
                        :class="viewMode === 'table' ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" 
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5"
                        :title="__('categories.index.view_table_title')">
                    <i class="fa-solid fa-list text-[11px]"></i>
                    <span class="hidden sm:inline">{{ __('categories.index.view_table') }}</span>
                </button>
            </div>

            <!-- Botão Nova Categoria -->
            <button type="button" @click="editMode = false; categoryName = ''; categoryDesc = ''; categoryIcon = 'fa-tag'; categoryActive = true; showModal = true" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition flex items-center gap-2 active:scale-95" :title="__('categories.index.new_category_title')"><i class="fa-solid fa-plus"></i> <span class="hidden sm:inline">{{ __('categories.index.new_category') }}</span></button>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Collapsible Metrics Section -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 flex items-center gap-2">
                <i class="fa-solid fa-chart-simple text-emerald-500"></i>
                {{ __('categories.index.indicators') }}
            </span>
            <button type="button"
                    @click="toggleMetrics()"
                    class="text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid text-[10px]" :class="metricsCollapsed ? 'fa-chevron-down' : 'fa-chevron-up'"></i>
                <span x-text="metricsCollapsed ? '{{ __('categories.index.show_metrics') }}' : '{{ __('categories.index.hide_metrics') }}'"></span>
            </button>
        </div>

        <!-- 1-Line Compact Summary Bar (visible when collapsed) -->
        <div x-show="metricsCollapsed"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-3 shadow-sm flex items-center justify-between flex-wrap gap-3 text-xs">
            <div class="flex items-center gap-2">
                <span class="text-slate-500 dark:text-slate-400">{{ __('categories.index.compact_total') }}</span>
                <span class="font-bold font-mono text-slate-800 dark:text-slate-200">{{ $totalCats }}</span>
            </div>
            <div class="h-3 w-px bg-slate-200 dark:bg-slate-800 hidden sm:block"></div>
            <div class="flex items-center gap-2">
                <span class="text-slate-500 dark:text-slate-400">{{ __('categories.index.compact_active') }}</span>
                <span class="font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ $activeCats }}</span>
            </div>
            <div class="h-3 w-px bg-slate-200 dark:bg-slate-800 hidden sm:block"></div>
            <div class="flex items-center gap-2">
                <span class="text-slate-500 dark:text-slate-400">{{ __('categories.index.compact_inactive') }}</span>
                <span class="font-bold font-mono text-amber-600 dark:text-amber-400">{{ $inactiveCats }}</span>
            </div>
            <div class="h-3 w-px bg-slate-200 dark:bg-slate-800 hidden sm:block"></div>
            <div class="flex items-center gap-2">
                <span class="text-slate-500 dark:text-slate-400">{{ __('categories.index.compact_products') }}</span>
                <span class="font-bold font-mono text-teal-600 dark:text-teal-400">{{ $totalProducts }}</span>
            </div>
        </div>

        <!-- Expanded 4 KPI Cards -->
        <div x-show="!metricsCollapsed"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <x-ui.stat-card 
                :label="__('categories.index.stat_total')" 
                value="{{ $totalCats }}"
                icon="fa-solid fa-tags"
                color="sky"
                :description="__('categories.index.stat_total_desc')"
            />

            <x-ui.stat-card 
                :label="__('categories.index.stat_active')" 
                value="{{ $activeCats }}"
                icon="fa-solid fa-circle-check"
                color="emerald"
                :description="__('categories.index.stat_active_desc')"
            />

            <x-ui.stat-card 
                :label="__('categories.index.stat_inactive')" 
                value="{{ $inactiveCats }}"
                icon="fa-solid fa-eye-slash"
                color="amber"
                :description="__('categories.index.stat_inactive_desc')"
            />

            <x-ui.stat-card 
                :label="__('categories.index.stat_products')" 
                value="{{ $totalProducts }}"
                icon="fa-solid fa-boxes-stacked"
                color="teal"
                :description="__('categories.index.stat_products_desc')"
            />
        </div>
    </div>

    <!-- Search Bar -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <div class="relative w-full max-w-md">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 text-xs">
                <i class="fa-solid fa-magnifying-glass"></i>
            </span>
            <input type="text" 
                   x-model="searchFilter" 
                   placeholder="{{ __('categories.index.search_ph') }}"
                   class="w-full pl-9 pr-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-xs text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:ring-2 focus:ring-emerald-500 outline-none transition">
        </div>
    </div>

    <!-- Categories Grid / Cards -->
    <div x-show="viewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6">
        @forelse($categories as $category)
            <div x-show="matchesFilter('{{ addslashes($category->name) }}', '{{ addslashes($category->description ?? '') }}')"
                 class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 shadow-sm hover:shadow-md hover:border-slate-300 dark:hover:border-slate-700 transition flex flex-col justify-between group relative">
                <div>
                    <!-- Card Top -->
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-sm font-bold shadow-sm">
                            <i class="fa-solid {{ $category->icon ?? 'fa-tag' }}"></i>
                        </div>
                        <x-ui.badge variant="{{ $category->is_active ? 'success' : 'neutral' }}" size="sm">
                            {{ $category->is_active ? __('categories.index.badge_active') : __('categories.index.badge_inactive') }}
                        </x-ui.badge>
                    </div>

                    <!-- Category Name -->
                    <h3 class="text-base font-bold text-slate-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition font-heading">
                        {{ $category->name }}
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-2 leading-relaxed">
                        {{ $category->description ?? __('categories.index.no_description') }}
                    </p>
                </div>

                <!-- Card Bottom -->
                <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between">
                    <span class="text-xs font-mono font-bold text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-slate-950 px-2.5 py-1 rounded-lg border border-slate-200/60 dark:border-slate-800">
                        {{ $category->products_count ?? 0 }} {{ __('categories.index.products_suffix') }}
                    </span>

                    <div class="flex items-center gap-1.5">
                        <button type="button"
                                @click="editMode = true; categoryId = {{ $category->id }}; categoryName = '{{ addslashes($category->name) }}'; categoryDesc = '{{ addslashes($category->description ?? '') }}'; categoryIcon = '{{ $category->icon ?? 'fa-tag' }}'; categoryActive = {{ $category->is_active ? 'true' : 'false' }}; showModal = true"
                                class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center transition" 
                                :title="__('categories.index.edit')">
                            <i class="fa-solid fa-pen-to-square text-xs"></i>
                        </button>
                        
                        <form method="POST" action="{{ route('categories.destroy', $category->id) }}" data-confirm="{{ __('categories.index.delete_confirm') }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" 
                                    class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-500/10 dark:hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 flex items-center justify-center transition" 
                                    :title="__('categories.index.delete')">
                                <i class="fa-solid fa-trash text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <x-ui.empty-state 
                    :title="__('categories.index.empty_title')"
                    :description="__('categories.index.empty_desc_grid')"
                    icon="fa-solid fa-tags"
                >
                    <x-slot:actions>
                        <button type="button"
                                @click="editMode = false; categoryName = ''; categoryDesc = ''; categoryIcon = 'fa-tag'; categoryActive = true; showModal = true"
                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs rounded-xl transition">
                            {{ __('categories.index.empty_cta') }}
                        </button>
                    </x-slot:actions>
                </x-ui.empty-state>
            </div>
        @endforelse
    </div>

    <!-- Categories Table (Desktop) -->
    <div x-show="viewMode === 'table'" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <x-ui.table wrapperClass="border-0 rounded-none">
                <thead>
                    <tr class="bg-slate-50/80 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] tracking-wider font-bold">
                        <th class="py-3.5 px-4">{{ __('categories.index.th_category') }}</th>
                        <th class="py-3.5 px-4">{{ __('categories.index.th_description') }}</th>
                        <th class="py-3.5 px-4 text-center">{{ __('categories.index.th_products') }}</th>
                        <th class="py-3.5 px-4 text-center">{{ __('categories.index.th_status') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('categories.index.th_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    @forelse($categories as $category)
                        <tr x-show="matchesFilter('{{ addslashes($category->name) }}', '{{ addslashes($category->description ?? '') }}')"
                            class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                                        <i class="fa-solid {{ $category->icon ?? 'fa-tag' }}"></i>
                                    </div>
                                    <span class="font-bold text-slate-900 dark:text-white text-sm">{{ $category->name }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400 max-w-sm truncate">
                                {{ $category->description ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold font-mono text-slate-700 dark:text-slate-200">
                                {{ $category->products_count ?? 0 }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <x-ui.badge variant="{{ $category->is_active ? 'success' : 'neutral' }}" size="sm">
                                    {{ $category->is_active ? __('categories.index.badge_active') : __('categories.index.badge_inactive') }}
                                </x-ui.badge>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button"
                                            @click="editMode = true; categoryId = {{ $category->id }}; categoryName = '{{ addslashes($category->name) }}'; categoryDesc = '{{ addslashes($category->description ?? '') }}'; categoryIcon = '{{ $category->icon ?? 'fa-tag' }}'; categoryActive = {{ $category->is_active ? 'true' : 'false' }}; showModal = true"
                                            class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center transition" 
                                            :title="__('categories.index.edit')">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </button>
                                    
                                    <form method="POST" action="{{ route('categories.destroy', $category->id) }}" data-confirm="{{ __('categories.index.delete_confirm') }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-500/10 dark:hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 flex items-center justify-center transition" 
                                                :title="__('categories.index.delete')">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8">
                                <x-ui.empty-state 
                                    :title="__('categories.index.empty_title')"
                                    :description="__('categories.index.empty_desc_table')"
                                    icon="fa-solid fa-tags"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>
        </div>
    </div>

    <!-- Modal Criar/Editar Categoria (Pure Tailwind & AlpineJS) -->
    <div x-cloak 
         x-show="showModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm">
        
        <div @click.away="showModal = false" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-7 max-w-md w-full shadow-2xl space-y-4">
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-xs font-bold">
                        <i class="fa-solid fa-tag"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white font-heading" x-text="editMode ? '{{ __('categories.index.modal_edit') }}' : '{{ __('categories.index.modal_new') }}'"></h3>
                </div>
                <button aria-label="{{ __('layout.a11y.close') }}" type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-white transition">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form :action="editMode ? '{{ url('categories') }}/' + categoryId : '{{ route('categories.store') }}'" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="type" value="product">
                <input type="hidden" name="color" value="#10b981">
                <input type="hidden" name="icon" :value="categoryIcon">
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                        {{ __('categories.index.field_name') }}
                    </label>
                    <input type="text" 
                           name="name" 
                           x-model="categoryName" 
                           required 
                           placeholder="{{ __('categories.index.field_name_ph') }}"
                           class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none transition font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                        {{ __('categories.index.field_icon') }}
                    </label>
                    <div class="grid grid-cols-6 gap-2 bg-slate-50 dark:bg-slate-950 p-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 max-h-36 overflow-y-auto">
                        @foreach($availableIcons as $iconClass => $iconLabel)
                            <button type="button" 
                                    @click="categoryIcon = '{{ $iconClass }}'" 
                                    :class="categoryIcon === '{{ $iconClass }}' ? 'bg-emerald-600 text-white shadow-sm ring-2 ring-emerald-500/50' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                                    class="w-9 h-9 rounded-xl flex items-center justify-center text-sm transition" 
                                    title="{{ $iconLabel }}">
                                <i class="fa-solid {{ $iconClass }}"></i>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                        {{ __('categories.index.field_description') }}
                    </label>
                    <textarea name="description" 
                              x-model="categoryDesc" 
                              rows="2" 
                              placeholder="{{ __('categories.index.field_description_ph') }}"
                              class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none transition"></textarea>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input type="checkbox" 
                           name="is_active" 
                           id="catActive" 
                           x-model="categoryActive" 
                           value="1" 
                           class="w-4 h-4 rounded bg-slate-50 dark:bg-slate-950 border-slate-200 dark:border-slate-800 text-emerald-600 focus:ring-emerald-500">
                    <label for="catActive" class="text-xs text-slate-700 dark:text-slate-300 font-semibold cursor-pointer">
                        {{ __('categories.index.field_active') }}
                    </label>
                </div>

                <div class="flex items-center gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" 
                            @click="showModal = false" 
                            class="w-1/3 py-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold rounded-xl text-xs transition">
                        {{ __('categories.index.cancel') }}
                    </button>
                    <button type="submit" 
                            class="w-2/3 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-md shadow-emerald-600/20 active:scale-95 transition">
                        {{ __('categories.index.save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
