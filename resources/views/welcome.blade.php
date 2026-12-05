@php
  use App\Services\Cms\LandingPageContentService;

  $cms = $cms ?? app(LandingPageContentService::class)->getAllForWelcome();
  $seo = $cms['seo'] ?? [];
  $topbar = $cms['topbar'] ?? [];
  $header = $cms['header'] ?? [];
  $hero = $cms['hero'] ?? [];
  $receipts = $cms['hero_receipts'] ?? [];
  $indicators = $cms['indicators'] ?? [];
  $features = $cms['features'] ?? [];
  $segments = $cms['segments'] ?? [];
  $mobileApp = $cms['mobile_app'] ?? [];
  $plansSection = $cms['plans'] ?? [];
  $trial = $cms['trial_cta'] ?? [];
  $faq = $cms['faq'] ?? [];
  $footer = $cms['footer'] ?? [];
  $firstSegmentKey = $segments['items'][0]['key'] ?? 'retail';
@endphp
<!DOCTYPE html>
<html lang="pt" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="ZBIZ+">
<title>{{ $seo['title'] ?? 'ZBIZ+ | Sistema de gestão' }}</title>
<meta name="description" content="{{ $seo['meta_description'] ?? '' }}">
<link rel="manifest" href="{{ asset('manifest.json') }}">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
  [x-cloak] { display: none !important; }
  body { font-variant-numeric: tabular-nums; }
  details > summary { list-style: none; }
  details > summary::-webkit-details-marker { display: none; }
  :focus-visible {
    outline: 2px solid #166534;
    outline-offset: 2px;
  }
</style>
</head>
<body class="font-sans text-ink bg-white antialiased"
x-data="{
  sector: @js($firstSegmentKey),
  receiptMode: 'retail',
  cycle: 'monthly',
  mobileMenu: false,
  deferredPrompt: null,
  init() {
    window.addEventListener('beforeinstallprompt', e => {
      e.preventDefault();
      this.deferredPrompt = e;
    });
  },
  price(base) {
    const f = this.cycle === 'annual' ? 0.8 : (this.cycle === 'semiannual' ? 0.9 : 1);
    const val = (Math.round(Number(base) * f * 100) / 100).toFixed(2);
    const [intPart, decPart] = val.split('.');
    return intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',' + decPart;
  }
}">

@if(!empty($topbar['is_visible']))
{{-- Barra de topo discreta: Multiplataforma (Computador + Android + iOS) --}}
<div class="bg-surface border-b border-line text-xs text-muted">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 py-2 flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-2">
      <span class="inline-block h-2 w-2 rounded-full bg-brand"></span>
      <span>{{ $topbar['location_prefix'] ?? '' }} <strong class="text-ink font-semibold">{{ $topbar['location_highlight'] ?? '' }}</strong> {{ $topbar['location_suffix'] ?? '' }}</span>
    </div>
    <div class="flex items-center gap-4">
      <a href="#aplicacao" class="inline-flex items-center gap-1.5 font-medium text-ink hover:text-brand transition-colors">
        <svg class="w-3.5 h-3.5 text-brand" viewBox="0 0 24 24" fill="currentColor"><path d="M17.523 15.3414c-.5511 0-.9993-.4486-.9993-.9997s.4483-.9993.9993-.9993c.5511 0 .9993.4483.9993.9993.0001.5511-.4482.9997-.9993.9997m-11.046 0c-.5511 0-.9993-.4486-.9993-.9997s.4482-.9993.9993-.9993c.5511 0 .9993.4483.9993.9993 0 .5511-.4483.9997-.9993.9997m11.4045-6.02l1.9973-3.4592a.416.416 0 00-.1521-.5676.416.416 0 00-.5676.1521l-2.0223 3.503C15.5902 8.2439 13.8533 7.8508 12 7.8508s-3.5902.3931-5.1367 1.0989L4.841 5.4467a.4161.4161 0 00-.5677-.1521.4157.4157 0 00-.1521.5676l1.9973 3.4592C2.6889 11.1867.3432 14.6589 0 18.761h24c-.3435-4.1021-2.6892-7.5743-6.1185-9.4396"/></svg>
        <span>{{ $topbar['android_label'] ?? '' }}</span>
      </a>
      <span class="text-line">|</span>
      <a href="#aplicacao" class="inline-flex items-center gap-1.5 font-medium text-ink hover:text-brand transition-colors">
        <svg class="w-3.5 h-3.5 text-ink" viewBox="0 0 24 24" fill="currentColor"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.33c.64-.78 1.08-1.86.96-2.94-.93.04-2.06.62-2.72 1.4-.58.68-1.1 1.79-.96 2.84 1.04.08 2.08-.52 2.72-1.3"/></svg>
        <span>{{ $topbar['ios_label'] ?? '' }}</span>
      </a>
      <span class="hidden sm:inline text-line">|</span>
      <a href="{{ LandingPageContentService::safeUrl($topbar['whatsapp_url'] ?? 'https://wa.me/258862134230') }}" target="_blank" rel="noopener noreferrer" class="hidden sm:inline font-medium hover:text-brand transition-colors">
        {{ $topbar['whatsapp_label'] ?? '' }}
      </a>
    </div>
  </div>
</div>
@endif

