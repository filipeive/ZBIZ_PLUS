<?php

/*
|--------------------------------------------------------------------------
| Cotações & Propostas Comerciais (PT)
|--------------------------------------------------------------------------
| Lote de listagens 6: quotations/index.blade.php.
| Dados (nº, nome/NUIT do cliente, datas, valores, taxa de IVA) não traduzidos.
*/

return [

    'index' => [
        'title'              => 'Cotações & Propostas Comerciais',
        'page_title'         => 'Cotações Comerciais',

        // Cabeçalho
        'header'             => 'Cotações & Propostas Comerciais',
        'subtitle'           => 'Emissão de orçamentos formais com cálculo de IVA, exportação em PDF timbrado e conversão em fatura com 1 clique.',

        // Comutador de vista
        'view_grid_title'    => 'Modo Grelha',
        'view_grid'          => 'Grelha',
        'view_table_title'   => 'Modo Tabela',
        'view_table'         => 'Tabela',

        // Ações
        'templates'          => 'Modelos & IVA',
        'new_quote_title'    => 'Nova Cotação',
        'new_quote'          => 'Nova Cotação',

        // Métricas
        'indicators'         => 'Indicadores de Propostas & Cotações',
        'show_metrics'       => 'Ver Métricas',
        'hide_metrics'       => 'Ocultar Métricas',

        // Barra compacta
        'compact_all'        => 'Total Emitidas:',
        'compact_draft'      => 'Rascunhos:',
        'compact_sent'       => 'Enviadas:',
        'compact_approved'   => 'Aprovadas:',
        'compact_converted'  => 'Convertidas em Venda:',

        // Cartões KPI
        'stat_all'            => 'Total Emitidas',
        'stat_all_desc'       => 'Orçamentos gerados',
        'stat_draft'          => 'Rascunhos',
        'stat_draft_desc'     => 'Em edição interna',
        'stat_sent'           => 'Enviadas',
        'stat_sent_desc'      => 'Aguardando resposta',
        'stat_approved'       => 'Aprovadas',
        'stat_approved_desc'  => 'Prontas para faturar',
        'stat_converted'      => 'Convertidas',
        'stat_converted_desc' => 'Faturadas em venda',

        // Filtros
        'filter_search_ph'   => 'Buscar por Nº, cliente ou NUIT...',
        'filter_all_status'  => 'Todos os Estados',
        'status_draft'       => 'Rascunho',
        'status_sent'        => 'Enviada',
        'status_approved'    => 'Aprovada',
        'status_converted'   => 'Convertida em Venda',
        'status_rejected'    => 'Rejeitada',
        'date_from_title'    => 'Data De',
        'date_to_title'      => 'Data Até',
        'filter_submit_title' => 'Filtrar',
        'filter_clear_title'  => 'Limpar Filtros',

        // Etiquetas de estado
        'badge_converted'    => 'Convertida',
        'badge_approved'     => 'Aprovada',
        'badge_sent'         => 'Enviada',
        'badge_rejected'     => 'Rejeitada',
        'badge_draft'        => 'Rascunho',

        // Cartão
        'nuit_label'         => 'NUIT:',
        'date_issue'         => 'Data de Emissão:',
        'validity'           => 'Validade:',
        'expired_full'       => '(Expirada)',
        'subtotal_vat'       => 'Subtotal / IVA:',
        'exempt'             => 'Isento',
        'total_general'      => 'Total Geral',
        'view_details'       => 'Ver Detalhes',
        'download_pdf'       => 'Descarregar PDF',

        // Estado vazio (grelha)
        'empty_grid_title'   => 'Nenhuma cotação encontrada.',
        'empty_grid_desc'    => 'Clique em "Nova Cotação" para emitir a primeira proposta comercial.',

        // Cabeçalhos de tabela
        'th_number'          => 'Cotação Nº',
        'th_date'            => 'Data & Validade',
        'th_customer'        => 'Cliente / Entidade',
        'th_subtotal'        => 'Subtotal',
        'th_vat'             => 'IVA',
        'th_total'           => 'Total Geral',
        'th_status'          => 'Estado',
        'th_actions'         => 'Ações',

        // Tabela (validade + vazio)
        'until'              => 'Até',
        'expired_short'      => '(Exp)',
        'empty_table'        => 'Nenhuma cotação encontrada. Clique em "+ Nova Cotação" para emitir a primeira proposta.',
    ],

    'create' => [
        'title'              => 'Nova Cotação Comercial',
        'page_title'         => 'Emitir Cotação',
        'subtitle'           => 'Próximo Número Oficial: :number • Proposta timbrada com cálculo de IVA e termos comerciais.',
        'back'               => 'Voltar à Lista',
        'sec_items'          => 'Artigos & Serviços da Cotação',
        'add_line'           => 'Adicionar Linha',
        'th_item'            => 'Designação do Artigo / Serviço',
        'th_qty'             => 'Qtd',
        'th_unit_price'      => 'Preço Unit.',
        'th_discount'        => 'Desc. (MT)',
        'th_total'           => 'Total',
        'select_inventory'   => '-- Selecionar do Inventário (Opcional) --',
        'item_name_ph'       => 'Nome do artigo ou serviço prestado...',
        'item_desc_ph'       => 'Especificações adicionais, marca, modelo (opcional)...',
        'remove_line'        => 'Remover Linha',
        'sec_terms'          => 'Observações & Condições Comerciais',
        'terms_label'        => 'Termos e Condições da Proposta',
        'notes_label'        => 'Notas Internas ou Observações ao Cliente',
        'notes_ph'           => 'Ex: Prazo de entrega previsto em 48 horas após confirmação do sinal...',
        'sec_recipient'      => 'Destinatário da Cotação',
        'registered_cust'    => 'Cliente Cadastrado (Opcional)',
        'walk_in_cust'       => '-- Novo / Cliente Avulso --',
        'no_phone_short'     => 'S/ Tel',
        'cust_name'          => 'Nome / Entidade',
        'cust_name_ph'       => 'Ex: Empresa ABC ou Nome do Cliente',
        'cust_nuit'          => 'NUIT',
        'cust_nuit_ph'       => '400...',
        'cust_phone'         => 'Telefone',
        'cust_phone_ph'      => '+258...',
        'cust_email'         => 'E-mail',
        'cust_email_ph'      => 'cliente@email.com',
        'cust_address'       => 'Endereço / Localização',
        'cust_address_ph'    => 'Cidade / Bairro',
        'sec_validity_tax'   => 'Vigência & Impostos',
        'issue_date'         => 'Data de Emissão',
        'valid_until'        => 'Válida Até',
        'tax_regime'         => 'Regime de IVA',
        'regime_normal'      => 'Regime Geral (IVA 16%)',
        'regime_exempt'      => 'Regime de Isenção (Artigo 9º do CIVA)',
        'regime_simplified'  => 'Regime Simplificado (ISPC)',
        'tax_rate'           => 'Taxa IVA (%)',
        'prices_inc_tax'     => 'Preços já c/ IVA',
        'sec_summary'        => 'Resumo da Cotação',
        'subtotal_label'     => 'Subtotal Incidência:',
        'discounts_label'    => 'Descontos Aplicados:',
        'tax_total_label'    => 'IVA Total:',
        'grand_total_label'  => 'TOTAL PROPOSTA:',
        'submit'             => 'Emitir Cotação Oficial',
    ],

    'show' => [
        'title'              => 'Cotação :number',
        'page_title'         => 'Detalhe da Cotação',
        'subtitle'           => 'Emitida em :date • Validade: :valid',
        'valid_undefined'    => 'Não definida',
        'back'               => 'Voltar',
        'download_pdf'       => 'Descarregar PDF A4',
        'wa_soon'            => 'breve',
        'wa_message'         => 'Olá :customer, segue a Cotação :number emitida pela :tenant no valor total de :amount MT. Válida até :valid.',
        'whatsapp'           => 'WhatsApp',
        'convert_btn'        => 'Converter em Factura',
        'view_invoice'       => 'Ver Factura (:number)',
        'proponent_label'    => 'Empresa Proponente',
        'nd'                 => 'N/D',
        'country_fallback'   => 'Moçambique',
        'recipient_label'    => 'Destinatário da Proposta',
        'nuit_prefix'        => 'NUIT:',
        'final_consumer'     => 'Consumidor Final',
        'address_fallback'   => 'Endereço não especificado',
        'no_phone'           => 'Sem telefone',
        'quoted_items'       => 'Itens e Serviços Cotados',
        'th_item'            => 'Item / Descrição',
        'th_qty'             => 'Qtd',
        'th_unit_price'      => 'P. Unitário',
        'th_discount'        => 'Desc.',
        'th_vat'             => 'IVA',
        'th_total'           => 'Total',
        'exempt'             => 'Isento',
        'terms_title'        => 'Termos Comerciais & Pagamento:',
        'notes_title'        => 'Observações Internas / Cliente:',
        'summary_title'      => 'Resumo Financeiro',
        'subtotal_label'     => 'Subtotal Incidência:',
        'discounts_label'    => 'Descontos Concedidos:',
        'vat_label'          => 'IVA (:rate):',
        'grand_total_label'  => 'TOTAL GERAL:',
        'bank_title'         => 'Coordenadas Bancárias',
        'account_label'      => 'Conta:',
        'nib_label'          => 'NIB:',
        'no_banks'           => 'Nenhuma conta bancária configurada nos modelos.',
        'modal_title'        => 'Converter em Factura',
        'invoice_type'       => 'Tipo de Faturação',
        'type_cash'          => 'Factura-Recibo (Pronto Pagamento - Série FR)',
        'type_invoice'       => 'Factura Comercial (A Prazo / Crédito - Série FT)',
        'type_proforma'      => 'Factura Proforma (Série FP)',
        'payment_method'     => 'Meio de Pagamento',
        'pm_transfer'        => 'Transferência Bancária',
        'pm_mpesa'           => 'M-Pesa (Vodacom)',
        'pm_emola'           => 'E-Mola (Movitel)',
        'pm_cash'            => 'Dinheiro em Numerário',
        'pm_card'            => 'Cartão / POS Bancário',
        'pm_credit'          => 'A Prazo (Conta Corrente / Dívida)',
        'due_date'           => 'Prazo / Vencimento da Factura',
        'convert_info'       => 'A conversão dará baixa automática no estoque dos artigos físicos e criará a venda oficial com o número fiscal sequencial correspondente.',
        'cancel'             => 'Cancelar',
        'confirm_convert'    => 'Confirmar & Faturar',
    ],

];
