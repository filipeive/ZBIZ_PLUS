<?php

return [
    // Page / header
    'page_title' => 'Revisões de Stock',
    'page_heading' => 'Revisões de Stock: vendas offline sem stock suficiente',
    'header_title' => 'Revisões de Stock',
    'header_subtitle' => 'Vendas feitas offline quando o stock registado não chegava. A venda está registada; falta regularizar a divergência de stock.',

    // Stat cards
    'stat_pending_title' => 'Revisões pendentes',
    'stat_pending_subtitle' => 'Vendas offline com divergência por regularizar',
    'stat_units_title' => 'Unidades em falta',
    'stat_units_subtitle' => 'Vendidas sem stock registado (pendentes)',

    // Status filter tabs
    'filter_pending' => 'Pendentes',
    'filter_resolved' => 'Regularizadas',
    'filter_all' => 'Todas',

    // Empty state
    'empty_title' => 'Sem revisões de stock',
    'empty_description' => 'Não há vendas offline com divergência de stock neste filtro.',

    // Table headers
    'col_sale' => 'Venda',
    'col_product' => 'Produto',
    'col_sold' => 'Vendido',
    'col_deducted' => 'Descontado',
    'col_shortfall' => 'Em falta',
    'col_status' => 'Estado',
    'col_resolution' => 'Regularização',

    // Rows
    'sale_label' => 'Venda',
    'sale_deleted' => '(eliminada)',
    'sold_as' => 'vendido como',
    'batch_shortfall' => 'Lotes válidos em falta:',
    'badge_pending' => 'Pendente',
    'badge_resolved' => 'Regularizada',
    'reason_placeholder' => 'Motivo (obrigatório)',
    'btn_resolve' => 'Regularizar',
    'requires_permission' => 'Requer permissão de ajuste de stock.',
];