@if(!empty($header['is_visible']))
{{-- Cabeçalho --}}
<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-line">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
    {{-- Logo oficial --}}
    <a href="/" class="group flex items-center gap-2.5 shrink-0 rounded-lg focus-visible:outline-none">
      <span class="relative flex h-9 w-9 items-center justify-center rounded-lg bg-ink shadow-sm ring-1 ring-ink/10 overflow-hidden transition group-hover:ring-brand/40">
        <img src="{{ asset('favicon.png') }}" alt="{{ ($header['brand_name'] ?? 'ZBIZ') . ($header['brand_accent'] ?? '+') }}" class="h-7 w-7 object-contain">
      </span>
      <div class="flex flex-col">
        <span class="text-[1.3rem] font-bold tracking-tight leading-none text-ink">
          {{ $header['brand_name'] ?? 'ZBIZ' }}<span class="text-brand">{{ $header['brand_accent'] ?? '+' }}</span>
        </span>
        <span class="text-[10px] text-muted font-medium tracking-wide mt-0.5 hidden sm:block">{{ $header['brand_subtitle'] ?? 'Gestão & POS' }}</span>
      </div>
    </a>

    <nav class="hidden lg:flex items-center gap-0.5 text-[13.5px] font-medium text-muted whitespace-nowrap" aria-label="Principal">
      <a href="#funcionalidades" class="px-2.5 py-2 rounded-md hover:text-ink hover:bg-surface transition-colors">{{ $header['nav_features'] ?? 'Funcionalidades' }}</a>
      <a href="#segmentos" class="px-2.5 py-2 rounded-md hover:text-ink hover:bg-surface transition-colors">{{ $header['nav_segments'] ?? 'Segmentos' }}</a>
      <a href="#aplicacao" class="px-2.5 py-2 rounded-md hover:text-ink hover:bg-surface transition-colors flex items-center gap-1.5">
        <span>{{ $header['nav_app'] ?? 'Aplicação' }}</span>
        <span class="rounded bg-brand-soft px-1.5 py-0.5 text-[10px] font-semibold text-brand">{{ $header['nav_app_badge'] ?? 'Android & iOS' }}</span>
      </a>
      <a href="#planos" class="px-2.5 py-2 rounded-md hover:text-ink hover:bg-surface transition-colors">{{ $header['nav_plans'] ?? 'Planos e Preços' }}</a>
      <a href="#experimente-gratis" class="px-2.5 py-2 rounded-md hover:text-ink hover:bg-surface transition-colors">{{ $header['nav_trial'] ?? 'Experimente Grátis' }}</a>
      <a href="#perguntas" class="px-2.5 py-2 rounded-md hover:text-ink hover:bg-surface transition-colors">{{ $header['nav_faq'] ?? 'Perguntas' }}</a>
    </nav>

    <div class="flex items-center gap-2 text-sm whitespace-nowrap shrink-0">
      @auth
        <a href="{{ route('dashboard.index') }}"
           class="inline-flex items-center justify-center bg-brand hover:bg-brand-dark text-white font-semibold px-4 py-2 rounded-lg shadow-sm transition-colors">
          {{ $header['dashboard_label'] ?? 'Abrir painel' }}
        </a>
      @else
        <a href="{{ route('login') }}"
           class="inline-flex px-3 py-2 font-medium text-ink hover:text-brand rounded-lg hover:bg-surface transition-colors">
          {{ $header['login_label'] ?? 'Entrar' }}
        </a>
        <a href="{{ route('register') }}"
           class="inline-flex items-center justify-center bg-brand hover:bg-brand-dark text-white font-semibold px-4 py-2 rounded-lg shadow-sm transition-colors">
          {{ $header['register_label'] ?? 'Experimente grátis' }}
        </a>
      @endauth

      {{-- Botão Menu Mobile --}}
      <button type="button" @click="mobileMenu = !mobileMenu" aria-label="Abrir menu"
              class="lg:hidden inline-flex h-9 w-9 items-center justify-center rounded-lg border border-line text-ink hover:bg-surface">
        <svg x-show="!mobileMenu" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        <svg x-cloak x-show="mobileMenu" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>
  </div>

  {{-- Gaveta de Navegação Mobile --}}
  <div x-cloak x-show="mobileMenu" @click.outside="mobileMenu = false"
       class="lg:hidden border-t border-line bg-white px-4 py-4 space-y-1 text-sm">
    <a href="#funcionalidades" @click="mobileMenu = false" class="block px-3 py-2 rounded-lg font-medium text-ink hover:bg-surface">{{ $header['nav_features'] ?? 'Funcionalidades' }}</a>
    <a href="#segmentos" @click="mobileMenu = false" class="block px-3 py-2 rounded-lg font-medium text-ink hover:bg-surface">{{ $header['nav_segments'] ?? 'Segmentos' }}</a>
    <a href="#aplicacao" @click="mobileMenu = false" class="flex items-center justify-between px-3 py-2 rounded-lg font-medium text-brand bg-brand-soft/60">
      <span>{{ $header['nav_app'] ?? 'Aplicação' }} ({{ $header['nav_app_badge'] ?? 'Android & iOS' }})</span>
      <span class="text-xs font-semibold">Instalar →</span>
    </a>
    <a href="#planos" @click="mobileMenu = false" class="block px-3 py-2 rounded-lg font-medium text-ink hover:bg-surface">{{ $header['nav_plans'] ?? 'Planos e Preços' }}</a>
    <a href="#experimente-gratis" @click="mobileMenu = false" class="block px-3 py-2 rounded-lg font-medium text-ink hover:bg-surface">{{ $header['nav_trial'] ?? 'Experimente Grátis' }}</a>
    <a href="#perguntas" @click="mobileMenu = false" class="block px-3 py-2 rounded-lg font-medium text-ink hover:bg-surface">{{ $header['nav_faq'] ?? 'Perguntas' }}</a>
  </div>
