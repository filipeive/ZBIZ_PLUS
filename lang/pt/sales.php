<?php

/*
|--------------------------------------------------------------------------
| Histórico de Vendas & Faturação (PT)
|--------------------------------------------------------------------------
| Lote de listagens 3: sales/index.blade.php.
| Dados (nome e telefone do cliente, nº da venda, datas, valores) não traduzidos.
*/

return [

    'index' => [
        'title'              => 'Histórico de Vendas',
        'page_title'         => 'Histórico de Vendas & Faturação',

        // Métodos de pagamento
        'pm_cash'            => 'Dinheiro',
        'pm_mpesa'           => 'M-Pesa',
        'pm_emola'           => 'e-Mola',
        'pm_card'            => 'Cartão POS',
        'pm_transfer'        => 'Transferência',
        'pm_credit'          => 'Fiado / Dívida',
        'pm_split'           => 'Misto',

        // Cabeçalho
        'header'             => 'Transações Registadas',
        'subtitle'           => 'Consulte faturas, recibos e vendas emitidas com data, hora e operador responsável.',

        // Alternância de métricas
        'hide_metrics_title' => 'Ocultar cartões de métricas',
        'show_metrics_title' => 'Mostrar cartões de métricas',
        'hide_metrics'       => 'Ocultar Métricas',
        'show_metrics'       => 'Ver Métricas',

        // Comutador de vista
        'view_grid_title'    => 'Modo Cartão (Mobile / Tablet)',
        'view_grid'          => 'Cartões',
        'view_table_title'   => 'Modo Tabela (Desktop)',
        'view_table'         => 'Tabela',

        // Ações
        'reports'            => 'Relatórios',
        'manual_sale'        => 'Venda Manual',
        'pos'                => 'Frente de Caixa POS',

        // Cartões KPI
        'stat_listed'        => 'Vendas Listadas',
        'stat_listed_sub'    => ':count registo(s) visíveis nesta página',
        'stat_volume'        => 'Volume na Página',
        'stat_volume_sub'    => 'Soma faturada dos itens visíveis',
        'stat_avg'           => 'Ticket Médio (Página)',
        'stat_avg_sub'       => 'Média por transação listada',
        'stat_discount'      => 'Descontos Concedidos',
        'stat_discount_sub'  => 'Total de abatimentos na página',

        // Barra compacta
        'compact_sales'      => 'vendas (:count na página)',
        'compact_volume'     => 'Volume:',
        'compact_avg'        => 'Ticket Médio:',
        'expand_metrics'     => 'Expandir métricas',

        // Filtros
        'filter_search'      => 'Pesquisar Cliente',
        'filter_search_ph'   => 'Nome do cliente ou telefone...',
        'filter_method'      => 'Método Pagamento',
        'filter_all_methods' => 'Todos os métodos',
        'filter_date_from'   => 'Data Inicial',
        'filter_date_to'     => 'Data Final',
        'filter_submit'      => 'Filtrar',
        'filter_clear'       => 'Limpar',
        'filter_clear_title' => 'Limpar filtros ativos',

        // Valores por omissão (dados em falta)
        'fallback_customer'  => 'Consumidor Final',
        'fallback_operator'  => 'Operador',
        'fallback_branch'    => 'Matriz',

        // Revisão de stock (venda offline)
        'stock_pending_title'  => 'Venda offline sem stock suficiente: regularização de stock pendente',
        'stock_pending'        => 'Revisão de stock',
        'stock_resolved_title' => 'Divergência de stock da venda offline regularizada',
        'stock_resolved'       => 'Stock regularizado',

        // Cartão
        'total_paid'         => 'Total Pago',
        'view_details'       => 'Ver Detalhes',
        'print_receipt'      => 'Imprimir Recibo (80mm)',

        // Estados vazios
        'empty_title'        => 'Nenhuma venda registada',
        'empty_desc_grid'    => 'Não encontrámos transações para os filtros selecionados. Experimente limpar a pesquisa ou emitir uma nova venda.',
        'empty_cta'          => 'Ir para Frente de Caixa',
        'empty_desc_table'   => 'Não existem vendas para o filtro atual.',

        // Cabeçalhos de tabela
        'th_number'          => 'Nº Venda',
        'th_datetime'        => 'Data / Hora',
        'th_branch'          => 'Filial',
        'th_customer'        => 'Cliente',
        'th_operator'        => 'Operador',
        'th_method'          => 'Método Pagamento',
        'th_total'           => 'Total (MT)',
        'th_actions'         => 'Ações',

        // Desconto na linha
        'discount_label'     => 'Desc:',
    ],

    'create' => [
        // Wrapper: venda directa (create.blade)
        'direct_meta_title'      => 'Registo de Venda Directa',
        'direct_description'     => 'Faturação rápida de balcão, emissão de factura-recibo, conversão em encomendas ou venda a crédito.',
        'open_pos_terminal'      => 'Abrir Terminal POS',
        'sales_history'          => 'Histórico de Vendas',
        'bc_sales'               => 'Vendas',
        'bc_new_sale'            => 'Nova Venda',
        // Wrapper: venda manual (manual-create.blade)
        'manual_meta_title'      => 'Registar Venda Manual',
        'manual_page_title'      => 'Registar Venda Manual & Faturação',
        'manual_header_title'    => 'Formulário de Venda Manual',
        'manual_description'     => 'Registe vendas com seleção rápida de catálogo, descontos automáticos ou manuais e personalização de data/hora.',
        'pos_front'              => 'Frente de Caixa POS',
        'back_history'           => 'Voltar ao Histórico',
        'bc_manual_sale'         => 'Venda Manual',
        // Partilhado (ambos os wrappers + cart-panel)
        'cart_finalize'          => 'Carrinho & Finalizar',
        'hide_metrics'           => 'Ocultar Métricas',
        'show_metrics'           => 'Ver Métricas',
        'card_total_catalog'     => 'Total no Catálogo',
        'card_physical_products' => 'Produtos Físicos',
        'card_services_available'=> 'Serviços Disponíveis',
        'card_low_stock_alert'   => 'Alerta Stock Baixo',
        'compact_catalog'        => 'Catálogo:',
        'compact_products'       => 'Produtos:',
        'compact_services'       => 'Serviços:',
        'compact_low_stock'      => 'Stock Baixo:',
        'expand'                 => 'Expandir',
        // Painel de catálogo (catalog-panel)
        'catalog' => [
            'title'          => 'Catálogo de Artigos',
            'available'      => 'disponíveis',
            'filter_aria'    => 'Filtrar por categoria',
            'all_categories' => 'Todas Categorias',
            'search_ph'      => 'Pesquisar nome ou código (F2)...',
            'clear_search'   => 'Limpar pesquisa',
            'tab_all'        => 'Todos',
            'tab_products'   => 'Produtos',
            'tab_services'   => 'Serviços',
            'tab_low_stock'  => 'Stock Baixo',
            'tab_promo'      => 'Promoções',
            'stock_out'      => 'Esgotado',
            'stock_service'  => 'Serviço',
            'unavailable'    => 'Indisponível',
            'add'            => 'Adicionar',
            'empty_title'    => 'Nenhum artigo encontrado',
            'empty_desc'     => 'Verifique os termos de pesquisa ou limpe os filtros selecionados.',
            'reset_filters'  => 'Repor Todos os Filtros',
            'footer_visible' => 'Visíveis',
            'footer_products'=> 'Produtos',
            'footer_services'=> 'Serviços',
            'footer_low_stock'=> 'Stock Baixo',
        ],
    ],

];
