@props([
    'variant' => 'light',
    'cmsFooter' => [],
])

@php
    use App\Services\Cms\LandingPageContentService;

    $isAuth = $variant === 'auth';
    $brandName = $cmsFooter['brand_name'] ?? 'ZBIZ';
    $brandAccent = $cmsFooter['brand_accent'] ?? '+';
    $developerCredit = $cmsFooter['developer_credit'] ?? 'FDS MULTISERVICES - Soluções de Negócios, Lda';
    $apkLabel = $cmsFooter['apk_label'] ?? null;
    $apkUrl = $cmsFooter['apk_url'] ?? 'downloads/zbiz-plus.apk';

    $waRawUrl = (string) ($cmsFooter['whatsapp_url'] ?? '258862134230');
    $waDigits = preg_replace('/[^\d]/', '', $waRawUrl) ?: '258862134230';
    $waLabel = $cmsFooter['whatsapp_label'] ?? '+258 86 21 34 230';

    $copyrightYear = max(2026, (int) date('Y'));
@endphp

@if($isAuth)
<footer class="w-full max-w-3xl mx-auto px-4 pb-6 pt-4 text-center text-[11px] text-white/80 space-y-2">
    <p class="font-semibold text-white">FDS MULTISERVICES - Soluções de Negócios, Lda</p>
    <p class="text-white/70">Av. Eduardo Mondlane, ao lado da Bana Shop, Cidade de Quelimane, Zambézia, Moçambique · Empresa registada e documentada em Moçambique</p>
    <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1.5 text-white/80">
        <x-public.protected-contact
            type="whatsapp"
            :value="$waDigits"
            :label="$waLabel"
            icon="fa-brands fa-whatsapp text-emerald-400 mr-1"
            class="hover:text-emerald-300 transition inline-flex items-center"
        />
        <span aria-hidden="true">•</span>
        <x-public.protected-contact
            type="email"
            value="support@zbizplus.online"
            icon="fa-solid fa-life-ring text-sky-400 mr-1"
            class="hover:text-sky-300 transition inline-flex items-center"
        />
        <span aria-hidden="true">•</span>
        <x-public.protected-contact
            type="email"
            value="fdsmultiservices@gmail.com"
            icon="fa-solid fa-envelope text-amber-400 mr-1"
            class="hover:text-amber-300 transition inline-flex items-center"
        />
    </div>
    <nav aria-label="Links institucionais" class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-white/70 pt-1">
        <a href="{{ route('landing') }}" class="hover:text-white hover:underline transition">Página Inicial</a>
        <a href="{{ route('public.about') }}" class="hover:text-white hover:underline transition">Sobre Nós</a>
        <a href="{{ route('public.terms') }}" class="hover:text-white hover:underline transition">Termos de Uso</a>
        <a href="{{ route('public.privacy') }}" class="hover:text-white hover:underline transition">Política de Privacidade</a>
        <a href="{{ route('public.contact') }}" class="hover:text-white hover:underline transition">Contactos</a>
    </nav>
    <p class="text-white/60 pt-1">&copy; {{ $copyrightYear }} FDS Multiservices, Lda. Todos os direitos reservados.</p>
</footer>
@else
<footer class="border-t border-line bg-white text-sm text-muted">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 grid gap-10 md:grid-cols-12">
        <div class="md:col-span-5 space-y-3">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-ink overflow-hidden shrink-0">
                    <img src="{{ asset('favicon.png') }}" alt="{{ $brandName . $brandAccent }}" class="h-6 w-6 object-contain">
                </span>
                <div>
                    <div class="font-bold text-ink text-base leading-tight">
                        {{ $brandName }}<span class="text-brand">{{ $brandAccent }}</span>
                        @if($developerCredit)
                            <span class="font-normal text-xs text-muted ml-1">{{ $developerCredit }}</span>
                        @endif
                    </div>
                    <div class="text-xs font-semibold text-ink/90 mt-0.5">FDS MULTISERVICES - Soluções de Negócios, Lda</div>
                </div>
            </div>
            <p class="text-xs leading-relaxed text-muted">
                Prestação de Serviços de Informática (desenvolvimento de sistemas web e software), Gráfica e Reprografia. Empresa devidamente registada e documentada em Moçambique.
            </p>
            <p class="text-xs text-ink/80">
                <strong class="font-semibold text-ink">Sede:</strong> Av. Eduardo Mondlane, ao lado da Bana Shop, Cidade de Quelimane, Zambézia, Moçambique.
            </p>
        </div>

        <div class="md:col-span-3 space-y-2.5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-ink">Institucional &amp; Legal</h3>
            <ul class="space-y-2 text-xs">
                <li><a href="{{ route('landing') }}" class="hover:text-brand transition-colors">Página Inicial</a></li>
                <li><a href="{{ route('public.about') }}" class="hover:text-brand transition-colors">Sobre Nós</a></li>
                <li><a href="{{ route('public.terms') }}" class="hover:text-brand transition-colors">Termos de Uso</a></li>
                <li><a href="{{ route('public.privacy') }}" class="hover:text-brand transition-colors">Política de Privacidade</a></li>
                <li><a href="{{ route('public.contact') }}" class="hover:text-brand transition-colors">Contactos &amp; Suporte</a></li>
                <li><a href="{{ route('login') }}" class="font-semibold text-brand hover:underline">Entrar no Sistema</a></li>
            </ul>
        </div>

        <div class="md:col-span-4 space-y-2.5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-ink">Atendimento Direto (Anti-Spam)</h3>
            <div class="space-y-2 text-xs">
                <div>
                    <span class="block text-[11px] uppercase tracking-wide text-muted/80">Telefone / WhatsApp</span>
                    <x-public.protected-contact
                        type="whatsapp"
                        :value="$waDigits"
                        :label="$waLabel"
                        class="font-medium text-ink hover:text-brand transition-colors inline-flex items-center gap-1.5"
                    />
                </div>
                <div>
                    <span class="block text-[11px] uppercase tracking-wide text-muted/80">Suporte Técnico</span>
                    <x-public.protected-contact
                        type="email"
                        value="support@zbizplus.online"
                        class="font-medium text-ink hover:text-brand transition-colors"
                    />
                </div>
                <div>
                    <span class="block text-[11px] uppercase tracking-wide text-muted/80">E-mail Institucional</span>
                    <x-public.protected-contact
                        type="email"
                        value="fdsmultiservices@gmail.com"
                        class="font-medium text-ink hover:text-brand transition-colors"
                    />
                </div>
                @if(!empty($apkLabel))
                    <div class="pt-1">
                        <a href="{{ LandingPageContentService::safeUrl($apkUrl) }}" download class="inline-flex items-center gap-1.5 font-semibold text-brand hover:underline">
                            {{ $apkLabel }}
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="border-t border-line bg-surface/60">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-muted">
            <span>&copy; {{ $copyrightYear }} FDS Multiservices, Lda. Todos os direitos reservados.</span>
            <span>Quelimane, Zambézia · República de Moçambique · <a href="{{ url('/sitemap.xml') }}" class="hover:text-ink underline-offset-2 hover:underline">Mapa do Site</a></span>
        </div>
    </div>
</footer>
@endif
