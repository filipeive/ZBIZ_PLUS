@extends('layouts.app')

@section('title', 'CMS Página Inicial')
@section('page-title', 'CMS da Página Inicial')

@php
    $activeSection = $sections[$activeKey];
    $c = $activeSection['content'];
    $icons = [
        'seo' => 'fa-magnifying-glass-chart',
        'topbar' => 'fa-window-maximize',
        'header' => 'fa-compass',
        'hero' => 'fa-star',
        'hero_receipts' => 'fa-receipt',
        'indicators' => 'fa-gauge-high',
        'features' => 'fa-cubes',
        'segments' => 'fa-layer-group',
        'mobile_app' => 'fa-mobile-screen-button',
        'plans' => 'fa-tags',
        'trial_cta' => 'fa-rocket',
        'faq' => 'fa-circle-question',
        'footer' => 'fa-shoe-prints',
    ];
@endphp

@section('content')
<div class="space-y-6">
    <!-- Top Header Card -->
    <div class="bg-surface-card border border-border-default rounded-3xl p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-wand-magic-sparkles text-xl"></i>
            </div>
            <div>
                <h2 class="text-base sm:text-lg font-black font-heading text-content-main">Editor da Página Inicial (Welcome)</h2>
                <p class="text-xs text-content-dimmed mt-0.5">Personalize todos os textos, preços, segmentos, perguntas frequentes e links visíveis na página pública.</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url('/') }}" target="_blank" rel="noopener noreferrer"
               class="px-4 py-2 rounded-xl bg-surface-base hover:bg-surface-hover text-content-main border border-border-default text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-arrow-up-right-from-square text-emerald-600 dark:text-emerald-400"></i>
                <span>Ver Página Inicial</span>
            </a>

            <form method="POST" action="{{ route('owner.cms.reset-all') }}"
                  onsubmit="return confirm('Tem a certeza que deseja restaurar TODAS as secções da página inicial para os textos originais?');">
                @csrf
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 border border-rose-500/30 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-rotate-left"></i>
                    <span>Restaurar Tudo ao Padrão</span>
                </button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-xs text-emerald-700 dark:text-emerald-400 font-semibold flex items-center gap-2.5">
            <i class="fa-solid fa-circle-check text-base"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-2xl border border-rose-500/30 bg-rose-500/10 p-4 text-xs text-rose-700 dark:text-rose-400 space-y-1">
            <div class="font-bold flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Corrija os erros abaixo:</span>
            </div>
            @foreach($errors->all() as $error)
                <div class="pl-5">• {{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Section Sidebar -->
        <aside class="lg:col-span-4 xl:col-span-3 bg-surface-card border border-border-default rounded-3xl p-4 shadow-sm space-y-1.5">
            <div class="px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-content-dimmed">
                Secções da Página ({{ count($sections) }})
            </div>
            @foreach($sections as $key => $sec)
                <a href="{{ route('owner.cms.index', ['section' => $key]) }}"
                   class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-2xl text-xs transition {{ $activeKey === $key ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 font-bold border border-emerald-500/30' : 'text-content-dimmed hover:bg-surface-base hover:text-content-main border border-transparent' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <i class="fa-solid {{ $icons[$key] ?? 'fa-puzzle-piece' }} w-4 text-center flex-shrink-0"></i>
                        <span class="truncate">{{ $sec['sort_order'] }}. {{ $sec['title'] }}</span>
                    </span>
                    <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $sec['is_visible'] ? 'bg-emerald-400' : 'bg-slate-500' }}"
                          title="{{ $sec['is_visible'] ? 'Visível na página' : 'Oculta na página' }}"></span>
                </a>
            @endforeach
        </aside>

        <!-- Active Section Editor -->
        <div class="lg:col-span-8 xl:col-span-9 bg-surface-card border border-border-default rounded-3xl p-6 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-border-default pb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-lg bg-surface-base border border-border-default text-[10px] font-mono text-content-dimmed">
                            {{ $activeKey }}
                        </span>
                        <h3 class="text-base font-black font-heading text-content-main">{{ $activeSection['title'] }}</h3>
                    </div>
                    <p class="text-xs text-content-dimmed mt-1">{{ $activeSection['description'] }}</p>
                    @if($activeSection['updated_at'])
                        <p class="text-[11px] text-content-dimmed mt-1">
                            Última atualização: {{ $activeSection['updated_at']->format('d/m/Y H:i') }}
                            @if($activeSection['editor_name']) · por {{ $activeSection['editor_name'] }} @endif
                        </p>
                    @endif
                </div>

                <form method="POST" action="{{ route('owner.cms.reset', $activeKey) }}"
                      onsubmit="return confirm('Restaurar apenas esta secção para os textos padrão?');">
                    @csrf
                    <button type="submit"
                            class="px-3.5 py-2 rounded-xl bg-surface-base hover:bg-surface-hover text-content-dimmed hover:text-content-main border border-border-default text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Restaurar Esta Secção</span>
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('owner.cms.update', $activeKey) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <!-- Visibility Toggle -->
                <div class="p-4 rounded-2xl bg-surface-base border border-border-default flex items-center justify-between gap-4">
                    <div>
                        <div class="text-xs font-bold text-content-main">Estado de Visibilidade na Página Inicial</div>
                        <div class="text-[11px] text-content-dimmed">Desative se quiser ocultar temporariamente este bloco sem perder os dados.</div>
                    </div>
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="hidden" name="is_visible" value="0">
                        <input type="checkbox" name="is_visible" value="1" {{ $activeSection['is_visible'] ? 'checked' : '' }}
                               class="h-4 w-4 rounded border-border-default text-emerald-500 focus:ring-emerald-500">
                        <span class="text-xs font-bold text-content-main">Visível</span>
                    </label>
                </div>

                @if($activeKey === 'seo')
                    <div class="space-y-4">
                        <label class="block space-y-1.5">
                            <span class="text-[11px] uppercase font-bold text-content-dimmed">Título da Página (&lt;title&gt;)</span>
                            <input type="text" name="content[title]" value="{{ $c['title'] }}" required
                                   class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1.5">
                            <span class="text-[11px] uppercase font-bold text-content-dimmed">Meta Descrição</span>
                            <textarea name="content[meta_description]" rows="3" required
                                      class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">{{ $c['meta_description'] }}</textarea>
                        </label>
                    </div>

                @elseif($activeKey === 'topbar')
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Texto Inicial</span>
                            <input type="text" name="content[location_prefix]" value="{{ $c['location_prefix'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Destaque (País)</span>
                            <input type="text" name="content[location_highlight]" value="{{ $c['location_highlight'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Texto Final</span>
                            <input type="text" name="content[location_suffix]" value="{{ $c['location_suffix'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Rótulo Android</span>
                            <input type="text" name="content[android_label]" value="{{ $c['android_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Rótulo iPhone/iPad</span>
                            <input type="text" name="content[ios_label]" value="{{ $c['ios_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Rótulo WhatsApp</span>
                            <input type="text" name="content[whatsapp_label]" value="{{ $c['whatsapp_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1 md:col-span-3">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">URL WhatsApp</span>
                            <input type="text" name="content[whatsapp_url]" value="{{ $c['whatsapp_url'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs font-mono">
                        </label>
                    </div>

                @elseif($activeKey === 'header')
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Nome da Marca</span>
                            <input type="text" name="content[brand_name]" value="{{ $c['brand_name'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Acento da Marca</span>
                            <input type="text" name="content[brand_accent]" value="{{ $c['brand_accent'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Subtítulo Logo</span>
                            <input type="text" name="content[brand_subtitle]" value="{{ $c['brand_subtitle'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Link Funcionalidades</span>
                            <input type="text" name="content[nav_features]" value="{{ $c['nav_features'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Link Segmentos</span>
                            <input type="text" name="content[nav_segments]" value="{{ $c['nav_segments'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Link Aplicação</span>
                            <input type="text" name="content[nav_app]" value="{{ $c['nav_app'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Etiqueta App</span>
                            <input type="text" name="content[nav_app_badge]" value="{{ $c['nav_app_badge'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Link Planos</span>
                            <input type="text" name="content[nav_plans]" value="{{ $c['nav_plans'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Link Experimente</span>
                            <input type="text" name="content[nav_trial]" value="{{ $c['nav_trial'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Link Perguntas</span>
                            <input type="text" name="content[nav_faq]" value="{{ $c['nav_faq'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Botão Entrar</span>
                            <input type="text" name="content[login_label]" value="{{ $c['login_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Botão Registo</span>
                            <input type="text" name="content[register_label]" value="{{ $c['register_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Botão Autenticado</span>
                            <input type="text" name="content[dashboard_label]" value="{{ $c['dashboard_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                    </div>

                @elseif($activeKey === 'hero')
                    <div class="space-y-4">
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Selo / Etiqueta Superior</span>
                            <input type="text" name="content[badge]" value="{{ $c['badge'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Título Principal (H1)</span>
                            <input type="text" name="content[headline]" value="{{ $c['headline'] }}" required class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Subtítulo</span>
                            <textarea name="content[subheadline]" rows="3" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">{{ $c['subheadline'] }}</textarea>
                        </label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Botão Primário</span>
                                <input type="text" name="content[primary_cta_label]" value="{{ $c['primary_cta_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Botão Secundário</span>
                                <input type="text" name="content[secondary_cta_label]" value="{{ $c['secondary_cta_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                        </div>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Pontos de Garantia (1 por linha)</span>
                            <textarea name="content[checks_text]" rows="3" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">{{ implode("\n", $c['checks'] ?? []) }}</textarea>
                        </label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-border-default">
                            <label class="block space-y-1 md:col-span-2">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Título da Faixa Mobile</span>
                                <input type="text" name="content[mobile_heading]" value="{{ $c['mobile_heading'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Subtítulo Android</span>
                                <input type="text" name="content[android_sub]" value="{{ $c['android_sub'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Título Android</span>
                                <input type="text" name="content[android_label]" value="{{ $c['android_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1 md:col-span-2">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">URL / Caminho do APK</span>
                                <input type="text" name="content[android_url]" value="{{ $c['android_url'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs font-mono">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Subtítulo iPhone/iPad</span>
                                <input type="text" name="content[ios_sub]" value="{{ $c['ios_sub'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Título iPhone/iPad</span>
                                <input type="text" name="content[ios_label]" value="{{ $c['ios_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                        </div>
                    </div>

                @elseif($activeKey === 'hero_receipts')
                    <div class="space-y-6" x-data="{
                        modes: @js([
                            'retail' => $c['retail'],
                            'pharmacy' => $c['pharmacy'],
                            'shift' => $c['shift'],
                        ])
                    }">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Aba 1</span>
                                <input type="text" name="content[tab_retail]" value="{{ $c['tab_retail'] }}" class="w-full px-3 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Aba 2</span>
                                <input type="text" name="content[tab_pharmacy]" value="{{ $c['tab_pharmacy'] }}" class="w-full px-3 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Aba 3</span>
                                <input type="text" name="content[tab_shift]" value="{{ $c['tab_shift'] }}" class="w-full px-3 py-2 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                        </div>

                        @foreach(['retail' => 'Talão 1: Venda Loja', 'pharmacy' => 'Talão 2: Farmácia FEFO', 'shift' => 'Talão 3: Fecho Cego Z'] as $mKey => $mTitle)
                            <div class="p-4 rounded-2xl bg-surface-base border border-border-default space-y-3">
                                <div class="text-xs font-black text-content-main">{{ $mTitle }}</div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <input type="text" name="content[{{ $mKey }}][store_name]" x-model="modes.{{ $mKey }}.store_name" placeholder="Nome estabelecimento" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-content-main text-xs">
                                    <input type="text" name="content[{{ $mKey }}][subtitle]" x-model="modes.{{ $mKey }}.subtitle" placeholder="Subtítulo" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-content-main text-xs">
                                    <input type="text" name="content[{{ $mKey }}][tax_label]" x-model="modes.{{ $mKey }}.tax_label" placeholder="Rótulo imposto" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-content-main text-xs">
                                    <input type="text" name="content[{{ $mKey }}][tax_value]" x-model="modes.{{ $mKey }}.tax_value" placeholder="Valor imposto" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-content-main text-xs">
                                    <input type="text" name="content[{{ $mKey }}][total_label]" x-model="modes.{{ $mKey }}.total_label" placeholder="Rótulo total" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-content-main text-xs">
                                    <input type="text" name="content[{{ $mKey }}][total_value]" x-model="modes.{{ $mKey }}.total_value" placeholder="Valor total" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-content-main text-xs">
                                    <input type="text" name="content[{{ $mKey }}][payment_label]" x-model="modes.{{ $mKey }}.payment_label" placeholder="Rótulo pagamento" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-content-main text-xs">
                                    <input type="text" name="content[{{ $mKey }}][payment_value]" x-model="modes.{{ $mKey }}.payment_value" placeholder="Valor pagamento" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-content-main text-xs">
                                    <input type="text" name="content[{{ $mKey }}][footer_left]" x-model="modes.{{ $mKey }}.footer_left" placeholder="Rodapé esquerda" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-content-main text-xs">
                                    <input type="text" name="content[{{ $mKey }}][footer_right]" x-model="modes.{{ $mKey }}.footer_right" placeholder="Rodapé direita" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-content-main text-xs">
                                </div>

                                <div class="space-y-2 pt-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] uppercase font-bold text-content-dimmed">Linhas do Talão</span>
                                        <button type="button" @click="modes.{{ $mKey }}.items.push({label:'', price:'', meta:''})"
                                                class="px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 text-[11px] font-bold cursor-pointer">+ Adicionar Linha</button>
                                    </div>
                                    <template x-for="(it, idx) in modes.{{ $mKey }}.items" :key="idx">
                                        <div class="grid grid-cols-12 gap-2 items-center">
                                            <input type="text" :name="`content[{{ $mKey }}][items][${idx}][label]`" x-model="it.label" placeholder="Descrição" class="col-span-5 px-2.5 py-1.5 bg-surface-card border border-border-default rounded-lg text-xs text-content-main">
                                            <input type="text" :name="`content[{{ $mKey }}][items][${idx}][price]`" x-model="it.price" placeholder="Valor" class="col-span-3 px-2.5 py-1.5 bg-surface-card border border-border-default rounded-lg text-xs text-content-main">
                                            <input type="text" :name="`content[{{ $mKey }}][items][${idx}][meta]`" x-model="it.meta" placeholder="Sub-nota (opcional)" class="col-span-3 px-2.5 py-1.5 bg-surface-card border border-border-default rounded-lg text-xs text-content-main">
                                            <button type="button" @click="modes.{{ $mKey }}.items.splice(idx, 1)" class="col-span-1 text-rose-600 dark:text-rose-400 hover:text-rose-500 dark:hover:text-rose-300 text-xs cursor-pointer"><i class="fa-solid fa-trash"></i></button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        @endforeach
                    </div>

                @elseif($activeKey === 'indicators')
                    <div class="space-y-3" x-data="{ items: @js($c['items'] ?? []) }">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-content-main">Cartões de Indicadores</span>
                            <button type="button" @click="items.push({value:'', description:'', accent:false})"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20 text-xs font-bold cursor-pointer">+ Adicionar</button>
                        </div>
                        <template x-for="(item, idx) in items" :key="idx">
                            <div class="p-3.5 rounded-2xl bg-surface-base border border-border-default grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                                <input type="text" :name="`content[items][${idx}][value]`" x-model="item.value" placeholder="Ex: 100% Offline" class="md:col-span-3 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main font-bold">
                                <input type="text" :name="`content[items][${idx}][description]`" x-model="item.description" placeholder="Descrição curta" class="md:col-span-6 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                <label class="md:col-span-2 inline-flex items-center gap-1.5 text-xs text-content-dimmed cursor-pointer">
                                    <input type="checkbox" :name="`content[items][${idx}][accent]`" value="1" x-model="item.accent" class="rounded border-border-default text-emerald-500">
                                    <span>Destaque</span>
                                </label>
                                <button type="button" @click="items.splice(idx, 1)" class="md:col-span-1 text-rose-600 dark:text-rose-400 hover:text-rose-500 dark:hover:text-rose-300 text-xs cursor-pointer"><i class="fa-solid fa-trash"></i></button>
                            </div>
                        </template>
                    </div>

                @elseif($activeKey === 'features')
                    <div class="space-y-4" x-data="{ items: @js($c['items'] ?? []) }">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Etiqueta (Eyebrow)</span>
                                <input type="text" name="content[eyebrow]" value="{{ $c['eyebrow'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Título</span>
                                <input type="text" name="content[title]" value="{{ $c['title'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1 md:col-span-2">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Subtítulo</span>
                                <textarea name="content[subtitle]" rows="2" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">{{ $c['subtitle'] }}</textarea>
                            </label>
                        </div>

                        <div class="flex items-center justify-between pt-2">
                            <span class="text-xs font-bold text-content-main">Pilares de Funcionalidades</span>
                            <button type="button" @click="items.push({number: String(items.length + 1).padStart(2, '0'), title:'', description:''})"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20 text-xs font-bold cursor-pointer">+ Adicionar Pilar</button>
                        </div>

                        <template x-for="(item, idx) in items" :key="idx">
                            <div class="p-4 rounded-2xl bg-surface-base border border-border-default space-y-2.5">
                                <div class="flex items-center gap-2">
                                    <input type="text" :name="`content[items][${idx}][number]`" x-model="item.number" placeholder="01" class="w-16 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs font-mono text-content-main">
                                    <input type="text" :name="`content[items][${idx}][title]`" x-model="item.title" placeholder="Título do pilar" class="flex-1 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main font-bold">
                                    <button type="button" @click="items.splice(idx, 1)" class="px-2.5 py-2 text-rose-600 dark:text-rose-400 hover:text-rose-500 dark:hover:text-rose-300 text-xs cursor-pointer"><i class="fa-solid fa-trash"></i></button>
                                </div>
                                <textarea :name="`content[items][${idx}][description]`" x-model="item.description" rows="2" placeholder="Descrição..." class="w-full px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main"></textarea>
                            </div>
                        </template>
                    </div>

                @elseif($activeKey === 'segments')
                    @php
                        $segInit = array_map(fn ($s) => [
                            'key' => $s['key'] ?? '',
                            'tab_label' => $s['tab_label'] ?? '',
                            'badge' => $s['badge'] ?? '',
                            'title' => $s['title'] ?? '',
                            'description' => $s['description'] ?? '',
                            'bullets_text' => implode("\n", $s['bullets'] ?? []),
                        ], $c['items'] ?? []);
                    @endphp
                    <div class="space-y-5" x-data="{ items: @js($segInit) }">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Etiqueta</span>
                                <input type="text" name="content[eyebrow]" value="{{ $c['eyebrow'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Título</span>
                                <input type="text" name="content[title]" value="{{ $c['title'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1 md:col-span-2">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Subtítulo</span>
                                <input type="text" name="content[subtitle]" value="{{ $c['subtitle'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                        </div>

                        <div class="flex items-center justify-between pt-2">
                            <span class="text-xs font-bold text-content-main">Segmentos de Negócio</span>
                            <button type="button" @click="items.push({key:'custom', tab_label:'Novo Ramo', badge:'', title:'', description:'', bullets_text:''})"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20 text-xs font-bold cursor-pointer">+ Adicionar Segmento</button>
                        </div>

                        <template x-for="(seg, idx) in items" :key="idx">
                            <div class="p-4 rounded-2xl bg-surface-base border border-border-default space-y-3">
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center">
                                    <input type="text" :name="`content[items][${idx}][key]`" x-model="seg.key" placeholder="slug (retail)" class="md:col-span-2 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs font-mono text-content-main">
                                    <input type="text" :name="`content[items][${idx}][tab_label]`" x-model="seg.tab_label" placeholder="Rótulo do botão" class="md:col-span-5 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main font-bold">
                                    <input type="text" :name="`content[items][${idx}][badge]`" x-model="seg.badge" placeholder="Badge" class="md:col-span-4 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                    <button type="button" @click="items.splice(idx, 1)" class="md:col-span-1 text-rose-600 dark:text-rose-400 hover:text-rose-500 dark:hover:text-rose-300 text-xs cursor-pointer"><i class="fa-solid fa-trash"></i></button>
                                </div>
                                <input type="text" :name="`content[items][${idx}][title]`" x-model="seg.title" placeholder="Título completo" class="w-full px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main font-bold">
                                <textarea :name="`content[items][${idx}][description]`" x-model="seg.description" rows="2" placeholder="Descrição..." class="w-full px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main"></textarea>
                                <textarea :name="`content[items][${idx}][bullets_text]`" x-model="seg.bullets_text" rows="3" placeholder="Pontos-chave (1 por linha)" class="w-full px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main"></textarea>
                            </div>
                        </template>

                        <div class="p-4 rounded-2xl bg-surface-base border border-border-default space-y-3">
                            <div class="text-xs font-black text-content-main">Cartão Lateral ("Comece hoje")</div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <input type="text" name="content[side_eyebrow]" value="{{ $c['side_eyebrow'] }}" placeholder="Etiqueta" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                <input type="text" name="content[side_title]" value="{{ $c['side_title'] }}" placeholder="Título" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                <textarea name="content[side_description]" rows="2" class="md:col-span-2 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">{{ $c['side_description'] }}</textarea>
                                <input type="text" name="content[side_cta_label]" value="{{ $c['side_cta_label'] }}" placeholder="Texto botão CTA" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                <input type="text" name="content[side_footer_prefix]" value="{{ $c['side_footer_prefix'] }}" placeholder="Prefixo rodapé" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                <input type="text" name="content[side_footer_highlight]" value="{{ $c['side_footer_highlight'] }}" placeholder="Destaque segmentos" class="md:col-span-2 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                <input type="text" name="content[side_whatsapp_label]" value="{{ $c['side_whatsapp_label'] }}" placeholder="Texto WhatsApp" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                <input type="text" name="content[side_whatsapp_url]" value="{{ $c['side_whatsapp_url'] }}" placeholder="URL WhatsApp" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main font-mono">
                            </div>
                        </div>
                    </div>

                @elseif($activeKey === 'mobile_app')
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Etiqueta</span>
                                <input type="text" name="content[eyebrow]" value="{{ $c['eyebrow'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Título</span>
                                <input type="text" name="content[title]" value="{{ $c['title'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1 md:col-span-2">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Parágrafo 1</span>
                                <textarea name="content[paragraph_1]" rows="2" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">{{ $c['paragraph_1'] }}</textarea>
                            </label>
                            <label class="block space-y-1 md:col-span-2">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Parágrafo 2</span>
                                <textarea name="content[paragraph_2]" rows="2" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">{{ $c['paragraph_2'] }}</textarea>
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">Botão APK</span>
                                <input type="text" name="content[android_cta_label]" value="{{ $c['android_cta_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[10px] uppercase font-bold text-content-dimmed">URL / Caminho APK</span>
                                <input type="text" name="content[android_url]" value="{{ $c['android_url'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs font-mono">
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                            <div class="p-4 rounded-2xl bg-surface-base border border-border-default space-y-3">
                                <input type="text" name="content[android_card_title]" value="{{ $c['android_card_title'] }}" class="w-full px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main font-bold">
                                <input type="text" name="content[android_card_badge]" value="{{ $c['android_card_badge'] }}" class="w-full px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                <textarea name="content[android_steps_text]" rows="4" class="w-full px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">{{ implode("\n", $c['android_steps'] ?? []) }}</textarea>
                            </div>
                            <div class="p-4 rounded-2xl bg-surface-base border border-border-default space-y-3">
                                <input type="text" name="content[ios_card_title]" value="{{ $c['ios_card_title'] }}" class="w-full px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main font-bold">
                                <input type="text" name="content[ios_card_badge]" value="{{ $c['ios_card_badge'] }}" class="w-full px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                <textarea name="content[ios_steps_text]" rows="4" class="w-full px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">{{ implode("\n", $c['ios_steps'] ?? []) }}</textarea>
                            </div>
                        </div>
                    </div>

                @elseif($activeKey === 'plans')
                    @php
                        $cardsInit = array_map(fn ($p) => [
                            'slug' => $p['slug'] ?? '',
                            'sector' => $p['sector'] ?? '',
                            'name' => $p['name'] ?? '',
                            'description' => $p['description'] ?? '',
                            'monthly_price' => number_format((float) ($p['monthly_price'] ?? 0), 2, '.', ''),
                            'badge' => $p['badge'] ?? '',
                            'featured' => !empty($p['featured']),
                            'cta_label' => $p['cta_label'] ?? 'Experimente grátis',
                            'features_text' => implode("\n", $p['features'] ?? []),
                        ], $c['cards'] ?? []);
                    @endphp
                    <div class="space-y-6" x-data="{ cards: @js($cardsInit), rows: @js($c['comparison_rows'] ?? []) }">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <input type="text" name="content[eyebrow]" value="{{ $c['eyebrow'] }}" placeholder="Etiqueta" class="px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            <input type="text" name="content[title]" value="{{ $c['title'] }}" placeholder="Título" class="md:col-span-2 px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            <input type="text" name="content[subtitle]" value="{{ $c['subtitle'] }}" placeholder="Subtítulo" class="md:col-span-3 px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            <input type="text" name="content[cycle_monthly_label]" value="{{ $c['cycle_monthly_label'] }}" class="px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            <input type="text" name="content[cycle_semiannual_label]" value="{{ $c['cycle_semiannual_label'] }}" class="px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                            <input type="text" name="content[cycle_annual_label]" value="{{ $c['cycle_annual_label'] }}" class="px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-content-main">Cartões de Planos</span>
                                <button type="button" @click="cards.push({slug:'novo', sector:'', name:'', description:'', monthly_price:0, badge:'', featured:false, cta_label:'Experimente grátis', features_text:''})"
                                        class="px-3 py-1.5 rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20 text-xs font-bold cursor-pointer">+ Adicionar Plano</button>
                            </div>
                            <template x-for="(card, idx) in cards" :key="idx">
                                <div class="p-4 rounded-2xl bg-surface-base border border-border-default space-y-3">
                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center">
                                        <input type="text" :name="`content[cards][${idx}][slug]`" x-model="card.slug" placeholder="slug" class="md:col-span-2 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs font-mono text-content-main">
                                        <input type="text" :name="`content[cards][${idx}][name]`" x-model="card.name" placeholder="Nome plano" class="md:col-span-4 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main font-bold">
                                        <input type="number" step="0.01" min="0" :name="`content[cards][${idx}][monthly_price]`" x-model="card.monthly_price" placeholder="Preço MT (ex: 1250.00)" class="md:col-span-2 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs font-mono text-content-main">
                                        <input type="text" :name="`content[cards][${idx}][badge]`" x-model="card.badge" placeholder="Selo (opcional)" class="md:col-span-3 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                        <button type="button" @click="cards.splice(idx, 1)" class="md:col-span-1 text-rose-600 dark:text-rose-400 hover:text-rose-500 dark:hover:text-rose-300 text-xs cursor-pointer"><i class="fa-solid fa-trash"></i></button>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5 items-center">
                                        <input type="text" :name="`content[cards][${idx}][description]`" x-model="card.description" placeholder="Descrição curta" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                        <input type="text" :name="`content[cards][${idx}][sector]`" x-model="card.sector" placeholder="Setor querystring (opcional)" class="px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                        <div class="flex items-center gap-3">
                                            <input type="text" :name="`content[cards][${idx}][cta_label]`" x-model="card.cta_label" placeholder="CTA" class="flex-1 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main">
                                            <label class="inline-flex items-center gap-1.5 text-xs text-content-dimmed cursor-pointer">
                                                <input type="checkbox" :name="`content[cards][${idx}][featured]`" value="1" x-model="card.featured" class="rounded border-border-default text-emerald-500">
                                                <span>Destaque</span>
                                            </label>
                                        </div>
                                    </div>
                                    <textarea :name="`content[cards][${idx}][features_text]`" x-model="card.features_text" rows="3" placeholder="Funcionalidades (1 por linha)" class="w-full px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main"></textarea>
                                </div>
                            </template>
                        </div>

                        <div class="space-y-3 pt-2 border-t border-border-default">
                            <div class="flex items-center justify-between gap-3">
                                <input type="text" name="content[comparison_title]" value="{{ $c['comparison_title'] }}" class="flex-1 px-3 py-2 bg-surface-base border border-border-default rounded-xl text-xs text-content-main font-bold">
                                <button type="button" @click="rows.push({feature:'', starter:'—', pro:'Sim', pharmacy_plus:'Sim', business:'Sim'})"
                                        class="px-3 py-1.5 rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20 text-xs font-bold cursor-pointer">+ Adicionar Linha</button>
                            </div>
                            <template x-for="(row, idx) in rows" :key="idx">
                                <div class="grid grid-cols-12 gap-2 items-center bg-surface-base p-2.5 rounded-xl border border-border-default">
                                    <input type="text" :name="`content[comparison_rows][${idx}][feature]`" x-model="row.feature" placeholder="Recurso" class="col-span-5 px-2.5 py-1.5 bg-surface-card border border-border-default rounded-lg text-xs text-content-main">
                                    <input type="text" :name="`content[comparison_rows][${idx}][starter]`" x-model="row.starter" placeholder="Starter" class="col-span-1 px-2 py-1.5 bg-surface-card border border-border-default rounded-lg text-xs text-center text-content-main">
                                    <input type="text" :name="`content[comparison_rows][${idx}][pro]`" x-model="row.pro" placeholder="Pro" class="col-span-2 px-2 py-1.5 bg-surface-card border border-border-default rounded-lg text-xs text-center text-content-main">
                                    <input type="text" :name="`content[comparison_rows][${idx}][pharmacy_plus]`" x-model="row.pharmacy_plus" placeholder="Pharm+" class="col-span-1 px-2 py-1.5 bg-surface-card border border-border-default rounded-lg text-xs text-center text-content-main">
                                    <input type="text" :name="`content[comparison_rows][${idx}][business]`" x-model="row.business" placeholder="Bus." class="col-span-2 px-2 py-1.5 bg-surface-card border border-border-default rounded-lg text-xs text-center text-content-main">
                                    <button type="button" @click="rows.splice(idx, 1)" class="col-span-1 text-rose-600 dark:text-rose-400 hover:text-rose-500 dark:hover:text-rose-300 text-xs cursor-pointer"><i class="fa-solid fa-trash"></i></button>
                                </div>
                            </template>
                        </div>
                    </div>

                @elseif($activeKey === 'trial_cta')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Etiqueta</span>
                            <input type="text" name="content[eyebrow]" value="{{ $c['eyebrow'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Título</span>
                            <input type="text" name="content[title]" value="{{ $c['title'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1 md:col-span-2">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Descrição</span>
                            <textarea name="content[description]" rows="3" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">{{ $c['description'] }}</textarea>
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Texto Link WhatsApp</span>
                            <input type="text" name="content[whatsapp_label]" value="{{ $c['whatsapp_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Número WhatsApp (só dígitos)</span>
                            <input type="text" name="content[whatsapp_number]" value="{{ $c['whatsapp_number'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs font-mono">
                        </label>
                        <label class="block space-y-1 md:col-span-2">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Mensagem Pré-Preenchida WhatsApp</span>
                            <input type="text" name="content[whatsapp_message]" value="{{ $c['whatsapp_message'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Rótulo Segmento</span>
                            <input type="text" name="content[sector_label]" value="{{ $c['sector_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Rótulo Plano</span>
                            <input type="text" name="content[plan_label]" value="{{ $c['plan_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1 md:col-span-2">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Botão de Envio</span>
                            <input type="text" name="content[submit_label]" value="{{ $c['submit_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                    </div>

                @elseif($activeKey === 'faq')
                    <div class="space-y-4" x-data="{ items: @js($c['items'] ?? []) }">
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Título da Secção</span>
                            <input type="text" name="content[title]" value="{{ $c['title'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>

                        <div class="flex items-center justify-between pt-2">
                            <span class="text-xs font-bold text-content-main">Perguntas &amp; Respostas</span>
                            <button type="button" @click="items.push({question:'', answer:''})"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20 text-xs font-bold cursor-pointer">+ Adicionar Pergunta</button>
                        </div>

                        <template x-for="(item, idx) in items" :key="idx">
                            <div class="p-4 rounded-2xl bg-surface-base border border-border-default space-y-2.5">
                                <div class="flex items-center gap-2">
                                    <input type="text" :name="`content[items][${idx}][question]`" x-model="item.question" placeholder="Pergunta..." class="flex-1 px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main font-bold">
                                    <button type="button" @click="items.splice(idx, 1)" class="px-2.5 py-2 text-rose-600 dark:text-rose-400 hover:text-rose-500 dark:hover:text-rose-300 text-xs cursor-pointer"><i class="fa-solid fa-trash"></i></button>
                                </div>
                                <textarea :name="`content[items][${idx}][answer]`" x-model="item.answer" rows="2" placeholder="Resposta..." class="w-full px-3 py-2 bg-surface-card border border-border-default rounded-xl text-xs text-content-main"></textarea>
                            </div>
                        </template>
                    </div>

                @elseif($activeKey === 'footer')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Marca</span>
                            <input type="text" name="content[brand_name]" value="{{ $c['brand_name'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Acento</span>
                            <input type="text" name="content[brand_accent]" value="{{ $c['brand_accent'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1 md:col-span-2">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Crédito de Desenvolvimento</span>
                            <input type="text" name="content[developer_credit]" value="{{ $c['developer_credit'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Rótulo APK</span>
                            <input type="text" name="content[apk_label]" value="{{ $c['apk_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">URL / Caminho APK</span>
                            <input type="text" name="content[apk_url]" value="{{ $c['apk_url'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs font-mono">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Rótulo WhatsApp</span>
                            <input type="text" name="content[whatsapp_label]" value="{{ $c['whatsapp_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">URL WhatsApp</span>
                            <input type="text" name="content[whatsapp_url]" value="{{ $c['whatsapp_url'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs font-mono">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">E-mail Exibido</span>
                            <input type="text" name="content[email_label]" value="{{ $c['email_label'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">URL E-mail (mailto:)</span>
                            <input type="text" name="content[email_url]" value="{{ $c['email_url'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs font-mono">
                        </label>
                        <label class="block space-y-1 md:col-span-2">
                            <span class="text-[10px] uppercase font-bold text-content-dimmed">Marca Copyright</span>
                            <input type="text" name="content[copyright_brand]" value="{{ $c['copyright_brand'] }}" class="w-full px-3.5 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs">
                        </label>
                    </div>
                @endif

                <div class="pt-4 border-t border-border-default flex items-center justify-end gap-3">
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/20 transition flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Guardar Secção e Publicar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