</header>
@endif

@if(!empty($hero['is_visible']) || !empty($receipts['is_visible']))
{{-- Hero --}}
<section class="relative overflow-hidden border-b border-line bg-gradient-to-b from-surface/60 via-white to-white">
  <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-brand/5 via-transparent to-transparent pointer-events-none"></div>
  <div class="relative max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-20 lg:py-24 grid lg:grid-cols-12 gap-12 lg:gap-12 items-center">
    @if(!empty($hero['is_visible']))
    <div class="lg:col-span-7">
      @if(!empty($hero['badge']))
      <div class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-3.5 py-1 text-xs font-medium text-muted mb-6 shadow-sm">
        <span class="h-2 w-2 rounded-full bg-brand"></span>
        {{ $hero['badge'] }}
      </div>
      @endif
      <h1 class="text-[2.25rem] sm:text-5xl font-bold tracking-tight leading-[1.12] text-ink">
        {{ $hero['headline'] ?? '' }}
      </h1>
      <p class="mt-5 text-lg text-muted max-w-xl leading-relaxed">
        {{ $hero['subheadline'] ?? '' }}
      </p>

      <div class="mt-8 flex flex-col sm:flex-row gap-3">
        <a href="{{ route('register') }}"
           class="inline-flex items-center justify-center bg-brand hover:bg-brand-dark text-white font-semibold px-6 py-3.5 rounded-xl shadow-sm transition-all hover:shadow-md">
          {{ $hero['primary_cta_label'] ?? 'Experimente grátis agora' }}
        </a>
        <a href="#planos"
           class="inline-flex items-center justify-center border border-line hover:border-ink/30 bg-white text-ink font-semibold px-6 py-3.5 rounded-xl transition-colors">
          {{ $hero['secondary_cta_label'] ?? 'Ver planos e preços' }}
        </a>
      </div>

      @if(!empty($hero['checks']))
      <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs sm:text-sm text-muted">
        @foreach($hero['checks'] as $checkText)
        <span class="inline-flex items-center gap-1.5">
          <svg class="w-4 h-4 text-brand shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
          {{ $checkText }}
        </span>
        @endforeach
      </div>
      @endif

      {{-- Botões diretos da Aplicação Mobile (Android e iOS) sempre visíveis no Hero --}}
      <div class="mt-8 pt-6 border-t border-line">
        <div class="text-xs font-semibold uppercase tracking-wider text-muted mb-3">
          {{ $hero['mobile_heading'] ?? '' }}
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <a href="{{ LandingPageContentService::safeUrl($hero['android_url'] ?? 'downloads/zbiz-plus.apk') }}" download
             class="inline-flex items-center gap-2.5 rounded-xl border border-line bg-white hover:border-brand/50 hover:bg-brand-soft/30 px-4 py-2.5 text-left shadow-sm transition-all">
            <svg class="w-5 h-5 text-brand shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M17.523 15.3414c-.5511 0-.9993-.4486-.9993-.9997s.4483-.9993.9993-.9993c.5511 0 .9993.4483.9993.9993.0001.5511-.4482.9997-.9993.9997m-11.046 0c-.5511 0-.9993-.4486-.9993-.9997s.4482-.9993.9993-.9993c.5511 0 .9993.4483.9993.9993 0 .5511-.4483.9997-.9993.9997m11.4045-6.02l1.9973-3.4592a.416.416 0 00-.1521-.5676.416.416 0 00-.5676.1521l-2.0223 3.503C15.5902 8.2439 13.8533 7.8508 12 7.8508s-3.5902.3931-5.1367 1.0989L4.841 5.4467a.4161.4161 0 00-.5677-.1521.4157.4157 0 00-.1521.5676l1.9973 3.4592C2.6889 11.1867.3432 14.6589 0 18.761h24c-.3435-4.1021-2.6892-7.5743-6.1185-9.4396"/></svg>
            <div>
              <span class="block text-[10px] leading-none text-muted">{{ $hero['android_sub'] ?? 'Descarregar APK' }}</span>
              <span class="block text-xs font-bold text-ink mt-0.5">{{ $hero['android_label'] ?? 'App Android' }}</span>
            </div>
          </a>

          <a href="#aplicacao"
             class="inline-flex items-center gap-2.5 rounded-xl border border-line bg-white hover:border-ink/40 hover:bg-surface px-4 py-2.5 text-left shadow-sm transition-all">
            <svg class="w-5 h-5 text-ink shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.33c.64-.78 1.08-1.86.96-2.94-.93.04-2.06.62-2.72 1.4-.58.68-1.1 1.79-.96 2.84 1.04.08 2.08-.52 2.72-1.3"/></svg>
            <div>
              <span class="block text-[10px] leading-none text-muted">{{ $hero['ios_sub'] ?? 'Instalar no Safari' }}</span>
              <span class="block text-xs font-bold text-ink mt-0.5">{{ $hero['ios_label'] ?? 'iPhone & iPad' }}</span>
            </div>
          </a>

          <button type="button" x-cloak x-show="deferredPrompt"
                  @click="deferredPrompt.prompt(); deferredPrompt = null"
                  class="inline-flex items-center gap-2 rounded-xl border border-brand/30 bg-brand-soft px-4 py-2.5 text-xs font-semibold text-brand transition-colors">
            Instalar no navegador
          </button>
        </div>
      </div>
    </div>
    @endif

    @if(!empty($receipts['is_visible']))
    {{-- Coluna Direita: Talão Interativo --}}
    <div class="lg:col-span-5 flex flex-col items-center lg:items-end">
      <div class="mb-3 inline-flex p-1 rounded-lg bg-surface border border-line text-xs font-medium">
        <button type="button" @click="receiptMode = 'retail'"
                :class="receiptMode === 'retail' ? 'bg-white text-ink shadow-sm font-semibold' : 'text-muted hover:text-ink'"
                class="px-3 py-1.5 rounded-md transition-all">
          {{ $receipts['tab_retail'] ?? 'Venda Loja' }}
        </button>
        <button type="button" @click="receiptMode = 'pharmacy'"
                :class="receiptMode === 'pharmacy' ? 'bg-white text-ink shadow-sm font-semibold' : 'text-muted hover:text-ink'"
                class="px-3 py-1.5 rounded-md transition-all">
          {{ $receipts['tab_pharmacy'] ?? 'Farmácia FEFO' }}
        </button>
        <button type="button" @click="receiptMode = 'shift'"
                :class="receiptMode === 'shift' ? 'bg-white text-ink shadow-sm font-semibold' : 'text-muted hover:text-ink'"
                class="px-3 py-1.5 rounded-md transition-all">
          {{ $receipts['tab_shift'] ?? 'Fecho Cego Z' }}
        </button>
      </div>

      <div class="relative w-full max-w-[330px]">
        <div class="absolute -inset-3 bg-brand/5 rounded-2xl blur-xl"></div>

        @foreach(['retail', 'pharmacy', 'shift'] as $rMode)
          @php $rm = $receipts[$rMode] ?? []; @endphp
          <div @if($rMode !== 'retail') x-cloak @endif x-show="receiptMode === '{{ $rMode }}'" class="relative bg-white border border-line rounded-xl shadow-receipt px-6 py-7 font-mono text-[13px] leading-6" aria-label="Exemplo de talão">
            <div class="text-center">
              <div class="font-semibold tracking-wide text-ink">{{ $rm['store_name'] ?? '' }}</div>
              <div class="text-muted text-[11px] mt-0.5">{{ $rm['subtitle'] ?? '' }}</div>
            </div>
            <div class="my-4 border-t border-dashed border-line"></div>
            <div class="space-y-1.5 {{ $rMode === 'shift' ? 'text-[12px]' : '' }}">
              @foreach($rm['items'] ?? [] as $lineItem)
                <div>
                  <div class="flex justify-between gap-4"><span class="truncate">{{ $lineItem['label'] ?? '' }}</span><span class="shrink-0">{{ $lineItem['price'] ?? '' }}</span></div>
                  @if(!empty($lineItem['meta']))
                    <div class="text-[11px] text-brand">{{ $lineItem['meta'] }}</div>
                  @endif
                </div>
              @endforeach
            </div>
            <div class="my-4 border-t border-dashed border-line"></div>
            @if(!empty($rm['tax_label']))
              <div class="flex justify-between text-muted text-[12px]"><span>{{ $rm['tax_label'] }}</span><span>{{ $rm['tax_value'] ?? '' }}</span></div>
            @endif
            <div class="flex justify-between font-semibold text-[15px] mt-1"><span>{{ $rm['total_label'] ?? 'Total' }}</span><span>{{ $rm['total_value'] ?? '' }}</span></div>
            <div class="flex justify-between text-muted text-[12px] mt-1">
              <span>{{ $rm['payment_label'] ?? '' }}</span>
              <span class="font-semibold text-brand">{{ $rm['payment_value'] ?? '' }}</span>
            </div>
            <div class="my-4 border-t border-dashed border-line"></div>
            @if(!empty($rm['footer_right']))
              <div class="flex items-center justify-between text-[11px] text-muted">
                <span>{{ $rm['footer_left'] ?? '' }}</span>
                <span class="text-brand font-medium">{{ $rm['footer_right'] }}</span>
              </div>
            @else
              <div class="text-center text-muted text-[11px]">{{ $rm['footer_left'] ?? '' }}</div>
            @endif
          </div>
        @endforeach
      </div>
    </div>
    @endif
  </div>
