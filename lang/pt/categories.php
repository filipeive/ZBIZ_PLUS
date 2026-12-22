<?php

/*
|--------------------------------------------------------------------------
| Categorias de Produtos & Serviços (PT)
|--------------------------------------------------------------------------
| Lote de listagens 7: categories/index.blade.php (inclui o modal criar/editar).
| Dados (nome e descrição da categoria) não traduzidos.
*/

return [

    'index' => [
        'title'              => 'Categorias',
        'page_title'         => 'Gestão de Categorias',

        // Cabeçalho
        'header'             => 'Categorias de Produtos & Serviços',
        'subtitle'           => 'Organize o seu catálogo para busca ágil, agrupamento e filtragem no POS de Vendas.',

        // Comutador de vista
        'view_grid_title'    => 'Modo Grelha',
        'view_grid'          => 'Grelha',
        'view_table_title'   => 'Modo Tabela',
        'view_table'         => 'Tabela',

        // Ação
        'new_category_title' => 'Nova Categoria',
        'new_category'       => 'Nova Categoria',

        // Métricas
        'indicators'         => 'Indicadores de Catálogo',
        'show_metrics'       => 'Ver Métricas',
        'hide_metrics'       => 'Ocultar Métricas',

        // Barra compacta
        'compact_total'      => 'Total Categorias:',
        'compact_active'     => 'Ativas:',
        'compact_inactive'   => 'Inativas:',
        'compact_products'   => 'Artigos Vinculados:',

        // Cartões KPI
        'stat_total'          => 'Total de Categorias',
        'stat_total_desc'     => 'Grupos cadastrados no sistema',
        'stat_active'         => 'Categorias Ativas',
        'stat_active_desc'    => 'Disponíveis no ecrã de vendas',
        'stat_inactive'       => 'Categorias Inativas',
        'stat_inactive_desc'  => 'Ocultas temporariamente do POS',
        'stat_products'       => 'Artigos Categorizados',
        'stat_products_desc'  => 'Produtos e serviços agrupados',

        // Pesquisa
        'search_ph'          => 'Pesquisar categoria por nome ou descrição...',

        // Cartão
        'badge_active'       => 'Ativa',
        'badge_inactive'     => 'Inativa',
        'no_description'     => 'Sem descrição adicional.',
        'products_suffix'    => 'produto(s)',
        'edit'               => 'Editar',
        'delete'             => 'Apagar',
        'delete_confirm'     => 'Tem certeza que deseja apagar esta categoria?',

        // Estado vazio
        'empty_title'        => 'Nenhuma categoria registada',
        'empty_desc_grid'    => 'Crie categorias para organizar o seu catálogo de produtos e serviços.',
        'empty_cta'          => 'Criar Nova Categoria',
        'empty_desc_table'   => 'Não existem categorias disponíveis no momento.',

        // Cabeçalhos de tabela
        'th_category'        => 'Ícone & Categoria',
        'th_description'     => 'Descrição',
        'th_products'        => 'Artigos Cadastrados',
        'th_status'          => 'Estado',
        'th_actions'         => 'Ações',

        // Modal
        'modal_edit'         => 'Editar Categoria',
        'modal_new'          => 'Nova Categoria',
        'field_name'         => 'Nome da Categoria *',
        'field_name_ph'      => 'Ex: Bebidas, Medicamentos, Serviços',
        'field_icon'         => 'Ícone Visual Representativo',
        'field_description'  => 'Descrição (opcional)',
        'field_description_ph' => 'Resumo dos artigos agrupados nesta categoria...',
        'field_active'       => 'Categoria Ativa para Vendas no POS',
        'cancel'             => 'Cancelar',
        'save'               => 'Guardar Categoria',

        // Rótulos dos ícones (tooltips do seletor)
        'icons' => [
            'fa-utensils'             => 'Prato Principal / Geral',
            'fa-burger'               => 'Hambúrgueres / Fast Food',
            'fa-pizza-slice'          => 'Pizzas',
            'fa-bowl-food'            => 'Sopas / Massas / Refeições',
            'fa-drumstick-bite'       => 'Carnes / Grelhados / Churrasco',
            'fa-fish'                 => 'Peixe & Marisco',
            'fa-bread-slice'          => 'Pães / Entradas / Petiscos',
            'fa-ice-cream'            => 'Gelados / Sobremesas',
            'fa-cake-candles'         => 'Bolos / Pastelaria',
            'fa-carrot'               => 'Saladas / Vegetariano',
            'fa-bottle-water'         => 'Água / Refrigerantes',
            'fa-glass-water'          => 'Sumos / Refrescos',
            'fa-mug-hot'              => 'Cafés / Chás / Pequeno Almoço',
            'fa-beer-mug-empty'       => 'Cervejas / Fino',
            'fa-wine-glass'           => 'Vinhos / Garrafeira',
            'fa-martini-glass-citrus' => 'Cocktails / Destilados',
            'fa-tag'                  => 'Etiqueta Geral',
            'fa-box'                  => 'Caixa / Mercadoria',
            'fa-pills'                => 'Medicamentos / Saúde',
            'fa-mobile-screen'        => 'Eletrónicos / Telemóveis',
            'fa-laptop'               => 'Informática / Tech',
            'fa-shirt'                => 'Vestuário / Moda',
            'fa-screwdriver-wrench'   => 'Serviços / Manutenção',
            'fa-cart-shopping'        => 'Vendas / Mercado',
            'fa-scissors'             => 'Estética / Salão',
            'fa-car'                  => 'Oficina / Automóvel',
            'fa-store'                => 'Loja / Comércio',
            'fa-print'                => 'Gráfica / Impressão',
        ],
    ],

];
