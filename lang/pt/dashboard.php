<?php

/*
|--------------------------------------------------------------------------
| Painel de controlo (PT)
|--------------------------------------------------------------------------
*/

return [

    'page_title' => 'Painel de Controlo',

    'greeting' => [
        'morning'       => 'Bom dia',
        'afternoon'     => 'Boa tarde',
        'evening'       => 'Boa noite',
        'name_fallback' => 'Operador',
    ],

    'header' => [
        'active_branch_fallback' => 'Filial Ativa',
        'subtitle'               => 'Resumo operacional de vendas, stock e liquidez em tempo real.',
    ],

    'actions' => [
        'pos_terminal'     => 'Terminal POS',
        'manual_sale'      => 'Registar Venda Manual',
        'shift_open_since' => 'Caixa aberto desde',
        'close_shift'      => 'Fechar Caixa',
        'open_shift'       => 'Abrir Caixa',
        'new_product'      => 'Novo Produto',
        'stock'            => 'Stock',
    ],

    'cards' => [
        'business_value'     => 'Valor Real do Negócio',
        'business_value_sub' => 'Capital em caixa + valores a receber',
        'today_sales'        => 'Vendas de Hoje',
        'vs_yesterday'       => 'vs ontem',
        'month_total'        => 'Total do Mês',
        'items_sold_today'   => 'Artigos Vendidos Hoje',
        'items'              => 'itens',
        'items_sold_sub'     => 'Quantidade registada no turno do dia',
        'real_profit'        => 'Lucro Real',
        'net_margin'         => 'Margem Líquida:',
        'receivable'         => 'A Receber (Fiado)',
        'receivable_sub'     => 'Total pendente em dívidas',
    ],

    'chart' => [
        'last_7_days'     => 'Últimos 7 Dias',
        'sales_series'    => 'Vendas (MT)',
        'expenses_series' => 'Despesas (MT)',
        'days'            => ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'],
    ],

    'table' => [
        'title'        => 'Vendas Recentes',
        'subtitle'     => 'Últimas transações registadas',
        'see_all'      => 'Ver Todas',
        'datetime'     => 'Data / Hora',
        'customer'     => 'Cliente',
        'operator'     => 'Operador',
        'payment'      => 'Pagamento',
        'total'        => 'Total (MT)',
        'actions'      => 'Ações',
        'empty'        => 'Nenhuma venda registada hoje.',
        'view_details' => 'Ver Detalhes da Venda',
        'print_receipt' => 'Imprimir Recibo',
    ],

    'alerts' => [
        'low_stock_title' => 'Stock Baixo',
        'alerts_suffix'   => 'Alertas',
        'minimum'         => 'Mínimo:',
        'unit'            => 'un',
        'manage_catalog'  => 'Gerir Catálogo Completo',
        'expiry_title'    => 'Alertas de Validade',
        'expirations'     => 'Vencimentos',
        'mute'            => 'Silenciar alertas',
        'unmute'          => 'Ativar som dos alertas',
        'batch'           => 'Lote:',
        'anarme_report'   => 'Relatório de Validades ANARME',
    ],

];