</section>
@endif

@if(!empty($indicators['is_visible']))
{{-- Faixa de Indicadores Operacionais --}}
<section class="border-b border-line bg-surface/50 py-8">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 grid grid-cols-2 md:grid-cols-4 gap-6 text-center sm:text-left">
    @foreach($indicators['items'] ?? [] as $ind)
      <div>
        <div class="text-2xl font-bold {{ !empty($ind['accent']) ? 'text-brand' : 'text-ink' }} font-mono">{{ $ind['value'] ?? '' }}</div>
        <div class="text-xs text-muted mt-0.5">{{ $ind['description'] ?? '' }}</div>
      </div>
    @endforeach
  </div>
</section>
@endif

@if(!empty($features['is_visible']))
{{-- Funcionalidades --}}
<section id="funcionalidades" class="py-20 sm:py-24">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="max-w-2xl">
      <span class="text-xs font-semibold uppercase tracking-wider text-brand">{{ $features['eyebrow'] ?? '' }}</span>
      <h2 class="mt-2 text-3xl sm:text-[2rem] font-bold tracking-tight">{{ $features['title'] ?? '' }}</h2>
      <p class="mt-3 text-muted leading-relaxed">{{ $features['subtitle'] ?? '' }}</p>
    </div>

    <dl class="mt-14 grid md:grid-cols-2 lg:grid-cols-3 gap-6">
      @foreach($features['items'] ?? [] as $pillar)
        <div class="bg-surface/60 border border-line rounded-xl p-6 hover:border-brand/40 transition-colors">
          <dt class="font-semibold text-lg flex items-center gap-2.5 text-ink">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-soft text-brand text-sm font-bold font-mono">{{ $pillar['number'] ?? '' }}</span>
            {{ $pillar['title'] ?? '' }}
          </dt>
          <dd class="mt-3 text-sm text-muted leading-relaxed">{{ $pillar['description'] ?? '' }}</dd>
        </div>
      @endforeach
    </dl>
  </div>
