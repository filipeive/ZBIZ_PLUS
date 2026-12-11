@extends('layouts.public')

@section('title', 'Contactos | FDS MULTISERVICES - Soluções de Negócios, Lda · ZBizPlus')
@section('meta_description', 'Entre em contacto com a FDS MULTISERVICES - Soluções de Negócios, Lda em Quelimane, Zambézia. Atendimento de informática, suporte ZBizPlus, gráfica e reprografia.')

@section('content')
<section class="bg-surface border-b border-line py-12 sm:py-16">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-3">
        <span class="inline-flex items-center rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand">
            Atendimento &amp; Suporte Comercial
        </span>
        <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-ink">Contacte a FDS Multiservices</h1>
        <p class="text-base text-muted max-w-2xl">
            Estamos disponíveis para demonstrações do ZBizPlus, instalações offline na sua empresa, suporte técnico e serviços de gráfica e reprografia em Quelimane.
        </p>
    </div>
</section>

<section class="py-12 sm:py-16">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 grid gap-10 lg:grid-cols-12 items-start">
        <div class="lg:col-span-5 space-y-6">
            <div class="rounded-2xl border border-line bg-white p-6 shadow-soft space-y-4">
                <h2 class="text-lg font-bold text-ink">Canais Oficiais da Empresa</h2>

                <div class="space-y-1">
                    <div class="text-xs font-semibold uppercase tracking-wider text-muted">Empresa</div>
                    <p class="text-sm font-semibold text-ink">FDS MULTISERVICES - Soluções de Negócios, Lda</p>
                    <p class="text-xs text-muted">Informática (software/web), Gráfica e Reprografia · Registada em Moçambique</p>
                </div>

                <div class="space-y-1 pt-2 border-t border-line">
                    <div class="text-xs font-semibold uppercase tracking-wider text-muted">Localização Física</div>
                    <p class="text-sm text-ink">Av. Eduardo Mondlane, ao lado da Bana Shop, Cidade de Quelimane, Zambézia, Moçambique</p>
                </div>

                <div class="space-y-1 pt-2 border-t border-line">
                    <div class="text-xs font-semibold uppercase tracking-wider text-muted">Horário Comercial</div>
                    <p class="text-sm text-ink">Segunda a Sexta: 07h30 – 17h30</p>
                    <p class="text-sm text-ink">Sábado: 08h00 – 13h00</p>
                </div>

                <div class="space-y-2 pt-2 border-t border-line">
                    <div class="text-xs font-semibold uppercase tracking-wider text-muted">E-mails Protegidos Contra Bots</div>
                    <div class="space-y-1.5 text-sm">
                        <div>
                            <span class="text-xs text-muted block">Suporte do Sistema:</span>
                            <x-public.protected-contact
                                type="email"
                                value="support@zbizplus.online"
                                class="font-semibold text-brand hover:underline"
                            />
                        </div>
                        <div>
                            <span class="text-xs text-muted block">E-mail Institucional:</span>
                            <x-public.protected-contact
                                type="email"
                                value="fdsmultiservices@gmail.com"
                                class="font-semibold text-ink hover:text-brand hover:underline"
                            />
                        </div>
                    </div>
                </div>

                <div class="pt-3">
                    <x-public.protected-contact
                        type="whatsapp"
                        value="258862134230"
                        label="Falar por WhatsApp (+258 86 21 34 230)"
                        message="Olá FDS Multiservices! Gostaria de saber mais sobre o ZBizPlus."
                        icon="fa-brands fa-whatsapp text-base mr-2"
                        class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-brand hover:bg-brand-dark text-white font-semibold text-sm shadow-sm transition-colors"
                    />
                </div>
            </div>
        </div>

        <div class="lg:col-span-7">
            <div class="rounded-2xl border border-line bg-surface p-6 sm:p-8 shadow-soft space-y-5">
                <div>
                    <h2 class="text-xl font-bold text-ink">Enviar Mensagem Direta</h2>
                    <p class="text-xs text-muted mt-1">
                        Preencha o formulário abaixo. Este canal está protegido contra spam automático (Honeypot + controlo de frequência).
                    </p>
                </div>

                @if(session('success'))
                    <div class="rounded-xl border border-brand/30 bg-brand-soft p-4 text-sm text-brand font-semibold" role="status">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="rounded-xl border border-rose-300 bg-rose-50 p-4 text-xs text-rose-700 space-y-1" role="alert">
                        @foreach($errors->all() as $error)
                            <div>• {{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('public.contact.submit') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_form_ts" value="{{ $formLoadedAt ?? time() }}">

                    {{-- Campo Honeypot invisível para bloqueio automático de bots de spam --}}
                    <div class="hidden" aria-hidden="true">
                        <label for="website_url">Não preencha este campo</label>
                        <input type="text" id="website_url" name="website_url" value="" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="contact_name" class="block text-xs font-semibold text-ink mb-1">Nome Completo *</label>
                            <input type="text" id="contact_name" name="name" value="{{ old('name') }}" required
                                   placeholder="Ex.: João António"
                                   class="w-full px-3.5 py-2.5 rounded-lg bg-white border border-line text-sm text-ink focus:outline-none focus:border-brand focus:ring-2 focus:ring-brand/20">
                        </div>
                        <div>
                            <label for="contact_email" class="block text-xs font-semibold text-ink mb-1">Seu E-mail *</label>
                            <input type="email" id="contact_email" name="email" value="{{ old('email') }}" required
                                   placeholder="seuemail@empresa.co.mz"
                                   class="w-full px-3.5 py-2.5 rounded-lg bg-white border border-line text-sm text-ink focus:outline-none focus:border-brand focus:ring-2 focus:ring-brand/20">
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="contact_phone" class="block text-xs font-semibold text-ink mb-1">Telemóvel / WhatsApp</label>
                            <input type="text" id="contact_phone" name="phone" value="{{ old('phone') }}"
                                   placeholder="+258 84/86 ..."
                                   class="w-full px-3.5 py-2.5 rounded-lg bg-white border border-line text-sm text-ink focus:outline-none focus:border-brand focus:ring-2 focus:ring-brand/20">
                        </div>
                        <div>
                            <label for="contact_subject" class="block text-xs font-semibold text-ink mb-1">Assunto *</label>
                            <input type="text" id="contact_subject" name="subject" value="{{ old('subject') }}" required
                                   placeholder="Ex.: Instalação Offline / Suporte / Orçamento"
                                   class="w-full px-3.5 py-2.5 rounded-lg bg-white border border-line text-sm text-ink focus:outline-none focus:border-brand focus:ring-2 focus:ring-brand/20">
                        </div>
                    </div>

                    <div>
                        <label for="contact_message" class="block text-xs font-semibold text-ink mb-1">Mensagem *</label>
                        <textarea id="contact_message" name="message" rows="5" required
                                  placeholder="Descreva como podemos ajudar a sua empresa..."
                                  class="w-full px-3.5 py-2.5 rounded-lg bg-white border border-line text-sm text-ink focus:outline-none focus:border-brand focus:ring-2 focus:ring-brand/20">{{ old('message') }}</textarea>
                    </div>

                    <button type="submit"
                            class="w-full sm:w-auto px-6 py-3 rounded-lg bg-brand hover:bg-brand-dark text-white font-semibold text-sm shadow-sm transition-colors cursor-pointer">
                        Enviar Mensagem
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
