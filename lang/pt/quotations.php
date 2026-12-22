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

];