</section>
@endif

@if(!empty($segments['is_visible']))
{{-- Segmentos --}}
<section id="segmentos" class="py-20 sm:py-24 bg-surface border-y border-line">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="max-w-2xl">
      <span class="text-xs font-semibold uppercase tracking-wider text-brand">{{ $segments['eyebrow'] ?? '' }}</span>
      <h2 class="mt-2 text-3xl sm:text-[2rem] font-bold tracking-tight">{{ $segments['title'] ?? '' }}</h2>
      <p class="mt-2 text-muted">{{ $segments['subtitle'] ?? '' }}</p>
    </div>

    <div class="mt-8 flex flex-wrap gap-2" role="tablist">
      @foreach($segments['items'] ?? [] as $seg)
        <button type="button" role="tab" @click="sector = @js($seg['key'] ?? 'retail')" :aria-selected="sector === @js($seg['key'] ?? 'retail')"
          :class="sector === @js($seg['key'] ?? 'retail') ? 'bg-ink text-white shadow-sm' : 'bg-white text-ink border border-line hover:border-ink/40'"
          class="px-4 py-2.5 rounded-lg text-sm font-medium transition-all">
          {{ $seg['tab_label'] ?? '' }}
        </button>
      @endforeach
    </div>

    <div class="mt-10 grid lg:grid-cols-12 gap-8 items-start">
      <div class="lg:col-span-7 bg-white border border-line rounded-xl p-6 sm:p-8 shadow-soft">
        @foreach($segments['items'] ?? [] as $sIdx => $seg)
          <div @if($sIdx > 0) x-cloak @endif x-show="sector === @js($seg['key'] ?? 'retail')">
            @if(!empty($seg['badge']))
              <span class="inline-block text-xs font-semibold text-brand bg-brand-soft px-2.5 py-1 rounded-md mb-3">{{ $seg['badge'] }}</span>
            @endif
            <h3 class="text-xl font-bold text-ink">{{ $seg['title'] ?? '' }}</h3>
            <p class="mt-3 text-muted leading-relaxed">{{ $seg['description'] ?? '' }}</p>
            @if(!empty($seg['bullets']))
              <ul class="mt-5 space-y-2.5 text-sm text-ink">
                @foreach($seg['bullets'] as $bullet)
                  <li class="flex items-start gap-2.5"><span class="text-brand font-bold">✓</span>{{ $bullet }}</li>
                @endforeach
              </ul>
            @endif
          </div>
        @endforeach
      </div>

      <div class="lg:col-span-5">
        <div class="bg-white border border-line rounded-xl p-6 sm:p-7 shadow-soft space-y-4">
          <div class="text-xs font-semibold uppercase tracking-wider text-muted">{{ $segments['side_eyebrow'] ?? '' }}</div>
          <h4 class="text-lg font-bold text-ink">{{ $segments['side_title'] ?? '' }}</h4>
          <p class="text-sm text-muted leading-relaxed">{{ $segments['side_description'] ?? '' }}</p>
          <a :href="'{{ route('register') }}?sector=' + encodeURIComponent(sector)"
             class="inline-flex w-full items-center justify-center bg-brand hover:bg-brand-dark text-white font-semibold px-5 py-3.5 rounded-lg text-sm shadow-sm transition-colors">
            {{ $segments['side_cta_label'] ?? 'Experimente grátis neste segmento' }}
          </a>
          <p class="text-xs text-muted leading-relaxed pt-2 border-t border-line">
            {{ $segments['side_footer_prefix'] ?? '' }} <strong class="text-ink">{{ $segments['side_footer_highlight'] ?? '' }}</strong>.
            <a class="font-semibold text-brand hover:underline" href="{{ LandingPageContentService::safeUrl($segments['side_whatsapp_url'] ?? 'https://wa.me/258862134230') }}" target="_blank" rel="noopener noreferrer">{{ $segments['side_whatsapp_label'] ?? '' }}</a>.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>
@endif

