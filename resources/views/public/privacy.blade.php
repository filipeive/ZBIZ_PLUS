@extends('layouts.public')

@section('title', 'Política de Privacidade | ZBizPlus · FDS MULTISERVICES - Soluções de Negócios, Lda')
@section('meta_description', 'Como a FDS MULTISERVICES - Soluções de Negócios, Lda recolhe, protege e trata os dados no sistema ZBizPlus. Nunca vendemos nem partilhamos dados com terceiros.')

@section('content')
<section class="bg-surface border-b border-line py-12 sm:py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 space-y-3">
        <span class="inline-flex items-center rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand">
            Proteção de Dados &amp; Confiança Digital
        </span>
        <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-ink">Política de Privacidade</h1>
        <p class="text-sm text-muted">
            Responsável pelo tratamento: <strong>FDS MULTISERVICES - Soluções de Negócios, Lda</strong> · Última atualização: {{ date('d/m/Y') }}
        </p>
    </div>
</section>

<section class="py-12 sm:py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 space-y-8 text-sm sm:text-base text-muted leading-relaxed">
        <div class="rounded-xl border border-brand/30 bg-brand-soft/60 p-5 text-ink text-sm">
            <strong class="block font-bold mb-1">Compromisso de Confidencialidade:</strong>
            A FDS MULTISERVICES - Soluções de Negócios, Lda <strong>não vende, não aluga e não comercializa</strong> quaisquer dados pessoais, financeiros ou comerciais dos utilizadores e clientes a terceiros, empresas de marketing ou corretoras de dados.
        </div>

        <div class="space-y-2">
            <h2 class="text-lg font-bold text-ink">1. Dados Recolhidos</h2>
            <p>
                Recolhemos apenas os dados estritamente necessários para a prestação do serviço ZBizPlus: identificação da empresa (nome comercial, NUIT quando fornecido, província e cidade), dados do administrador (nome, e-mail e número de telemóvel para envio de credenciais e notificações de licença) e os registos operacionais introduzidos pela própria empresa no uso do sistema (produtos, vendas, despesas e utilizadores).
            </p>
        </div>

        <div class="space-y-2">
            <h2 class="text-lg font-bold text-ink">2. Finalidade do Tratamento</h2>
            <p>Os dados são utilizados exclusivamente para:</p>
            <ul class="list-disc pl-6 space-y-1.5">
                <li>Autenticar utilizadores, gerir permissões e emitir chaves de licença válidas;</li>
                <li>Sincronizar transações entre instalações locais offline-first e a conta da própria empresa na nuvem (<code class="text-xs px-1 py-0.5 bg-surface rounded">https://zbizplus.online</code>);</li>
                <li>Enviar alertas operacionais essenciais (aprovação de conta, validade de licença e suporte técnico);</li>
                <li>Cumprir obrigações legais aplicáveis na República de Moçambique.</li>
            </ul>
        </div>

        <div class="space-y-2">
            <h2 class="text-lg font-bold text-ink">3. Segurança Técnica e Isolamento Multi-Empresa</h2>
            <p>
                Todas as comunicações entre o navegador, os terminais locais e o servidor central utilizam transporte cifrado <strong>HTTPS/TLS</strong> com cabeçalhos de segurança reforçados. As palavras-passe são armazenadas com hashing seguro (bcrypt), os tokens de sincronização são vinculados exclusivamente à respetiva empresa e cada conta opera em ambiente logicamente isolado.
            </p>
        </div>

        <div class="space-y-2">
            <h2 class="text-lg font-bold text-ink">4. Cookies e Sessão</h2>
            <p>
                Utilizamos apenas cookies técnicos essenciais (sessão autenticada, proteção contra CSRF e preferência local de tema claro/escuro), sem cookies publicitários ou rastreadores invasivos de terceiros.
            </p>
        </div>

        <div class="space-y-2">
            <h2 class="text-lg font-bold text-ink">5. Direitos do Titular e Contacto</h2>
            <p>
                A qualquer momento, a empresa titular pode solicitar a retificação, exportação ou encerramento dos seus dados contactando a nossa equipa em Quelimane (Av. Eduardo Mondlane, ao lado da Bana Shop) ou através dos canais protegidos na página de <a href="{{ route('public.contact') }}" class="text-brand font-semibold hover:underline">Contactos</a>.
            </p>
        </div>
    </div>
</section>
@endsection
