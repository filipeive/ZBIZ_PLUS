<?php

return [
    // Page / header
    'page_title' => 'Turnos de Caixa (Fecho Z)',
    'page_heading' => 'Auditoria de Turnos & Fechos de Caixa',
    'header_title' => 'Turnos de Caixa & Fecho Z',
    'header_description' => 'Gestão de fundos de maneio, fechos cegos de operadores e auditoria de quebras e sobras.',

    // Top controls
    'hide_metrics' => 'Ocultar Métricas',
    'show_metrics' => 'Ver Métricas',
    'view_cards_title' => 'Modo Cartão (Mobile / Tablet)',
    'view_cards' => 'Cartões',
    'view_table_title' => 'Modo Tabela (Desktop)',
    'view_table' => 'Tabela',
    'go_to_pos' => 'Ir para o POS',

    // Filters
    'filter_date_from' => 'Data Inicial:',
    'filter_date_to' => 'Data Final:',
    'filter_operator' => 'Operador de Caixa:',
    'filter_all_operators' => 'Todos os Operadores',
    'filter_status' => 'Estado do Turno:',
    'filter_all_statuses' => 'Todos os Estados',
    'filter_status_open' => 'Abertos (Em Curso)',
    'filter_status_closed' => 'Fechados (Encerrados)',
    'filter_submit' => 'Filtrar',
    'filter_clear' => 'Limpar Filtros',

    // Stat cards
    'stat_total_title' => 'Total Turnos',
    'stat_total_unit' => 'turnos',
    'stat_total_subtitle' => 'turno(s) actualmente em curso',
    'stat_open_title' => 'Turnos Abertos',
    'stat_open_unit' => 'caixas',
    'stat_open_subtitle' => 'Caixas em operação ativa neste momento',
    'stat_shortages_title' => 'Quebras (Faltas)',
    'stat_shortages_subtitle' => 'Diferenças negativas apuradas em fecho cego',
    'stat_surpluses_title' => 'Sobras de Caixa',
    'stat_surpluses_subtitle' => 'Excedentes de numerário apurados no fecho',

    // Collapsed metrics bar
    'collapsed_total' => 'Total Turnos:',
    'collapsed_open' => 'Abertos:',
    'collapsed_shortages' => 'Quebras:',
    'collapsed_surpluses' => 'Sobras:',
    'expand' => 'Expandir',

    // Cards / rows
    'sales_count' => '{1} :count venda|[2,*] :count vendas',
    'badge_open' => 'Aberto',
    'badge_closed' => 'Fechado',
    'operator_fallback' => 'Operador',
    'branch_fallback' => 'Loja Principal',
    'opened_label' => 'Abertura:',
    'closed_label' => 'Fecho:',
    'still_open' => 'Ainda aberto',
    'opening_fund_label' => 'Fundo Inicial:',
    'system_balance_label' => 'Saldo Sistema:',
    'physical_count_label' => 'Contagem Física:',
    'difference_label' => 'Diferença',
    'balanced' => 'Certo (0,00 MT)',
    'in_progress' => 'Em curso...',
    'action_audit' => 'Ver Auditoria do Turno',
    'action_print' => 'Imprimir Fecho Z (80mm)',

    // Empty state
    'empty_title' => 'Nenhum turno de caixa encontrado',
    'empty_description_grid' => 'Não existem turnos registados para os filtros ou período selecionados.',
    'empty_description_table' => 'Não existem turnos registados para o período selecionado.',

    // Table headers
    'col_shift' => 'Turno',
    'col_operator_branch' => 'Operador & Filial',
    'col_opened' => 'Abertura',
    'col_closed' => 'Fecho',
    'col_opening_fund' => 'Fundo Inicial',
    'col_system_balance' => 'Saldo Sistema',
    'col_physical_count' => 'Contagem Física',
    'col_difference' => 'Diferença (Quebra/Sobra)',
    'col_status' => 'Estado',
    'col_audit_receipt' => 'Auditoria & Recibo',
    'col_z_receipt' => 'Talão Z',
    'action_audit_detail' => 'Ver auditoria detalhada',
];