@if(!empty($mobileApp['is_visible']))
{{-- Aplicação (Android APK, iPhone/iPad e Computador) --}}
<section id="aplicacao" class="py-20 sm:py-24">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 grid lg:grid-cols-12 gap-12 lg:gap-16 items-start">
    <div class="lg:col-span-5">
      <span class="text-xs font-semibold uppercase tracking-wider text-brand">{{ $mobileApp['eyebrow'] ?? '' }}</span>
      <h2 class="mt-2 text-3xl sm:text-[2rem] font-bold tracking-tight">{{ $mobileApp['title'] ?? '' }}</h2>
      <p class="mt-4 text-muted leading-relaxed">{{ $mobileApp['paragraph_1'] ?? '' }}</p>
      <p class="mt-3 text-muted leading-relaxed">{{ $mobileApp['paragraph_2'] ?? '' }}</p>

      <div class="mt-7 flex flex-wrap gap-3">
        <a href="{{ LandingPageContentService::safeUrl($mobileApp['android_url'] ?? 'downloads/zbiz-plus.apk') }}" download
           class="inline-flex items-center justify-center gap-2 bg-brand hover:bg-brand-dark text-white font-semibold px-5 py-3 rounded-xl text-sm shadow-sm transition-colors">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M17.523 15.3414c-.5511 0-.9993-.4486-.9993-.9997s.4483-.9993.9993-.9993c.5511 0 .9993.4483.9993.9993.0001.5511-.4482.9997-.9993.9997m-11.046 0c-.5511 0-.9993-.4486-.9993-.9997s.4482-.9993.9993-.9993c.5511 0 .9993.4483.9993.9993 0 .5511-.4483.9997-.9993.9997m11.4045-6.02l1.9973-3.4592a.416.416 0 00-.1521-.5676.416.416 0 00-.5676.1521l-2.0223 3.503C15.5902 8.2439 13.8533 7.8508 12 7.8508s-3.5902.3931-5.1367 1.0989L4.841 5.4467a.4161.4161 0 00-.5677-.1521.4157.4157 0 00-.1521.5676l1.9973 3.4592C2.6889 11.1867.3432 14.6589 0 18.761h24c-.3435-4.1021-2.6892-7.5743-6.1185-9.4396"/></svg>
          <span>{{ $mobileApp['android_cta_label'] ?? 'Descarregar para Android (APK)' }}</span>
        </a>
        <button type="button" x-cloak x-show="deferredPrompt"
          @click="deferredPrompt.prompt(); deferredPrompt = null"
          class="inline-flex items-center justify-center border border-line hover:border-ink/30 font-semibold px-5 py-3 rounded-xl text-sm transition-colors">
          Instalar pelo navegador
        </button>
      </div>
    </div>

    <div class="lg:col-span-7 grid sm:grid-cols-2 gap-6">
      <div class="bg-surface border border-line rounded-xl p-6 shadow-soft">
        <div class="flex items-center justify-between">
          <h3 class="font-bold text-ink">{{ $mobileApp['android_card_title'] ?? '' }}</h3>
          <span class="text-xs font-semibold text-brand bg-brand-soft px-2.5 py-0.5 rounded-md">{{ $mobileApp['android_card_badge'] ?? '' }}</span>
        </div>
        <ol class="mt-4 space-y-3 text-sm text-muted leading-relaxed">
          @foreach($mobileApp['android_steps'] ?? [] as $idx => $stepText)
            <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-soft text-brand text-xs font-bold">{{ $idx + 1 }}</span>{{ $stepText }}</li>
          @endforeach
        </ol>
      </div>

      <div class="bg-surface border border-line rounded-xl p-6 shadow-soft">
        <div class="flex items-center justify-between">
          <h3 class="font-bold text-ink">{{ $mobileApp['ios_card_title'] ?? '' }}</h3>
          <span class="text-xs font-semibold text-ink bg-white border border-line px-2.5 py-0.5 rounded-md">{{ $mobileApp['ios_card_badge'] ?? '' }}</span>
        </div>
        <ol class="mt-4 space-y-3 text-sm text-muted leading-relaxed">
          @foreach($mobileApp['ios_steps'] ?? [] as $idx => $stepText)
            <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-soft text-brand text-xs font-bold">{{ $idx + 1 }}</span>{{ $stepText }}</li>
          @endforeach
        </ol>
      </div>
    </div>
  </div>
</section>
@endif

