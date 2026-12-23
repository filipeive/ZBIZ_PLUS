<?php

namespace App\Services\Cms;

use App\Models\LandingSection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class LandingPageContentService
{
    public const CACHE_KEY = 'landing_page_sections_v1';

    /**
     * Definições estruturais e conteúdos iniciais de todas as secções da página Welcome.
     */
    public function defaults(): array
    {
        return [
            'seo' => [
                'title' => 'Metadados & SEO',
                'description' => 'Título da página e descrição exibida nos motores de busca e partilhas.',
                'sort_order' => 1,
                'is_visible' => true,
                'content' => [
                    'title' => 'ZBIZ+ | Sistema de gestão para comércio, farmácias e serviços em Moçambique',
                    'meta_description' => 'Frente de caixa, stock, fiados, M-Pesa e e-Mola, IVA Modelo A e lotes FEFO num só sistema. Funciona no computador e no telemóvel, com ou sem internet.',
                ],
            ],
            'topbar' => [
                'title' => 'Barra Superior',
                'description' => 'Faixa discreta no topo com localização, atalhos Mobile e contacto WhatsApp.',
                'sort_order' => 2,
                'is_visible' => true,
                'content' => [
                    'location_prefix' => 'Sistema de gestão em',
                    'location_highlight' => 'Moçambique',
                    'location_suffix' => '· Computador, Android e iPhone',
                    'android_label' => 'App Android (APK)',
                    'ios_label' => 'iPhone & iPad',
                    'whatsapp_label' => 'WhatsApp: +258 86 21 34 230',
                    'whatsapp_url' => 'https://wa.me/258862134230',
                ],
            ],
            'header' => [
                'title' => 'Cabeçalho & Navegação',
                'description' => 'Marca, rótulos do menu de navegação e botões de acesso/registo.',
                'sort_order' => 3,
                'is_visible' => true,
                'content' => [
                    'brand_name' => 'ZBIZ',
                    'brand_accent' => '+',
                    'brand_subtitle' => 'Gestão & POS',
                    'nav_features' => 'Funcionalidades',
                    'nav_segments' => 'Segmentos',
                    'nav_app' => 'Aplicação',
                    'nav_app_badge' => 'Android & iOS',
                    'nav_plans' => 'Planos e Preços',
                    'nav_trial' => 'Experimente Grátis',
                    'nav_faq' => 'Perguntas',
                    'login_label' => 'Entrar',
                    'register_label' => 'Experimente grátis',
                    'dashboard_label' => 'Abrir painel',
                ],
            ],
            'hero' => [
                'title' => 'Secção Principal (Hero)',
                'description' => 'Título principal, subtítulo, botões de ação, garantias e botões de app mobile.',
                'sort_order' => 4,
                'is_visible' => true,
                'content' => [
                    'badge' => 'Feito para Moçambique · M-Pesa · e-Mola · IVA Modelo A · ANARME',
                    'headline' => 'O sistema de gestão simples para vender, controlar o stock e fechar a caixa.',
                    'subheadline' => 'Controle vendas, stock multi-filial, fiados, lotes FEFO e faturas num único lugar. Receba em M-Pesa, e-Mola, POS e numerário e apure o IVA Modelo A — no computador e no telemóvel, mesmo sem internet.',
                    'primary_cta_label' => 'Experimente grátis agora',
                    'secondary_cta_label' => 'Ver planos e preços',
                    'checks' => [
                        'Sem cartão de crédito',
                        'Credenciais por SMS (+258)',
                        'Funciona offline',
                    ],
                    'mobile_heading' => 'Disponível também como aplicação para telemóvel e tablet:',
                    'android_sub' => 'Descarregar APK',
                    'android_label' => 'App Android',
                    'android_url' => 'downloads/zbiz-plus.apk',
                    'ios_sub' => 'Instalar no Safari',
                    'ios_label' => 'iPhone & iPad',
                ],
            ],
            'hero_receipts' => [
                'title' => 'Talão Interativo do Hero',
                'description' => 'Os 3 modos do cartão de demonstração (Venda Loja, Farmácia FEFO e Fecho Cego Z).',
                'sort_order' => 5,
                'is_visible' => true,
                'content' => [
                    'tab_retail' => 'Venda Loja',
                    'tab_pharmacy' => 'Farmácia FEFO',
                    'tab_shift' => 'Fecho Cego Z',
                    'retail' => [
                        'store_name' => 'FERRAGENS ZAMBÉZIA',
                        'subtitle' => 'NUIT: 400987654 · Talão #1094',
                        'items' => [
                            ['label' => '2 × Cimento 50 kg', 'price' => '1.240,00', 'meta' => ''],
                            ['label' => '1 × Pregos 3" 1 kg', 'price' => '110,00', 'meta' => ''],
                            ['label' => '1 × Fita métrica 5 m', 'price' => '150,00', 'meta' => ''],
                        ],
                        'tax_label' => 'IVA Incluído (16%)',
                        'tax_value' => '206,90 MT',
                        'total_label' => 'Total',
                        'total_value' => '1.500,00 MT',
                        'payment_label' => 'Pago em',
                        'payment_value' => 'M-Pesa',
                        'footer_left' => 'Stock abatido',
                        'footer_right' => '● Sincronizado',
                    ],
                    'pharmacy' => [
                        'store_name' => 'FARMÁCIA CENTRAL',
                        'subtitle' => 'ANARME · Dispensação FEFO #2041',
                        'items' => [
                            ['label' => '2 × Amoxicilina 500mg', 'price' => '360,00', 'meta' => 'Lote: MZ-0927 · Val: 11/2027 (FEFO)'],
                            ['label' => '1 × Paracetamol 500mg', 'price' => '120,00', 'meta' => 'Lote: AN-1128 · Isento Art. 9.º CIVA'],
                        ],
                        'tax_label' => 'Enquadramento',
                        'tax_value' => 'Isento IVA (0%)',
                        'total_label' => 'Total',
                        'total_value' => '480,00 MT',
                        'payment_label' => 'Pago em',
                        'payment_value' => 'e-Mola / POS',
                        'footer_left' => 'Lotes verificados',
                        'footer_right' => '● Sem expirados',
                    ],
                    'shift' => [
                        'store_name' => 'TALÃO Z · FECHO CEGO',
                        'subtitle' => 'Turno #104 · Operador: Caixa 01',
                        'items' => [
                            ['label' => 'Numerário contado:', 'price' => '24.850,00', 'meta' => ''],
                            ['label' => 'M-Pesa conciliado:', 'price' => '18.400,00', 'meta' => ''],
                            ['label' => 'e-Mola / POS:', 'price' => '9.200,00', 'meta' => ''],
                        ],
                        'tax_label' => '',
                        'tax_value' => '',
                        'total_label' => 'Total Turno',
                        'total_value' => '52.450,00 MT',
                        'payment_label' => 'Diferença de Caixa',
                        'payment_value' => '0,00 MT (Certo)',
                        'footer_left' => 'Conferência cega auditada',
                        'footer_right' => '',
                    ],
                ],
            ],
            'indicators' => [
                'title' => 'Indicadores Operacionais',
                'description' => 'Faixa com os 4 destaques técnicos logo abaixo do Hero.',
                'sort_order' => 6,
                'is_visible' => true,
                'content' => [
                    'items' => [
                        ['value' => '80mm & A4', 'description' => 'Talões térmicos, faturas e cotações em PDF', 'accent' => false],
                        ['value' => '100% Offline', 'description' => 'Continua a vender mesmo quando a internet cai', 'accent' => true],
                        ['value' => 'CIVA 16%', 'description' => 'Isenções Art. 9.º e mapa Modelo A para a AT', 'accent' => false],
                        ['value' => 'Web + Mobile', 'description' => 'Computador, APK Android e iPhone/iPad', 'accent' => false],
                    ],
                ],
            ],
            'features' => [
                'title' => 'Funcionalidades (Pilares)',
                'description' => 'Bloco dos 6 pilares principais do sistema.',
                'sort_order' => 7,
                'is_visible' => true,
                'content' => [
                    'eyebrow' => 'Gestão Integrada',
                    'title' => 'Do balcão ao imposto, os dados ficam ligados',
                    'subtitle' => 'Cada venda actualiza o stock, a caixa e o mapa de IVA automaticamente. Não há segunda digitação nem folhas de cálculo soltas.',
                    'items' => [
                        [
                            'number' => '01',
                            'title' => 'Frente de caixa (POS)',
                            'description' => 'Venda com leitor de código de barras ou com a câmara do telemóvel. Imprima talões de 80 mm ou 58 mm e faturas A4, e converta cotações em vendas com um clique.',
                        ],
                        [
                            'number' => '02',
                            'title' => 'Stock, compras e filiais',
                            'description' => 'Veja o stock de cada loja ou armazém, registe compras a fornecedores, transfira mercadoria entre filiais e receba avisos de stock mínimo. O Kardex guarda todas as movimentações.',
                        ],
                        [
                            'number' => '03',
                            'title' => 'Caixa e fecho cego Z',
                            'description' => 'Numerário, M-Pesa, e-Mola e POS na mesma venda. No fecho cego, o operador conta a gaveta sem ver o valor esperado, e o sistema mostra a diferença no talão Z.',
                        ],
                        [
                            'number' => '04',
                            'title' => 'Clientes, cotações e fiados',
                            'description' => 'Defina limite de crédito por cliente, registe pagamentos parciais ou totais com recibo de amortização e acompanhe a conta corrente de cada devedor.',
                        ],
                        [
                            'number' => '05',
                            'title' => 'Lotes, validades e FEFO',
                            'description' => 'O lote que vence primeiro sai primeiro (FEFO). Alertas preventivos aos 30, 60 e 90 dias e bloqueio de lotes expirados para farmácias e produtos perecíveis.',
                        ],
                        [
                            'number' => '06',
                            'title' => 'IVA Modelo A e Backups',
                            'description' => 'Taxa de 16% e isenções do artigo 9.º do CIVA, com o mapa Modelo A em PDF pronto para a AT. Cada ação fica registada por utilizador com cópias de segurança na nuvem.',
                        ],
                    ],
                ],
            ],
            'segments' => [
                'title' => 'Segmentos Atendidos',
                'description' => 'Abas interativas por tipo de negócio e cartão lateral de arranque.',
                'sort_order' => 8,
                'is_visible' => true,
                'content' => [
                    'eyebrow' => 'Segmentos Atendidos',
                    'title' => 'Feito para o seu tipo de negócio',
                    'subtitle' => 'Escolha o seu ramo para ver como o sistema se adapta à sua operação.',
                    'items' => [
                        [
                            'key' => 'retail',
                            'tab_label' => 'Comércio, mercearias e ferragens',
                            'badge' => 'Retalho & Grossistas',
                            'title' => 'Lojas, supermercados, ferragens e distribuidoras',
                            'description' => 'Um produto com código de barras vende-se em segundos no balcão. Quem compra a crédito fica registado com limite, e a mercadoria passa do armazém para a loja com rasto de cada transferência.',
                            'bullets' => [
                                'Fiados com limite de crédito e recibos de amortização',
                                'Stock por loja, alertas de rutura e transferências entre filiais',
                                'Fecho cego de caixa no fim do turno (Talão Z)',
                            ],
                        ],
                        [
                            'key' => 'pharmacy',
                            'tab_label' => 'Farmácias e clínicas',
                            'badge' => 'Saúde & ANARME',
                            'title' => 'Farmácias, drogarias e clínicas',
                            'description' => 'O sistema escolhe na venda o lote com a validade mais próxima (FEFO) e impede a saída de lotes expirados. Vem com um catálogo inicial de 63 medicamentos essenciais e aplica a isenção de IVA do artigo 9.º.',
                            'bullets' => [
                                'Lotes e validades com alertas aos 30, 60 e 90 dias',
                                'Registo de receitas médicas e controlo de psicotrópicos',
                                'Mapa de IVA Modelo A com isenções do artigo 9.º do CIVA',
                            ],
                        ],
                        [
                            'key' => 'restaurant',
                            'tab_label' => 'Restaurantes, bares e cafés',
                            'badge' => 'Restauração & Lazer',
                            'title' => 'Restaurantes, bares, pastelarias e take-away',
                            'description' => 'Controle o mapa de mesas livres e ocupadas em tempo real, registe pedidos pelo telemóvel e envie diretamente para o ecrã da cozinha (KDS), sem papel perdido entre o salão e o balcão.',
                            'bullets' => [
                                'Mapa de mesas e comandas eletrónicas no telemóvel',
                                'Monitor de preparação na cozinha (KDS) em tempo real',
                                'Pagamento rápido em M-Pesa, e-Mola, POS e numerário',
                            ],
                        ],
                        [
                            'key' => 'services',
                            'tab_label' => 'Serviços, gráficas e oficinas',
                            'badge' => 'Serviços & Produção',
                            'title' => 'Prestadores de serviços, gráficas, reprografias e oficinas',
                            'description' => 'Envie a cotação em PDF, converta-a em fatura quando o cliente aceita e acompanhe o que falta receber. Nas gráficas e reprografias, abate automaticamente papel, tintas e consumíveis.',
                            'bullets' => [
                                'Cotações em PDF com conversão direta em venda',
                                'Conta corrente por cliente e pagamentos parciais',
                                'Despesas operacionais e folha de salários no mesmo sistema',
                            ],
                        ],
                    ],
                    'side_eyebrow' => 'Comece hoje',
                    'side_title' => 'Ambiente pré-configurado para a sua área',
                    'side_description' => 'Ao criar a sua conta, o ZBIZ+ ativa automaticamente as categorias, unidades e relatórios recomendados para o seu segmento.',
                    'side_cta_label' => 'Experimente grátis neste segmento',
                    'side_footer_prefix' => 'Também atendemos',
                    'side_footer_highlight' => 'autopeças, informática, salões, papelarias e moda',
                    'side_whatsapp_label' => 'WhatsApp (+258 86 213 4230)',
                    'side_whatsapp_url' => 'https://wa.me/258862134230',
                ],
            ],
            'mobile_app' => [
                'title' => 'Aplicação Android & iOS',
                'description' => 'Secção explicativa do APK Android, WebApp iOS e funcionamento offline.',
                'sort_order' => 9,
                'is_visible' => true,
                'content' => [
                    'eyebrow' => 'Mobilidade Total',
                    'title' => 'No computador e no telemóvel (Android e iOS)',
                    'paragraph_1' => 'No Android, descarregue o instalador APK e abra a aplicação como qualquer outra. No iPhone / iPad e no computador, instala-se diretamente a partir do navegador.',
                    'paragraph_2' => 'No telemóvel, a câmara lê códigos de barras e o dono acompanha as vendas de cada filial em tempo real. Se a internet falhar, as vendas continuam e sincronizam quando ela voltar.',
                    'android_cta_label' => 'Descarregar para Android (APK)',
                    'android_url' => 'downloads/zbiz-plus.apk',
                    'android_card_title' => 'Android (Telemóvel e Tablet)',
                    'android_card_badge' => 'APK Oficial',
                    'android_steps' => [
                        'Descarregue o ficheiro APK no botão ao lado.',
                        'Abra o ficheiro e, se o Android pedir, permita a instalação desta origem.',
                        'Toque em Instalar e abra o ZBIZ+ no seu ecrã principal.',
                    ],
                    'ios_card_title' => 'iPhone e iPad (Apple iOS)',
                    'ios_card_badge' => 'WebApp iOS',
                    'ios_steps' => [
                        'Abra o ZBIZ+ no navegador Safari do seu iPhone ou iPad.',
                        'Toque no ícone Partilhar na barra inferior.',
                        'Escolha “Adicionar ao ecrã principal” para usar em ecrã inteiro.',
                    ],
                ],
            ],
            'plans' => [
                'title' => 'Planos, Preços e Comparação',
                'description' => 'Cartões dos 4 planos em Meticais e linhas da tabela comparativa.',
                'sort_order' => 10,
                'is_visible' => true,
                'content' => [
                    'eyebrow' => 'Transparência Total',
                    'title' => 'Planos e preços em Meticais',
                    'subtitle' => 'Todos os planos incluem a aplicação Android e iOS, actualizações automáticas e suporte técnico local.',
                    'cycle_monthly_label' => 'Mensal',
                    'cycle_semiannual_label' => 'Semestral · −10%',
                    'cycle_annual_label' => 'Anual · −20%',
                    'cards' => [
                        [
                            'slug' => 'starter',
                            'sector' => '',
                            'name' => 'ZBIZ Starter',
                            'description' => 'Bancas, mercearias e lojas individuais.',
                            'monthly_price' => 1250,
                            'badge' => '',
                            'featured' => false,
                            'cta_label' => 'Experimente grátis',
                            'features' => [
                                '1 loja e até 2 utilizadores',
                                'Frente de caixa e talão 80 mm',
                                'Fecho cego de caixa',
                                'Até 500 produtos',
                                'App Android e iOS incluída',
                            ],
                        ],
                        [
                            'slug' => 'pro',
                            'sector' => '',
                            'name' => 'ZBIZ Pro',
                            'description' => 'Comércio, gráficas e serviços em crescimento.',
                            'monthly_price' => 2950,
                            'badge' => '',
                            'featured' => false,
                            'cta_label' => 'Experimente grátis',
                            'features' => [
                                'Até 2 lojas e 5 utilizadores',
                                'Fiados, cotações e clientes',
                                'Fornecedores, compras e despesas',
                                'Mapa de IVA Modelo A',
                                'App Android e iOS incluída',
                            ],
                        ],
                        [
                            'slug' => 'pharmacy_plus',
                            'sector' => 'pharmacy',
                            'name' => 'Pharmacy+',
                            'description' => 'Farmácias, clínicas e drogarias.',
                            'monthly_price' => 4500,
                            'badge' => 'RECOMENDADO',
                            'featured' => true,
                            'cta_label' => 'Experimente grátis',
                            'features' => [
                                'Até 2 filiais',
                                'Lotes, validades e FEFO',
                                'Receitas e psicotrópicos',
                                'Isenções do artigo 9.º e Modelo A',
                                'App Android e iOS incluída',
                            ],
                        ],
                        [
                            'slug' => 'business',
                            'sector' => '',
                            'name' => 'ZBIZ Business',
                            'description' => 'Redes comerciais e distribuidoras.',
                            'monthly_price' => 5500,
                            'badge' => '',
                            'featured' => false,
                            'cta_label' => 'Experimente grátis',
                            'features' => [
                                'Até 5 filiais e 15 utilizadores',
                                'Transferências entre filiais',
                                'Cópias de segurança na nuvem',
                                'Artigos e faturação sem limite',
                                'App Android e iOS incluída',
                            ],
                        ],
                    ],
                    'comparison_title' => 'Comparação de recursos incluídos',
                    'comparison_rows' => [
                        ['feature' => 'Aplicação Android (APK), iPhone/iPad e Computador', 'starter' => 'Sim', 'pro' => 'Sim', 'pharmacy_plus' => 'Sim', 'business' => 'Sim'],
                        ['feature' => 'Frente de caixa POS offline, fecho cego e pagamentos móveis', 'starter' => 'Sim', 'pro' => 'Sim', 'pharmacy_plus' => 'Sim', 'business' => 'Sim'],
                        ['feature' => 'Fiados, cotações em PDF, compras e fornecedores', 'starter' => '—', 'pro' => 'Sim', 'pharmacy_plus' => 'Sim', 'business' => 'Sim'],
                        ['feature' => 'Mapa de IVA Modelo A (AT Moçambique)', 'starter' => '—', 'pro' => 'Sim', 'pharmacy_plus' => 'Sim', 'business' => 'Sim'],
                        ['feature' => 'Lotes, FEFO, catálogo ANARME e alertas de validade', 'starter' => '—', 'pro' => '—', 'pharmacy_plus' => 'Sim', 'business' => 'Sim'],
                        ['feature' => 'Transferências entre filiais e cópias de segurança na nuvem', 'starter' => '—', 'pro' => '—', 'pharmacy_plus' => 'Sim', 'business' => 'Sim'],
                    ],
                ],
            ],
            'trial_cta' => [
                'title' => 'Formulário Experimente Grátis',
                'description' => 'Chamada final e formulário rápido de escolha de segmento e plano.',
                'sort_order' => 11,
                'is_visible' => true,
                'content' => [
                    'eyebrow' => 'Experimente Grátis',
                    'title' => 'Teste com os dados da sua empresa',
                    'description' => 'Crie a conta de teste em um minuto. Enviamos as credenciais por SMS e e-mail, com categorias já configuradas para o seu segmento. Se preferir ajuda na instalação, a nossa equipa responde no WhatsApp.',
                    'whatsapp_label' => 'Falar no WhatsApp: (+258) 86 213 4230',
                    'whatsapp_number' => '258862134230',
                    'whatsapp_message' => 'Olá Fdsmultiservices, quero experimentar o sistema ZBIZ+ na minha empresa.',
                    'sector_label' => 'Segmento da empresa',
                    'plan_label' => 'Plano a testar',
                    'submit_label' => 'Criar conta de teste grátis',
                ],
            ],
            'faq' => [
                'title' => 'Perguntas Frequentes (FAQ)',
                'description' => 'Lista de perguntas e respostas apresentadas em formato acordeão.',
                'sort_order' => 12,
                'is_visible' => true,
                'content' => [
                    'title' => 'Perguntas frequentes',
                    'items' => [
                        [
                            'question' => 'Funciona sem internet?',
                            'answer' => 'Sim. A frente de caixa continua a vender e os dados sincronizam quando a ligação regressa.',
                        ],
                        [
                            'question' => 'Como funciona a aplicação no telemóvel Android e no iPhone?',
                            'answer' => 'No Android pode descarregar diretamente o instalador APK nesta página. No iPhone ou iPad, basta abrir no Safari e escolher "Adicionar ao ecrã principal".',
                        ],
                        [
                            'question' => 'Preciso de comprar um leitor de código de barras?',
                            'answer' => 'Não é obrigatório. Pode usar a câmara do telemóvel. Se vender muito, um leitor USB acelera o balcão e funciona com o sistema.',
                        ],
                        [
                            'question' => 'Posso mudar de plano mais tarde?',
                            'answer' => 'Sim. Os dados e o histórico mantêm-se quando passa para um plano com mais filiais ou módulos.',
                        ],
                        [
                            'question' => 'Quem presta o suporte?',
                            'answer' => 'A Fdsmultiservices, a equipa que desenvolve o sistema, por WhatsApp e e-mail.',
                        ],
                    ],
                ],
            ],
            'footer' => [
                'title' => 'Rodapé',
                'description' => 'Créditos da marca, link para APK, telefone, e-mail e copyright.',
                'sort_order' => 13,
                'is_visible' => true,
                'content' => [
                    'brand_name' => 'ZBIZ',
                    'brand_accent' => '+',
                    'developer_credit' => '· FDS MULTISERVICES - Soluções de Negócios, Lda',
                    'apk_label' => 'App Android (APK)',
                    'apk_url' => 'downloads/zbiz-plus.apk',
                    'whatsapp_label' => '+258 86 21 34 230',
                    'whatsapp_url' => 'https://wa.me/258862134230',
                    'email_label' => 'support@zbizplus.online',
                    'email_url' => 'mailto:support@zbizplus.online',
                    'copyright_brand' => 'FDS Multiservices, Lda. Todos os direitos reservados.',
                ],
            ],
        ];
    }

    /**
     * Garante que todas as secções padrão existem na base de dados.
     */
    public function seedDefaults(bool $overwrite = false): void
    {
        if (!Schema::hasTable('landing_sections')) {
            return;
        }

        foreach ($this->defaults() as $key => $meta) {
            if ($overwrite) {
                LandingSection::updateOrCreate(
                    ['section_key' => $key],
                    [
                        'title' => $meta['title'],
                        'description' => $meta['description'],
                        'content' => $meta['content'],
                        'is_visible' => $meta['is_visible'],
                        'sort_order' => $meta['sort_order'],
                    ]
                );
            } else {
                LandingSection::firstOrCreate(
                    ['section_key' => $key],
                    [
                        'title' => $meta['title'],
                        'description' => $meta['description'],
                        'content' => $meta['content'],
                        'is_visible' => $meta['is_visible'],
                        'sort_order' => $meta['sort_order'],
                    ]
                );
            }
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Retorna o conteúdo formatado e em cache para renderização na página pública welcome.
     */
    public function getAllForWelcome(?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();
        $defaults = $this->defaults();

        if ($locale === 'en') {
            $english = LandingPageEnglishDefaults::all();
            try {
                if (Schema::hasTable('landing_sections')) {
                    $visibility = LandingSection::pluck('is_visible', 'section_key');
                    foreach ($english as $key => &$section) {
                        if ($visibility->has($key)) {
                            $section['is_visible'] = (bool) $visibility->get($key);
                        }
                    }
                    unset($section);
                }
            } catch (Throwable) {
                // Keep English defaults visible if DB is unavailable.
            }

            return $english;
        }

        try {
            if (!Schema::hasTable('landing_sections')) {
                return $this->formatDefaultsOnly($defaults);
            }

            return Cache::remember(self::CACHE_KEY, now()->addMinutes(30), function () use ($defaults) {
                $rows = LandingSection::all()->keyBy('section_key');
                $resolved = [];

                foreach ($defaults as $key => $meta) {
                    $row = $rows->get($key);
                    $stored = $row && is_array($row->content) ? $row->content : [];
                    $merged = $this->mergeSectionContent($meta['content'], $stored);
                    $merged['is_visible'] = $row ? (bool) $row->is_visible : (bool) $meta['is_visible'];
                    $resolved[$key] = $merged;
                }

                return $resolved;
            });
        } catch (Throwable) {
            return $this->formatDefaultsOnly($defaults);
        }
    }

    /**
     * Lista todas as secções estruturadas para o editor do Owner CMS.
     */
    public function getAllForEditor(): array
    {
        if (Schema::hasTable('landing_sections')) {
            $this->seedDefaults(false);
        }

        $defaults = $this->defaults();
        $rows = Schema::hasTable('landing_sections')
            ? LandingSection::with('editor:id,name')->orderBy('sort_order')->get()->keyBy('section_key')
            : collect();

        $sections = [];
        foreach ($defaults as $key => $meta) {
            $row = $rows->get($key);
            $stored = $row && is_array($row->content) ? $row->content : [];

            $sections[$key] = [
                'section_key' => $key,
                'title' => $row?->title ?? $meta['title'],
                'description' => $row?->description ?? $meta['description'],
                'sort_order' => $row?->sort_order ?? $meta['sort_order'],
                'is_visible' => $row ? (bool) $row->is_visible : (bool) $meta['is_visible'],
                'updated_at' => $row?->updated_at,
                'editor_name' => $row?->editor?->name,
                'content' => $this->mergeSectionContent($meta['content'], $stored),
            ];
        }

        return $sections;
    }

    public function saveSection(string $sectionKey, array $content, bool $isVisible, ?int $userId = null): LandingSection
    {
        $defaults = $this->defaults();
        if (!isset($defaults[$sectionKey])) {
            throw new \InvalidArgumentException("Secção CMS desconhecida: {$sectionKey}");
        }

        $meta = $defaults[$sectionKey];
        $merged = $this->mergeSectionContent($meta['content'], $content);

        $section = LandingSection::updateOrCreate(
            ['section_key' => $sectionKey],
            [
                'title' => $meta['title'],
                'description' => $meta['description'],
                'sort_order' => $meta['sort_order'],
                'content' => $merged,
                'is_visible' => $isVisible,
                'updated_by' => $userId,
            ]
        );

        Cache::forget(self::CACHE_KEY);

        return $section;
    }

    public function resetSection(string $sectionKey, ?int $userId = null): LandingSection
    {
        $defaults = $this->defaults();
        if (!isset($defaults[$sectionKey])) {
            throw new \InvalidArgumentException("Secção CMS desconhecida: {$sectionKey}");
        }

        $meta = $defaults[$sectionKey];
        $section = LandingSection::updateOrCreate(
            ['section_key' => $sectionKey],
            [
                'title' => $meta['title'],
                'description' => $meta['description'],
                'sort_order' => $meta['sort_order'],
                'content' => $meta['content'],
                'is_visible' => $meta['is_visible'],
                'updated_by' => $userId,
            ]
        );

        Cache::forget(self::CACHE_KEY);

        return $section;
    }

    public function resetAll(?int $userId = null): void
    {
        foreach ($this->defaults() as $key => $meta) {
            LandingSection::updateOrCreate(
                ['section_key' => $key],
                [
                    'title' => $meta['title'],
                    'description' => $meta['description'],
                    'sort_order' => $meta['sort_order'],
                    'content' => $meta['content'],
                    'is_visible' => $meta['is_visible'],
                    'updated_by' => $userId,
                ]
            );
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Neutraliza esquemas inseguros (javascript:, data:, vbscript:) em URLs editáveis do CMS.
     */
    public static function safeUrl(?string $url, string $fallback = '#'): string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return $fallback;
        }

        // Remover caracteres de controlo e espaços antes de verificar o esquema
        $normalized = preg_replace('/[\x00-\x20\x7f]+/', '', $url) ?? '';
        if ($normalized === '') {
            return $fallback;
        }

        $lower = strtolower($normalized);
        foreach (['javascript:', 'data:', 'vbscript:'] as $dangerous) {
            if (str_starts_with($lower, $dangerous)) {
                return $fallback;
            }
        }

        if (str_starts_with($normalized, '#') || str_starts_with($normalized, '/')) {
            return $normalized;
        }

        if (preg_match('/^(https?:|mailto:|tel:)/i', $normalized)) {
            return $normalized;
        }

        // Caminho relativo de ficheiro estático (ex: downloads/zbiz-plus.apk), sem esquema com ":"
        if (!str_contains($normalized, ':')) {
            return asset(ltrim($normalized, '/'));
        }

        return $fallback;
    }

    private function formatDefaultsOnly(array $defaults): array
    {
        $resolved = [];
        foreach ($defaults as $key => $meta) {
            $item = $meta['content'];
            $item['is_visible'] = (bool) $meta['is_visible'];
            $resolved[$key] = $item;
        }

        return $resolved;
    }

    /**
     * Faz merge recursivo preservando listas sequenciais editadas (não mantém itens apagados do padrão).
     */
    private function mergeSectionContent(array $defaultContent, array $storedContent): array
    {
        $merged = $defaultContent;

        foreach ($storedContent as $k => $v) {
            if (!array_key_exists($k, $defaultContent)) {
                $merged[$k] = $v;
                continue;
            }

            if (is_array($defaultContent[$k]) && is_array($v)) {
                if ($defaultContent[$k] === [] || array_is_list($defaultContent[$k])) {
                    $merged[$k] = array_values($v);
                } else {
                    $merged[$k] = $this->mergeSectionContent($defaultContent[$k], $v);
                }
            } elseif (!is_array($defaultContent[$k])) {
                $merged[$k] = $v;
            }
        }

        return $merged;
    }
}
