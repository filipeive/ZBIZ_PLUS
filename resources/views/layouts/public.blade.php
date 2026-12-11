<!DOCTYPE html>
<html lang="pt" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ZBizPlus | FDS MULTISERVICES - Soluções de Negócios, Lda')</title>
    <meta name="description" content="@yield('meta_description', 'FDS MULTISERVICES - Soluções de Negócios, Lda. Serviços de Informática, software ZBizPlus, Gráfica e Reprografia em Quelimane, Zambézia, Moçambique.')">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_MZ">
    <meta property="og:site_name" content="ZBizPlus · FDS Multiservices">
    <meta property="og:title" content="@yield('title', 'ZBizPlus | FDS MULTISERVICES - Soluções de Negócios, Lda')">
    <meta property="og:description" content="@yield('meta_description', 'FDS MULTISERVICES - Soluções de Negócios, Lda em Quelimane, Moçambique.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-public.schema-org />
</head>
<body class="font-sans text-ink bg-white antialiased min-h-screen flex flex-col">

<header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-line">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <a href="{{ route('landing') }}" class="flex items-center gap-2.5 shrink-0">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-ink overflow-hidden">
                <img src="{{ asset('favicon.png') }}" alt="ZBizPlus" class="h-6 w-6 object-contain">
            </span>
            <div class="leading-none">
                <span class="font-bold text-lg tracking-tight text-ink">ZBIZ<span class="text-brand">+</span></span>
                <span class="hidden sm:block text-[10px] font-medium text-muted tracking-wide uppercase mt-0.5">FDS Multiservices, Lda</span>
            </div>
        </a>

        <nav class="hidden md:flex items-center gap-1 text-sm font-medium text-muted">
            <a href="{{ route('landing') }}" class="px-3 py-2 rounded-md hover:text-ink hover:bg-surface transition-colors">Início</a>
            <a href="{{ route('public.about') }}" class="px-3 py-2 rounded-md {{ request()->routeIs('public.about') ? 'text-brand font-semibold bg-surface' : 'hover:text-ink hover:bg-surface' }} transition-colors">Sobre Nós</a>
            <a href="{{ route('public.terms') }}" class="px-3 py-2 rounded-md {{ request()->routeIs('public.terms') ? 'text-brand font-semibold bg-surface' : 'hover:text-ink hover:bg-surface' }} transition-colors">Termos</a>
            <a href="{{ route('public.privacy') }}" class="px-3 py-2 rounded-md {{ request()->routeIs('public.privacy') ? 'text-brand font-semibold bg-surface' : 'hover:text-ink hover:bg-surface' }} transition-colors">Privacidade</a>
            <a href="{{ route('public.contact') }}" class="px-3 py-2 rounded-md {{ request()->routeIs('public.contact') ? 'text-brand font-semibold bg-surface' : 'hover:text-ink hover:bg-surface' }} transition-colors">Contactos</a>
        </nav>

        <div class="flex items-center gap-2.5">
            @auth
                <a href="{{ route('dashboard') }}" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-semibold bg-brand hover:bg-brand-dark text-white shadow-sm transition-colors">
                    Abrir Painel
                </a>
            @else
                <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-lg text-sm font-semibold text-ink border border-line hover:border-ink/40 transition-colors">
                    Entrar no Sistema
                </a>
                <a href="{{ route('register') }}" class="hidden sm:inline-flex items-center px-4 py-2 rounded-lg text-sm font-semibold bg-brand hover:bg-brand-dark text-white shadow-sm transition-colors">
                    Experimente Grátis
                </a>
            @endauth
        </div>
    </div>
</header>

<main class="flex-1">
    @yield('content')
</main>

<x-public.footer variant="light" />

</body>
</html>