@if(!empty($plansSection['is_visible']))
{{-- Planos --}}
<section id="planos" class="py-20 sm:py-24 bg-surface border-y border-line">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
      <div>
        <span class="text-xs font-semibold uppercase tracking-wider text-brand">{{ $plansSection['eyebrow'] ?? '' }}</span>
        <h2 class="mt-2 text-3xl sm:text-[2rem] font-bold tracking-tight">{{ $plansSection['title'] ?? '' }}</h2>
        <p class="mt-2 text-muted max-w-md">{{ $plansSection['subtitle'] ?? '' }}</p>
      </div>
      <div class="inline-flex p-1 bg-white border border-line rounded-lg text-sm font-medium self-start shadow-sm" role="group" aria-label="Período de pagamento">
        <button type="button" @click="cycle = 'monthly'"
          :class="cycle === 'monthly' ? 'bg-ink text-white shadow-sm' : 'text-muted hover:text-ink'"
          class="px-4 py-2 rounded-md transition-all">{{ $plansSection['cycle_monthly_label'] ?? 'Mensal' }}</button>
        <button type="button" @click="cycle = 'semiannual'"
          :class="cycle === 'semiannual' ? 'bg-ink text-white shadow-sm' : 'text-muted hover:text-ink'"
          class="px-4 py-2 rounded-md transition-all">{{ $plansSection['cycle_semiannual_label'] ?? 'Semestral · −10%' }}</button>
        <button type="button" @click="cycle = 'annual'"
          :class="cycle === 'annual' ? 'bg-ink text-white shadow-sm' : 'text-muted hover:text-ink'"
          class="px-4 py-2 rounded-md transition-all">{{ $plansSection['cycle_annual_label'] ?? 'Anual · −20%' }}</button>
      </div>
    </div>

    <div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-4 gap-5 items-stretch">
      @foreach($plansSection['cards'] ?? [] as $card)
        @php
          $isFeatured = !empty($card['featured']);
          $priceVal = (float) ($card['monthly_price'] ?? 0);
          $regParams = array_filter([
              'plan' => $card['slug'] ?? 'starter',
              'sector' => $card['sector'] ?? null,
          ]);
        @endphp
        <div class="{{ $isFeatured ? 'relative bg-white border-2 border-brand rounded-xl p-6 flex flex-col shadow-card' : 'bg-white border border-line rounded-xl p-6 flex flex-col shadow-soft hover:shadow-card transition-shadow' }}">
          @if(!empty($card['badge']))
            <div class="absolute -top-3 left-1/2 -translate-x-1/2">
              <span class="inline-flex items-center rounded-full bg-brand px-3 py-0.5 text-[11px] font-semibold text-white tracking-wide">
                {{ $card['badge'] }}
              </span>
            </div>
          @endif
          <h3 class="font-bold text-lg text-ink">{{ $card['name'] ?? '' }}</h3>
          <p class="mt-1 text-sm text-muted">{{ $card['description'] ?? '' }}</p>
          <p class="mt-5 flex flex-wrap items-baseline gap-x-1.5">
            <span class="text-2xl xl:text-[1.75rem] font-bold tracking-tight whitespace-nowrap {{ $isFeatured ? 'text-brand' : 'text-ink' }}" x-text="price({{ json_encode($priceVal) }})">{{ number_format($priceVal, 2, ',', '.') }}</span>
            <span class="text-sm text-muted whitespace-nowrap">MT/mês</span>
          </p>
          <ul class="mt-5 mb-6 space-y-2.5 text-sm text-muted flex-1">
            @foreach($card['features'] ?? [] as $feat)
              <li class="flex gap-2"><span class="text-brand font-bold">✓</span> {{ $feat }}</li>
            @endforeach
          </ul>
          <a href="{{ route('register', $regParams) }}"
             class="{{ $isFeatured ? 'block text-center bg-brand hover:bg-brand-dark text-white font-semibold py-2.5 rounded-lg text-sm transition-colors' : 'block text-center border border-line hover:border-ink/40 font-semibold py-2.5 rounded-lg text-sm transition-colors' }}">
            {{ $card['cta_label'] ?? 'Experimente grátis' }}
          </a>
        </div>
      @endforeach
    </div>

    {{-- Tabela comparativa --}}
    @if(!empty($plansSection['comparison_rows']))
    <div class="mt-12 overflow-x-auto bg-white border border-line rounded-xl shadow-soft">
      <table class="w-full text-sm text-left">
        <thead>
          <tr class="border-b border-line bg-surface/60">
            <th class="py-3.5 px-5 font-semibold text-ink">{{ $plansSection['comparison_title'] ?? 'Comparação de recursos incluídos' }}</th>
            <th class="py-3.5 px-4 font-semibold text-center text-ink">Starter</th>
            <th class="py-3.5 px-4 font-semibold text-center text-ink">Pro</th>
            <th class="py-3.5 px-4 font-semibold text-center text-brand">Pharmacy+</th>
            <th class="py-3.5 px-4 font-semibold text-center text-ink">Business</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-line">
          @foreach($plansSection['comparison_rows'] as $row)
            <tr class="hover:bg-surface/40 transition-colors">
              <td class="py-3.5 px-5">{{ $row['feature'] ?? '' }}</td>
              @foreach(['starter', 'pro', 'pharmacy_plus', 'business'] as $colKey)
                @php $val = $row[$colKey] ?? '—'; @endphp
                <td class="text-center {{ $val === '—' ? 'text-muted' : 'text-brand font-medium' }}">{{ $val }}</td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </div>
</section>
@endif

