@extends('layouts.public')

@section('title', 'Sobre Nós | FDS MULTISERVICES - Soluções de Negócios, Lda · ZBizPlus')
@section('meta_description', 'Conheça a FDS MULTISERVICES - Soluções de Negócios, Lda, empresa moçambicana em Quelimane dedicada à Informática, desenvolvimento do software ZBizPlus, Gráfica e Reprografia.')

@section('content')
<section class="bg-surface border-b border-line py-14 sm:py-18">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 space-y-4">
        <span class="inline-flex items-center rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand">
            Identidade Corporativa &amp; Transparência
        </span>
        <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-ink">
            FDS MULTISERVICES - Soluções de Negócios, Lda
        </h1>
        <p class="text-base sm:text-lg text-muted leading-relaxed">
            Empresa moçambicana devidamente registada e documentada em Moçambique, com sede na Cidade de Quelimane, dedicada a impulsionar negócios locais através da tecnologia, gráfica e reprografia profissional.
        </p>
    </div>
</section>

<section class="py-14 sm:py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 space-y-12">
        <div class="grid gap-6 md:grid-cols-3">
            <div class="rounded-xl border border-line bg-white p-6 shadow-soft space-y-2">
                <div class="text-xs font-bold uppercase tracking-wider text-brand">01 · Informática &amp; Software</div>
                <h2 class="text-lg font-bold text-ink">Desenvolvimento de Sistemas Web</h2>
                <p class="text-sm text-muted leading-relaxed">
                    Conceção e manutenção de plataformas empresariais adaptadas à realidade fiscal e operacional de Moçambique, com suporte a operação híbrida e offline-first.
                </p>
            </div>
            <div class="rounded-xl border border-line bg-white p-6 shadow-soft space-y-2">
                <div class="text-xs font-bold uppercase tracking-wider text-brand">02 · Gráfica</div>
                <h2 class="text-lg font-bold text-ink">Serviços Gráficos Profissionais</h2>
                <p class="text-sm text-muted leading-relaxed">
                    Produção gráfica comercial e institucional, materiais de identidade visual, blocos de faturas, livros físicos e impressos para empresas e organizações.
                </p>
            </div>
            <div class="rounded-xl border border-line bg-white p-6 shadow-soft space-y-2">
                <div class="text-xs font-bold uppercase tracking-wider text-brand">03 · Reprografia</div>
                <h2 class="text-lg font-bold text-ink">Atendimento &amp; Documentação</h2>
                <p class="text-sm text-muted leading-relaxed">
                    Reprografia rápida, encadernação, digitalização e apoio documental para estudantes, empreendedores e instituições públicas e privadas na Zambézia.
                </p>
            </div>
        </div>

        <div class="rounded-2xl border border-line bg-surface p-6 sm:p-8 space-y-4">
            <h2 class="text-2xl font-bold text-ink">O Propósito do Sistema ZBizPlus (ZBIZ+)</h2>
            <p class="text-sm sm:text-base text-muted leading-relaxed">
                O <strong>ZBizPlus</strong> nasceu dentro da nossa própria experiência comercial em Quelimane para responder a um desafio real das PMEs moçambicanas: controlar frente de caixa (POS), stock multi-filial, contas a receber (fiados), despesas, folha salarial e apuramento do IVA Modelo A sem depender permanentemente de ligação estável à internet.
            </p>
            <p class="text-sm sm:text-base text-muted leading-relaxed">
                Com arquitetura híbrida (Nuvem segura em <code class="px-1.5 py-0.5 rounded bg-white border border-line text-xs">zbizplus.online</code> e modo local offline-first para Windows e Linux), garantimos continuidade operacional mesmo em quebras de energia ou internet, sincronizando os dados de forma segura e encriptada assim que a ligação é restabelecida.
            </p>
        </div>

        <div class="rounded-2xl border border-line bg-white p-6 sm:p-8 shadow-soft grid gap-6 md:grid-cols-2 items-center">
            <div class="space-y-3">
                <h2 class="text-xl font-bold text-ink">Dados Oficiais &amp; Localização Física</h2>
                <ul class="space-y-2 text-sm text-muted">
                    <li><strong class="text-ink">Denominação Legal:</strong> FDS MULTISERVICES - Soluções de Negócios, Lda</li>
                    <li><strong class="text-ink">Estatuto Jurídico:</strong> Empresa devidamente registada e documentada em Moçambique</li>
                    <li><strong class="text-ink">Endereço Físico:</strong> Av. Eduardo Mondlane, ao lado da Bana Shop, Cidade de Quelimane, Zambézia, Moçambique</li>
                    <li><strong class="text-ink">Domínio Oficial:</strong> https://zbizplus.online</li>
                </ul>
            </div>
            <div class="flex flex-col sm:flex-row md:flex-col gap-3">
                <a href="{{ route('login') }}" class="inline-flex justify-center items-center px-5 py-3 rounded-lg bg-brand hover:bg-brand-dark text-white font-semibold text-sm transition-colors">
                    Entrar no Sistema ZBizPlus
                </a>
                <a href="{{ route('public.contact') }}" class="inline-flex justify-center items-center px-5 py-3 rounded-lg border border-line hover:border-ink/40 text-ink font-semibold text-sm transition-colors">
                    Falar com a Nossa Equipa
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
