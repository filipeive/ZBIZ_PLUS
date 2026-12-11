@extends('layouts.public')

@section('title', 'Termos de Uso | ZBizPlus · FDS MULTISERVICES - Soluções de Negócios, Lda')
@section('meta_description', 'Termos de Uso da plataforma ZBizPlus, licenciamento, responsabilidades do utilizador e jurisdição na República de Moçambique.')

@section('content')
<section class="bg-surface border-b border-line py-12 sm:py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 space-y-3">
        <span class="inline-flex items-center rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand">
            Documento Legal · República de Moçambique
        </span>
        <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-ink">Termos de Uso do ZBizPlus</h1>
        <p class="text-sm text-muted">
            Titular da plataforma: <strong>FDS MULTISERVICES - Soluções de Negócios, Lda</strong> · Última atualização: {{ date('d/m/Y') }}
        </p>
    </div>
</section>

<section class="py-12 sm:py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 space-y-8 text-sm sm:text-base text-muted leading-relaxed">
        <div class="space-y-2">
            <h2 class="text-lg font-bold text-ink">1. Aceitação e Identificação das Partes</h2>
            <p>
                Estes Termos de Uso regulam o acesso e a utilização da plataforma de gestão comercial e empresarial <strong>ZBizPlus (ZBIZ+)</strong>, disponibilizada em <strong>https://zbizplus.online</strong> e nas suas instalações locais (offline/híbrida), operada pela <strong>FDS MULTISERVICES - Soluções de Negócios, Lda</strong>, empresa devidamente registada e documentada na República de Moçambique, com sede na Av. Eduardo Mondlane, ao lado da Bana Shop, Cidade de Quelimane, Zambézia. Ao registar uma conta, ativar uma licença ou aceder ao sistema, o cliente aceita integralmente estas condições.
            </p>
        </div>

        <div class="space-y-2">
            <h2 class="text-lg font-bold text-ink">2. Objeto e Modalidades de Licenciamento</h2>
            <p>
                O ZBizPlus destina-se exclusivamente à gestão lícita de atividades comerciais, retalho, farmácias, restaurantes, gráficas, reprografias e prestação de serviços. O acesso é concedido mediante subscrição ativa (mensal, semestral ou anual) ou chave de licença oficial emitida pelo painel central para operação na Nuvem, modo Híbrido ou servidor local Offline-First.
            </p>
        </div>

        <div class="space-y-2">
            <h2 class="text-lg font-bold text-ink">3. Contas, Credenciais e Segurança</h2>
            <p>
                Cada empresa cliente é responsável pela confidencialidade das suas palavras-passe, chaves de licença e tokens de sincronização, bem como pelas operações realizadas pelos utilizadores internos criados na sua conta (administradores, gerentes e operadores de caixa). Qualquer suspeita de uso não autorizado deve ser comunicada de imediato através da página de <a href="{{ route('public.contact') }}" class="text-brand font-semibold hover:underline">Contactos</a>.
            </p>
        </div>

        <div class="space-y-2">
            <h2 class="text-lg font-bold text-ink">4. Responsabilidades Comerciais e Fiscais do Cliente</h2>
            <p>
                A exatidão dos preços, taxas de imposto, descrições de produtos, registos de caixa e documentos emitidos é de inteira responsabilidade da empresa utilizadora. O ZBizPlus disponibiliza ferramentas técnicas de apoio contabilístico e cálculo do IVA, competindo ao cliente e ao seu contabilista a validação legal perante a Autoridade Tributária de Moçambique.
            </p>
        </div>

        <div class="space-y-2">
            <h2 class="text-lg font-bold text-ink">5. Propriedade Intelectual</h2>
            <p>
                Todo o código-fonte, interface, marca ZBizPlus (ZBIZ+), logótipos, scripts de instalação e documentação técnica pertencem exclusivamente à <strong>FDS MULTISERVICES - Soluções de Negócios, Lda</strong>. É proibida a cópia não autorizada, engenharia reversa, redistribuição comercial ou remoção dos avisos de licença sem autorização escrita. Os dados comerciais inseridos pelo cliente continuam a ser de sua propriedade exclusiva.
            </p>
        </div>

        <div class="space-y-2">
            <h2 class="text-lg font-bold text-ink">6. Disponibilidade, Suspensão e Encerramento</h2>
            <p>
                Empenhamo-nos em manter o serviço online disponível e seguro com encriptação HTTPS e cópias de segurança regulares. Reservamo-nos o direito de suspender temporariamente contas em situação de incumprimento prolongado da subscrição, tentativa de violação de segurança ou utilização ilícita da plataforma.
            </p>
        </div>

        <div class="space-y-2">
            <h2 class="text-lg font-bold text-ink">7. Lei Aplicável e Jurisdição</h2>
            <p>
                Estes Termos de Uso são regidos e interpretados em conformidade com a legislação em vigor na <strong>República de Moçambique</strong>. Para dirimir quaisquer litígios emergentes da utilização do ZBizPlus, as partes elegem o foro competente da Cidade de Quelimane, Província da Zambézia, Moçambique.
            </p>
        </div>
    </div>
</section>
@endsection
