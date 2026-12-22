<?php

/*
|--------------------------------------------------------------------------
| Encomendas & Produção (PT)
|--------------------------------------------------------------------------
| Lote de listagens 5: orders/index.blade.php.
| Dados (nome/telefone do cliente, nº, datas, valores) e os accessors do
| modelo (status_text, priority_text) não traduzidos.
*/

return [

    'index' => [
        'title'              => 'Encomendas & Pedidos',
        'page_title'         => 'Gestão de Encomendas & Produção',

        // Cabeçalho
        'header'             => 'Encomendas & Pedidos',
        'subtitle'           => 'Acompanhamento de encomendas de clientes, ordens de serviço e fluxo de preparação.',

        // Comutador de vista
        'view_grid_title'    => 'Modo Grelha',
        'view_grid'          => 'Grelha',
        'view_table_title'   => 'Modo Tabela',
        'view_table'         => 'Tabela',

        // Ações
        'kds_title'          => 'Monitor de Cozinha (KDS)',
        'kds'                => 'Cozinha (KDS)',
        'reports'            => 'Relatórios',
        'new_order_title'    => 'Nova Encomenda',
        'new_order'          => 'Nova Encomenda',

        // Métricas
        'flow'               => 'Fluxo de Produção & Pedidos',
        'show_metrics'       => 'Ver Métricas',
        'hide_metrics'       => 'Ocultar Métricas',

        // Barra compacta
        'compact_pending'    => 'Pendentes:',
        'compact_progress'   => 'Em Produção:',
        'compact_completed'  => 'Concluídas:',
        'compact_overdue'    => 'Atrasadas / Alerta:',

        // Cartões KPI
        'stat_pending'            => 'Pedidos Pendentes',
        'stat_pending_desc'       => 'Aguardam início de processamento',
        'stat_progress'           => 'Em Produção / Preparo',
        'stat_progress_desc'      => 'Em execução na oficina ou cozinha',
        'stat_completed'          => 'Prontos / Concluídos',
        'stat_completed_desc'     => 'Finalizados e entregues ao cliente',
        'stat_overdue'            => 'Atrasados / Alerta',
        'stat_overdue_desc_active' => 'Prazo de entrega expirado',
        'stat_overdue_desc_ok'    => 'Todas as entregas dentro do prazo',

        // Filtros
        'filter_search_ph'   => 'Buscar por cliente, telefone ou nº do pedido...',
        'filter_all_status'  => 'Todos os Estados',
        'status_pending'     => 'Pendente',
        'status_progress'    => 'Em Produção / Preparo',
        'status_ready'       => 'Pronto',
        'status_completed'   => 'Concluído',
        'status_delivered'   => 'Entregue',
        'status_cancelled'   => 'Cancelado',
        'filter_priority'    => 'Prioridade',
        'priority_low'       => 'Baixa',
        'priority_medium'    => 'Normal',
        'priority_high'      => 'Alta',
        'priority_urgent'    => 'Urgente',
        'filter_submit'      => 'Filtrar',
        'filter_clear_title' => 'Limpar Filtros',

        // Etiqueta de estado fixa
        'badge_cancelled'    => 'Cancelado',

        // Cartão
        'table_prefix'       => 'Mesa: ',
        'fallback_customer'  => 'Cliente Avulso',
        'date_order'         => 'Data Pedido:',
        'date_delivery'      => 'Entrega:',
        'delivery_immediate' => 'Imediato',
        'items_label'        => 'Itens:',
        'items_suffix'       => 'artigo(s)',
        'priority_label'     => 'Prioridade:',
        'total_label'        => 'Total',
        'view_details'       => 'Ver Detalhes',
        'bill_title'         => 'Concluir / Faturar',
        'bill'               => 'Faturar',
        'bill_title_table'   => 'Concluir e Faturar',

        // Estado vazio (grelha)
        'empty_title'        => 'Nenhuma encomenda encontrada',
        'empty_desc_grid'    => 'Não existem pedidos ou ordens de serviço correspondentes aos filtros.',
        'empty_cta'          => 'Criar Nova Encomenda',

        // Estado vazio (tabela)
        'empty_desc_table'   => 'Não existem pedidos correspondentes à pesquisa atual.',

        // Cabeçalhos de tabela
        'th_number'          => 'Nº Pedido',
        'th_customer'        => 'Cliente / Destino',
        'th_date'            => 'Data Registo',
        'th_delivery'        => 'Previsão Entrega',
        'th_items'           => 'Itens',
        'th_total'           => 'Total',
        'th_status'          => 'Estado',
        'th_actions'         => 'Ações',
    ],

];
