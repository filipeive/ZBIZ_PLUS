<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="ZBIZ+">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ asset('manifest.json') }}">

    @php
        $theme = tenant_theme();
        $tenant = current_tenant();
        $branch = current_branch();
        $isOwnerConsole = auth()->user()?->isSuperAdmin() && !session('is_support_mode');
        $subscription = $tenant?->activeSubscription();
        $allTenantBranches = $tenant ? $tenant->branches()->where('is_active', true)->orderByDesc('is_main')->get() : collect();
        $isTrialAccount = !$isOwnerConsole && ($tenant?->isTrial() || $tenant?->status === 'trial' || $subscription?->isTrial() || $subscription?->status === 'trialing');
        $trialDaysLeft = $isTrialAccount ? ($tenant?->trialDaysRemaining() ?? $subscription?->daysRemaining() ?? 0) : null;
    @endphp

    <title>{{ config('app.name', 'ZBIZ+') }} - @yield('title', 'Gestão Empresarial')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <!-- Theme Preload Script -->
    <script>
        if (localStorage.getItem('zb_theme') === 'dark') {
            document.documentElement.classList.add('dark');
            document.documentElement.classList.remove('light');
        } else {
            document.documentElement.classList.remove('dark');
            document.documentElement.classList.add('light');
            if (!localStorage.getItem('zb_theme')) {
                localStorage.setItem('zb_theme', 'light');
            }
        }
    </script>

    <style>
        :root {
            --tenant-gradient-end: rgba(2, 6, 23, 0.88);
            --app-bg: #020617;
            --app-surface: rgba(15, 23, 42, 0.92);
            --app-surface-muted: rgba(30, 41, 59, 0.82);
            --app-border: rgba(51, 65, 85, 0.88);
            --app-text: #f8fafc;
            --app-muted: #94a3b8;
            color-scheme: dark;
        }
    </style>

    @include('partials.brand-tokens')

    @stack('styles')

    <style>
        @media (min-width: 1024px) {
            /* legacy-app.css fixes the desktop sidebar at 18rem with !important.
               Override both width constraints and flex basis for the collapsed state. */
            .app-sidebar { transition: width .25s ease, flex-basis .25s ease; width: 18rem !important; min-width: 18rem !important; max-width: 18rem !important; flex: 0 0 18rem !important; }
            body.sidebar-collapsed .app-sidebar { width: 4.75rem !important; min-width: 4.75rem !important; max-width: 4.75rem !important; flex: 0 0 4.75rem !important; }
            .app-content,
            body.sidebar-collapsed .app-content { margin-left: 0 !important; width: auto !important; }
            .app-sidebar.is-collapsed .sidebar-header { padding: 0; border-color: transparent; }
            .app-sidebar.is-collapsed .sidebar-header-inner { flex-direction: column; align-items: center; gap: .5rem; padding: .75rem .5rem; }
            .app-sidebar.is-collapsed .sidebar-header-actions { flex-direction: column; gap: .5rem; align-items: center; }
            .app-sidebar.is-collapsed .sidebar-brand { justify-content: center; }
            .app-sidebar.is-collapsed .sidebar-brand-text,
            .app-sidebar.is-collapsed .sidebar-sector-pill { display: none; }
            .app-sidebar.is-collapsed nav { padding: 1rem .5rem; }
            .app-sidebar.is-collapsed .sidebar-section-title { display: none; }
            .app-sidebar.is-collapsed nav a { justify-content: center; padding-left: .5rem !important; padding-right: .5rem !important; }
            .app-sidebar.is-collapsed nav a span { display: none; }
            .app-sidebar.is-collapsed .sidebar-branch-strip { display: none; }
            .app-sidebar.is-collapsed .sidebar-user-row { justify-content: center; gap: 0; padding: .625rem .5rem; }
            .app-sidebar.is-collapsed .sidebar-user-btn { width: 2.75rem; height: 2.75rem; justify-content: center; padding: 0; border-radius: .875rem; }
            .app-sidebar.is-collapsed .sidebar-user-btn:hover,
            .app-sidebar.is-collapsed .sidebar-user-btn[aria-expanded="true"] { background: rgba(51, 65, 85, .75); }
            .app-sidebar.is-collapsed .sidebar-user-logout { display: none; }
            .app-sidebar.is-collapsed .sidebar-user-text,
            .app-sidebar.is-collapsed .sidebar-user-chevron { display: none; }
            .app-sidebar.is-collapsed .sidebar-user-menu { position: fixed; left: 5.25rem; bottom: .75rem; width: min(15rem, calc(100vw - 6rem)); margin: 0; z-index: 60; }
        }
        @media (max-width: 1023px) {
            .app-content { margin-left: 0 !important; width: 100% !important; }
            .app-sidebar { width: 100vw !important; min-width: 0 !important; max-width: 100vw !important; flex-basis: auto !important; }
            .sidebar-user-menu { max-height: min(70vh, 28rem); overflow-y: auto; }
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 h-screen w-screen overflow-hidden flex flex-col antialiased transition-colors duration-200 lg:relative {{ request()->routeIs('reports.customer-profitability', 'reports.comparison-specialized', 'reports.period-comparison', 'reports.sales-by-product', 'sales.edit', 'stock-movements.edit', 'debts.index', 'debts.show', 'debts.create', 'debts.edit') ? 'legacy-bootstrap-compat' : '' }}"
      :class="{ 'sidebar-collapsed': sidebarCollapsed }"
      @keydown.escape.window="closeMobileSidebar()"
      x-data="{ 
          sidebarOpen: false,
          sidebarCollapsed: localStorage.getItem('zb_sidebar') === '1',
          toggleSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('zb_sidebar', this.sidebarCollapsed ? '1' : '0');
          },
          closeMobileSidebar() {
              this.sidebarOpen = false;
          },
          userDropdown: false,
          branchDropdown: false,
          notificationsOpen: false,
          isDarkMode: localStorage.getItem('zb_theme') !== 'light',
          toggleTheme() {
              this.isDarkMode = !this.isDarkMode;
              if (this.isDarkMode) {
                  document.documentElement.classList.add('dark');
                  document.documentElement.classList.remove('light');
                  localStorage.setItem('zb_theme', 'dark');
              } else {
                  document.documentElement.classList.remove('dark');
                  document.documentElement.classList.add('light');
                  localStorage.setItem('zb_theme', 'light');
              }
          }
      }">

    <!-- Support Mode Banner for Super Admin -->
    @if(session('is_support_mode'))
    <div class="bg-gradient-to-r from-amber-500 via-amber-400 to-amber-500 px-4 sm:px-5 py-2 flex flex-wrap items-center justify-between gap-2 shadow-xl relative z-50 text-xs font-bold border-b border-amber-600/30" style="color: #0f172a !important;">
        <div class="flex items-center gap-2.5" style="color: #0f172a !important;">
            <span class="w-2.5 h-2.5 rounded-full animate-ping flex-shrink-0" style="background-color: #0f172a !important;"></span>
            <i class="fa-solid fa-headset text-sm" style="color: #0f172a !important;"></i>
            <span style="color: #0f172a !important;"><strong style="color: #0f172a !important;">{{ __('layout.support.active') }}</strong> {{ __('layout.support.operating_on') }} <span class="underline font-black" style="color: #0f172a !important;">{{ $tenant?->name ?? __('layout.support.client') }}</span> ({{ __('layout.support.branch') }}: {{ $branch?->name ?? __('layout.support.main_branch') }}).</span>
        </div>
        <form method="POST" action="{{ route('owner.tenants.leave-impersonate') }}" class="inline">
            @csrf
            <button type="submit"
                    style="background-color: #0f172a !important; color: #fde047 !important; border: 1px solid rgba(15, 23, 42, 0.4) !important;"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-black hover:opacity-90 active:scale-95 transition flex items-center gap-1.5 shadow-md cursor-pointer">
                <i class="fa-solid fa-right-from-bracket" style="color: #fde047 !important;"></i>
                <span style="color: #fde047 !important;">{{ __('layout.support.leave') }}</span>
            </button>
        </form>
    </div>
    @endif

    <!-- Background Ambient Glow -->
    <div class="fixed inset-0 pointer-events-none z-0" style="background: radial-gradient(circle at 15% 15%, {{ $theme['glow'] }} 0%, transparent 40%), radial-gradient(circle at 85% 85%, rgba(30, 41, 59, 0.4) 0%, transparent 50%);"></div>

    <div class="app-shell relative z-10 flex h-full w-full overflow-hidden">

        <!-- Sidebar Navigation (Partial) -->
        @include('partials.sidebar')

        <!-- Main Workspace Viewport -->
        <div class="app-content flex-1 flex flex-col h-full min-w-0 overflow-hidden bg-slate-950/40 lg:transition-all duration-300">
            
            <!-- Top Navigation Bar (Partial) -->
            @include('partials.topbar')

            <!-- Main Content Scroll Area -->
            <main class="app-main flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 pb-28 lg:pb-8">
                
                <!-- Alerta Global de Expiração / Suspensão & Semáforo Preventivo -->
                @php
                    $isExpiredOrSuspended = !$isOwnerConsole && ($tenant?->status === 'suspended' || $tenant?->license_status === 'expired' || ($tenant?->license_expires_at && $tenant->license_expires_at->isPast()) || ($isTrialAccount && $trialDaysLeft !== null && $trialDaysLeft <= 0));

                    $licenseDaysRemaining = null;
                    if (!$isExpiredOrSuspended && !$isOwnerConsole && $tenant?->license_expires_at) {
                        $diff = now()->diffInDays($tenant->license_expires_at, false);
                        $licenseDaysRemaining = (int) ceil($diff);
                    }
                @endphp
                @if($isExpiredOrSuspended)
                    <div class="mb-6 p-4 sm:p-5 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-xl backdrop-blur-xl">
                        <div class="flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center flex-shrink-0 text-lg shadow-inner">
                                <i class="fa-solid fa-lock animate-pulse"></i>
                            </div>
                            <div>
                                <strong class="font-black text-white text-xs sm:text-sm block">{{ __('layout.license.expired_title') }}</strong>
                                <span class="text-xs text-slate-400">{{ __('layout.license.expired_desc') }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0 w-full sm:w-auto">
                            <a href="{{ route('license.activate') }}" class="flex-1 sm:flex-initial px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs text-center transition shadow-md shadow-rose-900/30 flex items-center justify-center gap-2">
                                <i class="fa-solid fa-key"></i>
                                <span>{{ __('layout.license.activate') }}</span>
                            </a>
                            <a href="https://wa.me/258862134230?text={{ rawurlencode('Olá Fdsmultiservices, a licença da empresa ' . ($tenant?->name ?? '') . ' expirou e pretendo efetuar o pagamento/renovação.') }}" target="_blank" class="flex-1 sm:flex-initial px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 font-bold text-xs text-center transition flex items-center justify-center gap-1.5">
                                <i class="fa-brands fa-whatsapp text-emerald-400 text-sm"></i>
                                <span>{{ __('layout.support_short') }}</span>
                            </a>
                        </div>
                    </div>
                @elseif($licenseDaysRemaining !== null && $licenseDaysRemaining <= 7)
                    <!-- Semáforo Âmbar: Alerta Urgente de Expiração Próxima (<= 7 dias) -->
                    <div class="mb-6 p-4 sm:p-5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-300 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-xl backdrop-blur-xl">
                        <div class="flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center flex-shrink-0 text-lg shadow-inner">
                                <i class="fa-solid fa-triangle-exclamation animate-bounce"></i>
                            </div>
                            <div>
                                <strong class="font-black text-white text-xs sm:text-sm block">
                                    {{ __('layout.license.expiring_title', ['days' => $licenseDaysRemaining, 'unit' => trans_choice('layout.license.day', $licenseDaysRemaining), 'date' => $tenant->license_expires_at->format('d/m/Y')]) }}
                                </strong>
                                <span class="text-xs text-slate-400">{{ __('layout.license.expiring_desc') }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0 w-full sm:w-auto">
                            <a href="https://wa.me/258862134230?text={{ rawurlencode('Olá Fdsmultiservices, pretendo renovar antecipadamente a licença da empresa ' . ($tenant?->name ?? '') . ' que expira em ' . $licenseDaysRemaining . ' dias.') }}" target="_blank" class="flex-1 sm:flex-initial px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs text-center transition shadow-md shadow-amber-900/30 flex items-center justify-center gap-1.5">
                                <i class="fa-brands fa-whatsapp text-sm"></i>
                                <span>{{ __('layout.license.renew_whatsapp') }}</span>
                            </a>
                            <a href="{{ route('license.activate') }}" class="flex-1 sm:flex-initial px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs text-center transition flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-key"></i>
                                <span>{{ __('layout.license.enter_key') }}</span>
                            </a>
                        </div>
                    </div>
                @elseif($licenseDaysRemaining !== null && $licenseDaysRemaining <= 15)
                    <!-- Semáforo Amarelo: Aviso Preventivo de Renovação (8 a 15 dias) -->
                    <div class="mb-6 p-4 rounded-2xl bg-yellow-500/10 border border-yellow-500/20 text-yellow-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-lg backdrop-blur-xl">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-yellow-500/20 text-yellow-400 flex items-center justify-center flex-shrink-0 text-base">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </div>
                            <div>
                                <strong class="font-bold text-white text-xs sm:text-sm block">
                                    {{ __('layout.license.renew_notice', ['days' => $licenseDaysRemaining, 'date' => $tenant->license_expires_at->format('d/m/Y')]) }}
                                </strong>
                                <span class="text-xs text-slate-400">{{ __('layout.license.renew_notice_desc') }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0 w-full sm:w-auto">
                            <a href="https://wa.me/258862134230?text={{ rawurlencode('Olá Fdsmultiservices, a licença da empresa ' . ($tenant?->name ?? '') . ' expira em ' . $tenant->license_expires_at->format('d/m/Y') . ' e gostaria de agendar a renovação.') }}" target="_blank" class="px-4 py-2 rounded-xl bg-yellow-500/20 hover:bg-yellow-500/30 text-yellow-300 border border-yellow-500/40 text-xs font-bold transition flex items-center gap-1.5">
                                <i class="fa-brands fa-whatsapp"></i> {{ __('layout.license.contact_support') }}
                            </a>
                        </div>
                    </div>
                @endif


                <!-- Yield Page Content -->
                @yield('content')

                <!-- System Footer & Developer Watermark -->
                <footer class="mt-12 pt-6 pb-6 border-t border-slate-200/70 dark:border-slate-800/80 text-[11px] text-slate-500 dark:text-slate-400 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-700 dark:text-slate-300">ZBIZ+</span>
                        <span class="hidden sm:inline">· {{ __('layout.footer.tagline') }}</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 font-mono text-[10px] font-bold">v1.0.22</span>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-3 text-slate-500 dark:text-slate-400">
                        <span class="hover:text-emerald-500 transition cursor-default" title="{{ __('layout.footer.developed_by') }} Fdsmultiservices">
                            <i class="fa-solid fa-code text-[10px] text-emerald-500 mr-1"></i>{{ __('layout.footer.developed_by') }} <strong>Fdsmultiservices</strong>
                        </span>
                        <span class="text-slate-300 dark:text-slate-700 hidden sm:inline">·</span>
                        <a href="https://wa.me/258862134230" target="_blank" rel="noopener noreferrer" class="hover:text-emerald-500 transition flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-semibold" title="{{ __('layout.footer.whatsapp_support') }}">
                            <i class="fa-brands fa-whatsapp text-xs"></i> (+258) 86 213 4230
                        </a>
                        <span class="text-slate-300 dark:text-slate-700 hidden sm:inline">·</span>
                        <a href="mailto:fdsmultiservices@gmail.com" class="hover:text-emerald-500 transition flex items-center gap-1" title="{{ __('layout.footer.email_support') }}">
                            <i class="fa-solid fa-envelope text-[10px]"></i> fdsmultiservices@gmail.com
                        </a>
                    </div>
                </footer>

            </main>

        </div>
    </div>

    <!-- Mobile PWA Bottom Navigation Bar (Smartphones & Tablets <= 1024px) -->
    <nav class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-slate-900/95 backdrop-blur-xl border-t border-slate-800/80 px-3 py-2 flex items-center justify-around text-slate-400 shadow-2xl transition-all pb-[max(0.6rem,env(safe-area-inset-bottom))]">
        @if($isOwnerConsole)
            <a href="{{ route('owner.tenants.index') }}" 
               class="flex flex-col items-center justify-center gap-1 py-1 px-2.5 rounded-xl transition {{ request()->routeIs('owner.tenants*') ? 'text-emerald-400 font-bold' : 'hover:text-slate-200' }}">
                <i class="fa-solid fa-building-user text-lg"></i>
                <span class="text-[10px]">{{ __('layout.mobile.companies') }}</span>
            </a>

            <a href="{{ route('license.activate') }}" 
               class="flex flex-col items-center justify-center gap-1 py-1 px-2.5 rounded-xl transition {{ request()->routeIs('license*') ? 'text-emerald-400 font-bold' : 'hover:text-slate-200' }}">
                <i class="fa-solid fa-key text-lg"></i>
                <span class="text-[10px]">{{ __('layout.mobile.licenses') }}</span>
            </a>

            <a href="{{ route('owner.tenants.index', ['status' => 'pending']) }}" 
               class="flex flex-col items-center justify-center -mt-5 bg-gradient-to-tr from-emerald-600 to-teal-500 text-white w-14 h-14 rounded-full shadow-lg shadow-emerald-500/40 border-4 border-slate-950 active:scale-95 transition-transform"
               title="{{ __('layout.mobile.preregistrations_title') }}">
                <i class="fa-solid fa-plus text-xl"></i>
                <span class="text-[8px] font-black uppercase tracking-wider mt-0.5">SaaS</span>
            </a>

            <a href="{{ route('owner.cms.index') }}" 
               class="flex flex-col items-center justify-center gap-1 py-1 px-2.5 rounded-xl transition {{ request()->routeIs('owner.cms.*') ? 'text-emerald-400 font-bold' : 'hover:text-slate-200' }}">
                <i class="fa-solid fa-wand-magic-sparkles text-lg"></i>
                <span class="text-[10px]">{{ __('layout.mobile.cms_site') }}</span>
            </a>

            <a href="{{ route('users.index') }}" 
               class="flex flex-col items-center justify-center gap-1 py-1 px-2.5 rounded-xl transition {{ request()->routeIs('users.*') ? 'text-emerald-400 font-bold' : 'hover:text-slate-200' }}">
                <i class="fa-solid fa-users-gear text-lg"></i>
                <span class="text-[10px]">{{ __('layout.mobile.accounts') }}</span>
            </a>
        @else
            <a href="{{ route('dashboard.index') }}" 
               class="flex flex-col items-center justify-center gap-1 py-1 px-2.5 rounded-xl transition {{ request()->routeIs('dashboard*') ? 'text-emerald-400 font-bold' : 'hover:text-slate-200' }}">
                <i class="fa-solid fa-chart-pie text-lg"></i>
                <span class="text-[10px]">{{ __('layout.mobile.home') }}</span>
            </a>

            <a href="{{ route('products.index') }}" 
               class="flex flex-col items-center justify-center gap-1 py-1 px-2.5 rounded-xl transition {{ request()->routeIs('products*') ? 'text-emerald-400 font-bold' : 'hover:text-slate-200' }}">
                <i class="fa-solid fa-boxes-stacked text-lg"></i>
                <span class="text-[10px]">{{ __('layout.mobile.stock') }}</span>
            </a>

            <!-- Botão Central de Ação Rápida: Ponto de Venda (PDV) -->
            <a href="{{ route('pos.index') }}" 
               class="flex flex-col items-center justify-center -mt-5 bg-gradient-to-tr from-emerald-600 to-teal-500 text-white w-14 h-14 rounded-full shadow-lg shadow-emerald-500/40 border-4 border-slate-950 active:scale-95 transition-transform"
               title="{{ __('layout.mobile.open_pos_title') }}">
                <i class="fa-solid fa-cash-register text-xl"></i>
                <span class="text-[8px] font-black uppercase tracking-wider mt-0.5">PDV</span>
            </a>

            <a href="{{ route('sales.index') }}" 
               class="flex flex-col items-center justify-center gap-1 py-1 px-2.5 rounded-xl transition {{ request()->routeIs('sales*') ? 'text-emerald-400 font-bold' : 'hover:text-slate-200' }}">
                <i class="fa-solid fa-file-invoice-dollar text-lg"></i>
                <span class="text-[10px]">{{ __('layout.mobile.sales') }}</span>
            </a>
        @endif

        <button @click="sidebarOpen = !sidebarOpen" 
                type="button" 
                :aria-expanded="sidebarOpen.toString()"
                aria-controls="main-sidebar"
                aria-label="{{ __('nav.a11y.open_nav') }}"
                class="flex flex-col items-center justify-center gap-1 py-1 px-2.5 rounded-xl transition hover:text-slate-200 cursor-pointer"
                title="{{ __('layout.mobile.open_menu_title') }}">
            <i class="fa-solid fa-bars-staggered text-lg"></i>
            <span class="text-[10px]">{{ __('layout.mobile.menu') }}</span>
        </button>
    </nav>

    <!-- Toast Notifications -->
    @include('partials.toasts')

    <!-- Scripts -->
    
    <!-- PWA Service Worker Registration -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('{{ asset("sw.js") }}')
                    .then(reg => console.log('ZBIZ+ PWA ServiceWorker activo:', reg.scope))
                    .catch(err => console.warn('ZBIZ+ PWA ServiceWorker indisponível:', err));
            });
        }
    </script>
    
    @stack('scripts')
</body>
</html>
