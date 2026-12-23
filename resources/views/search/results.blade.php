@extends('layouts.app')

@section('title', __('search.page_title'))
@section('page-title', __('search.page_heading'))

@php
    $theme = tenant_theme();
@endphp

@section('content')
<div class="space-y-6">

    <!-- Caixa de Pesquisa Principal -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
        <form method="GET" action="{{ route('search.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
            <div class="md:col-span-8 relative">
                <span class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-500 text-sm">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" 
                       name="q" 
                       value="{{ $query ?? '' }}"
                       placeholder="{{ __('search.placeholder') }}"
                       class="w-full pl-11 pr-4 py-3 bg-slate-950 border border-slate-800 rounded-2xl text-white text-sm focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition"
                       autofocus>
            </div>

            <div class="md:col-span-3">
                <select name="type" class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-2xl text-white text-xs focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition">
                    <option value="all" {{ ($type ?? 'all') === 'all' ? 'selected' : '' }}>{{ __('search.module_all') }}</option>
                    <option value="products" {{ ($type ?? '') === 'products' ? 'selected' : '' }}>{{ __('search.module_products') }}</option>
                    @if(userCan('view_sales'))
                        <option value="sales" {{ ($type ?? '') === 'sales' ? 'selected' : '' }}>{{ __('search.module_sales') }}</option>
                    @endif
                    @if(userCanAny(['view_orders', 'create_orders']))
                        <option value="orders" {{ ($type ?? '') === 'orders' ? 'selected' : '' }}>{{ __('search.module_orders') }}</option>
                    @endif
                    @if(userCan('manage_users'))
                        <option value="users" {{ ($type ?? '') === 'users' ? 'selected' : '' }}>{{ __('search.module_users') }}</option>
                    @endif
                </select>
            </div>

            <div class="md:col-span-1">
                <button aria-label="{{ __('layout.a11y.search') }}" type="submit" class="w-full py-3 rounded-2xl {{ $theme['btn'] }} text-sm hover:scale-105 active:scale-95 transition flex items-center justify-center">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </div>
        </form>
    </div>

    @if(empty($query))
        <!-- Estado Inicial Sem Termos -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-12 text-center shadow-xl backdrop-blur-xl">
            <div class="w-16 h-16 rounded-3xl bg-slate-800 border border-slate-700 flex items-center justify-center mx-auto mb-4 text-slate-500 text-2xl">
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
            <h3 class="text-base font-black font-heading text-white mb-2">{{ __('search.empty_query_title') }}</h3>
            <p class="text-xs text-slate-400 max-w-md mx-auto mb-6">
                {{ __('search.empty_query_desc') }}
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 max-w-2xl mx-auto text-left">
                <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800">
                    <div class="flex items-center space-x-2 text-emerald-400 font-bold text-xs mb-1">
                        <i class="fa-solid fa-box"></i>
                        <span>{{ __('search.card_products') }}</span>
                    </div>
                    <p class="text-[11px] text-slate-400">{{ __('search.card_products_desc') }}</p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800">
                    <div class="flex items-center space-x-2 text-blue-400 font-bold text-xs mb-1">
                        <i class="fa-solid fa-receipt"></i>
                        <span>{{ __('search.card_sales') }}</span>
                    </div>
                    <p class="text-[11px] text-slate-400">{{ __('search.card_sales_desc') }}</p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800">
                    <div class="flex items-center space-x-2 text-indigo-400 font-bold text-xs mb-1">
                        <i class="fa-solid fa-clipboard-list"></i>
                        <span>{{ __('search.card_orders') }}</span>
                    </div>
                    <p class="text-[11px] text-slate-400">{{ __('search.card_orders_desc') }}</p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800">
                    <div class="flex items-center space-x-2 text-amber-400 font-bold text-xs mb-1">
                        <i class="fa-solid fa-users"></i>
                        <span>{{ __('search.card_users') }}</span>
                    </div>
                    <p class="text-[11px] text-slate-400">{{ __('search.card_users_desc') }}</p>
                </div>
            </div>
        </div>
    @elseif(($totalResults ?? 0) === 0)
        <!-- Nenhum Resultado Encontrado -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-12 text-center shadow-xl backdrop-blur-xl">
            <div class="w-16 h-16 rounded-3xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-center mx-auto mb-4 text-rose-400 text-2xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h3 class="text-base font-black font-heading text-white mb-2">{{ __('search.no_results_title') }}</h3>
            <p class="text-xs text-slate-400 max-w-md mx-auto">
                {!! __('search.no_results_desc_html', ['query' => e($query)]) !!}
            </p>
        </div>
    @else
        <!-- Resultados Listados -->
        <div class="flex items-center justify-between px-2">
            <div class="text-xs font-bold text-slate-400">
                {!! __('search.results_found_html', ['count' => $totalResults, 'query' => e($query)]) !!}
            </div>
        </div>

        @foreach($results as $resType => $items)
            @if(count($items) > 0)
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <div class="flex items-center space-x-2 font-black text-sm text-white">
                            @switch($resType)
                                @case('products')
                                    <i class="fa-solid fa-box text-emerald-400"></i>
                                    <span>{{ __('search.group_products') }}</span>
                                    @break
                                @case('sales')
                                    <i class="fa-solid fa-receipt text-blue-400"></i>
                                    <span>{{ __('search.group_sales') }}</span>
                                    @break
                                @case('orders')
                                    <i class="fa-solid fa-clipboard-list text-indigo-400"></i>
                                    <span>{{ __('search.group_orders') }}</span>
                                    @break
                                @case('users')
                                    <i class="fa-solid fa-users text-amber-400"></i>
                                    <span>{{ __('search.group_users') }}</span>
                                    @break
                            @endswitch
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700">
                            {{ __('search.records_count', ['count' => count($items)]) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach($items as $item)
                            <a href="{{ $item['url'] }}" class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800/80 hover:border-slate-700 hover:bg-slate-800/40 transition flex items-center justify-between group">
                                <div class="flex items-center space-x-3 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center text-slate-300 group-hover:scale-105 transition shrink-0">
                                        <i class="{{ $item['icon'] ?? 'fa-solid fa-circle-dot' }}"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-white truncate">{{ $item['title'] }}</div>
                                        @if(isset($item['subtitle']))
                                            <div class="text-[11px] text-slate-400 truncate">{{ $item['subtitle'] }}</div>
                                        @endif
                                        @if(isset($item['description']))
                                            <div class="text-[10px] text-slate-500 truncate">{{ $item['description'] }}</div>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center space-x-3 shrink-0 pl-3">
                                    @if(isset($item['price']))
                                        <span class="text-xs font-mono font-black text-emerald-400">
                                            {{ number_format($item['price'], 2, ',', '.') }} MT
                                        </span>
                                    @endif
                                    <i class="fa-solid fa-chevron-right text-slate-600 text-xs group-hover:text-white transition"></i>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    @endif

</div>
@endsection
