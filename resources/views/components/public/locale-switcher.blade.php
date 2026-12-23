@props([
    'variant' => 'light', // 'light' (welcome navbar) | 'glass' (auth/register pages)
])

@php
    $locales = (array) config('app.supported_locales', ['pt' => 'Português', 'en' => 'English']);
    $currentLocale = app()->getLocale();

    $wrapperClass = $variant === 'glass'
        ? 'inline-flex items-center gap-0.5 p-1 rounded-xl bg-slate-900/55 backdrop-blur-md border border-white/15 shadow-sm'
        : 'inline-flex items-center gap-0.5 p-1 rounded-lg bg-surface border border-line';

    $activeClass = $variant === 'glass'
        ? 'bg-white text-slate-900 shadow-sm'
        : 'bg-white text-ink shadow-xs';

    $inactiveClass = $variant === 'glass'
        ? 'text-slate-200 hover:text-white hover:bg-white/10'
        : 'text-muted hover:text-ink';
@endphp

<form method="POST" action="{{ route('locale.update') }}" {{ $attributes->merge(['class' => $wrapperClass]) }} aria-label="Language selector">
    @csrf
    @foreach($locales as $code => $label)
        <button type="submit"
                name="locale"
                value="{{ $code }}"
                title="{{ $label }}"
                class="px-2 py-1 rounded-md text-[11px] font-bold tracking-wide transition cursor-pointer {{ $currentLocale === $code ? $activeClass : $inactiveClass }}">
            {{ strtoupper($code) }}
        </button>
    @endforeach
</form>
