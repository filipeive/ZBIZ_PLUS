@props([
    'variant' => 'light', // 'light' (welcome navbar) | 'glass' (auth/register pages)
])

@php
    $locales = (array) config('app.supported_locales', ['pt' => 'Português', 'en' => 'English']);
    $currentLocale = app()->getLocale();
    if (!array_key_exists($currentLocale, $locales)) {
        $currentLocale = array_key_first($locales) ?? 'pt';
    }
    $currentLabel = $locales[$currentLocale] ?? strtoupper($currentLocale);

    $buttonClass = $variant === 'glass'
        ? 'inline-flex items-center gap-2 h-9 px-2.5 rounded-xl bg-slate-900/55 hover:bg-slate-900/75 backdrop-blur-md border border-white/15 text-white shadow-sm transition cursor-pointer text-xs font-semibold'
        : 'inline-flex items-center gap-1.5 h-9 px-2.5 rounded-lg bg-white hover:bg-surface border border-line text-ink shadow-xs transition cursor-pointer text-xs font-semibold';

    $menuClass = $variant === 'glass'
        ? 'absolute right-0 mt-2 w-40 rounded-xl bg-slate-900/95 backdrop-blur-xl border border-white/15 shadow-xl py-1 z-50 overflow-hidden'
        : 'absolute right-0 mt-2 w-40 rounded-xl bg-white border border-line shadow-lg py-1 z-50 overflow-hidden';

    $itemBase = $variant === 'glass'
        ? 'w-full flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-left transition cursor-pointer '
        : 'w-full flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-left transition cursor-pointer ';

    $itemActive = $variant === 'glass'
        ? 'bg-white/15 text-white font-semibold'
        : 'bg-brand-soft/60 text-brand font-semibold';

    $itemInactive = $variant === 'glass'
        ? 'text-slate-200 hover:bg-white/10 hover:text-white'
        : 'text-ink hover:bg-surface';

    $flags = [
        'pt' => '<svg class="w-4 h-4 rounded-full shrink-0 shadow-xs ring-1 ring-black/10" viewBox="0 0 24 24" aria-hidden="true"><clipPath id="fl-pt"><circle cx="12" cy="12" r="12"/></clipPath><g clip-path="url(#fl-pt)"><rect x="0" y="0" width="9.6" height="24" fill="#006600"/><rect x="9.6" y="0" width="14.4" height="24" fill="#FF0000"/><circle cx="9.6" cy="12" r="4" fill="#FFCC00"/><circle cx="9.6" cy="12" r="2.6" fill="#FFFFFF" stroke="#DA291C" stroke-width="0.9"/></g></svg>',
        'en' => '<svg class="w-4 h-4 rounded-full shrink-0 shadow-xs ring-1 ring-black/10" viewBox="0 0 24 24" aria-hidden="true"><clipPath id="fl-en"><circle cx="12" cy="12" r="12"/></clipPath><g clip-path="url(#fl-en)"><rect width="24" height="24" fill="#012169"/><path d="M0 0L24 24M24 0L0 24" stroke="#FFFFFF" stroke-width="4.5"/><path d="M0 0L24 24M24 0L0 24" stroke="#C8102E" stroke-width="2.2"/><path d="M12 0V24M0 12H24" stroke="#FFFFFF" stroke-width="6.5"/><path d="M12 0V24M0 12H24" stroke="#C8102E" stroke-width="3.6"/></g></svg>',
    ];
@endphp

<div class="relative inline-block text-left" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button type="button"
            @click="open = !open"
            :aria-expanded="open.toString()"
            aria-haspopup="listbox"
            title="{{ $currentLabel }}"
            {{ $attributes->merge(['class' => $buttonClass]) }}>
        {!! $flags[$currentLocale] ?? '' !!}
        <span class="tracking-wide">{{ strtoupper($currentLocale) }}</span>
        <svg class="w-3.5 h-3.5 opacity-70 transition-transform duration-150" :class="open && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
        </svg>
    </button>

    <div x-cloak
         x-show="open"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         role="listbox"
         class="{{ $menuClass }}">
        <form method="POST" action="{{ route('locale.update') }}">
            @csrf
            @foreach($locales as $code => $label)
                <button type="submit"
                        name="locale"
                        value="{{ $code }}"
                        role="option"
                        aria-selected="{{ $currentLocale === $code ? 'true' : 'false' }}"
                        class="{{ $itemBase }} {{ $currentLocale === $code ? $itemActive : $itemInactive }}">
                    {!! $flags[$code] ?? '' !!}
                    <span class="flex-1">{{ $label }}</span>
                    @if($currentLocale === $code)
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/>
                        </svg>
                    @endif
                </button>
            @endforeach
        </form>
    </div>
</div>