@if(!empty($trial['is_visible']))
{{-- Experimente grátis --}}
<section id="experimente-gratis" class="py-20 sm:py-24">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 grid lg:grid-cols-12 gap-12 items-start">
    <div class="lg:col-span-5">
      <span class="text-xs font-semibold uppercase tracking-wider text-brand">{{ $trial['eyebrow'] ?? '' }}</span>
      <h2 class="mt-2 text-3xl sm:text-[2rem] font-bold tracking-tight">{{ $trial['title'] ?? '' }}</h2>
      <p class="mt-4 text-muted leading-relaxed max-w-md">{{ $trial['description'] ?? '' }}</p>
      @php
        $waNum = preg_replace('/[^\d]/', '', (string) ($trial['whatsapp_number'] ?? '258862134230'));
        $waMsg = rawurlencode((string) ($trial['whatsapp_message'] ?? ''));
      @endphp
      <a href="https://wa.me/{{ $waNum }}?text={{ $waMsg }}"
         target="_blank" rel="noopener noreferrer"
         class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-brand hover:underline">
        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.123.554 4.118 1.526 5.85L.057 23.5a.75.75 0 00.92.92l5.65-1.47A11.94 11.94 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.75a9.72 9.72 0 01-4.95-1.35l-.35-.21-3.68.96.98-3.58-.23-.37A9.72 9.72 0 012.25 12 9.75 9.75 0 0112 2.25 9.75 9.75 0 0121.75 12 9.75 9.75 0 0112 21.75z"/></svg>
        {{ $trial['whatsapp_label'] ?? '' }}
      </a>
    </div>
    <form method="GET" action="{{ route('register') }}"
          class="lg:col-span-7 bg-surface border border-line rounded-xl p-6 sm:p-8 space-y-5 shadow-soft">
      <div>
        <label for="f-sector" class="block text-sm font-medium mb-1.5">{{ $trial['sector_label'] ?? 'Segmento da empresa' }}</label>
        <select id="f-sector" name="sector" x-model="sector"
                class="w-full px-3.5 py-2.5 rounded-lg bg-white border border-line text-sm focus:outline-none focus:border-brand focus:ring-2 focus:ring-brand/20 transition">
          @foreach($segments['items'] ?? [] as $seg)
            <option value="{{ $seg['key'] ?? 'retail' }}">{{ $seg['tab_label'] ?? '' }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label for="f-plan" class="block text-sm font-medium mb-1.5">{{ $trial['plan_label'] ?? 'Plano a testar' }}</label>
        <select id="f-plan" name="plan"
                class="w-full px-3.5 py-2.5 rounded-lg bg-white border border-line text-sm focus:outline-none focus:border-brand focus:ring-2 focus:ring-brand/20 transition">
          @foreach($plansSection['cards'] ?? [] as $card)
            @php $slug = $card['slug'] ?? 'pro'; @endphp
            <option value="{{ $slug }}"
                    @if($slug === 'pharmacy_plus') :selected="sector === 'pharmacy'"
                    @elseif($slug === 'pro') :selected="sector !== 'pharmacy'"
                    @endif>{{ $card['name'] ?? '' }}</option>
          @endforeach
        </select>
      </div>
      <button type="submit"
              class="w-full bg-brand hover:bg-brand-dark text-white font-semibold py-3.5 rounded-lg text-sm shadow-sm transition-colors">
        {{ $trial['submit_label'] ?? 'Criar conta de teste grátis' }}
      </button>
    </form>
  </div>
</section>
@endif

@if(!empty($faq['is_visible']))
{{-- Perguntas --}}
<section id="perguntas" class="py-20 sm:py-24 bg-surface border-t border-line">
  <div class="max-w-3xl mx-auto px-4 sm:px-6">
    <h2 class="text-3xl sm:text-[2rem] font-bold tracking-tight">{{ $faq['title'] ?? 'Perguntas frequentes' }}</h2>
    <div class="mt-10 divide-y divide-line border-y border-line">
      @foreach($faq['items'] ?? [] as $faqItem)
        <details class="group py-5">
          <summary class="flex justify-between gap-4 cursor-pointer font-medium text-ink hover:text-brand transition-colors">
            {{ $faqItem['question'] ?? '' }}
            <span class="text-muted group-open:rotate-45 transition-transform text-xl leading-none">+</span>
          </summary>
          <p class="mt-3 text-muted leading-relaxed pr-8">{{ $faqItem['answer'] ?? '' }}</p>
        </details>
      @endforeach
    </div>
  </div>
</section>
@endif

@if(!empty($footer['is_visible']))
{{-- Rodapé --}}
<footer class="border-t border-line py-12 text-sm text-muted bg-white">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
    <div class="flex items-center gap-3">
      <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-ink overflow-hidden">
        <img src="{{ asset('favicon.png') }}" alt="{{ ($footer['brand_name'] ?? 'ZBIZ') . ($footer['brand_accent'] ?? '+') }}" class="h-6 w-6 object-contain">
      </span>
      <div>
        <span class="font-bold text-ink">{{ $footer['brand_name'] ?? 'ZBIZ' }}<span class="text-brand">{{ $footer['brand_accent'] ?? '+' }}</span></span>
        <span class="ml-2 text-muted">{{ $footer['developer_credit'] ?? '' }}</span>
      </div>
    </div>
    <div class="flex flex-wrap gap-x-6 gap-y-2">
      <a href="{{ LandingPageContentService::safeUrl($footer['apk_url'] ?? 'downloads/zbiz-plus.apk') }}" download class="font-medium text-brand hover:underline">{{ $footer['apk_label'] ?? '' }}</a>
      <a href="{{ LandingPageContentService::safeUrl($footer['whatsapp_url'] ?? 'https://wa.me/258862134230') }}" target="_blank" rel="noopener noreferrer" class="hover:text-ink transition-colors">{{ $footer['whatsapp_label'] ?? '' }}</a>
      <a href="{{ LandingPageContentService::safeUrl($footer['email_url'] ?? 'mailto:fdsmultiservices@gmail.com') }}" class="hover:text-ink transition-colors">{{ $footer['email_label'] ?? '' }}</a>
    </div>
    <div class="text-muted">&copy; {{ date('Y') }} {{ $footer['copyright_brand'] ?? 'ZBIZ+' }}</div>
  </div>
</footer>
@endif

<script>
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('{{ asset("sw.js") }}').catch(() => {});
    });
  }
</script>
</body>
</html>
