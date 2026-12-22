<?php

/*
|--------------------------------------------------------------------------
| Clientes & Contas Correntes (PT)
|--------------------------------------------------------------------------
| Lote de listagens 2: customers/index.blade.php.
| Dados (nomes, telefone, NUIT, morada, email, tipo de documento) não traduzidos.
*/

return [

    'index' => [
        'title'              => 'Clientes',
        'page_title'         => 'Gestão de Clientes & Contas Correntes',
        'header'             => 'Carteira de Clientes',
        'subtitle'           => 'Registo de clientes, limites de crédito acordados, contas correntes e histórico de compras.',
        'view_grid_title'    => 'Modo Grelha',
        'view_grid'          => 'Grelha',
        'view_table_title'   => 'Modo Tabela',
        'view_table'         => 'Tabela',
        'new_customer'       => 'Novo Cliente',
        'indicators'         => 'Indicadores da Carteira de Clientes',
        'show_metrics'       => 'Ver Métricas',
        'hide_metrics'       => 'Ocultar Métricas',
        'sum_total'          => 'Total Clientes:',
        'sum_active'         => 'Ativos:',
        'sum_debt'           => 'Dívidas Pendentes:',
        'sum_credit'         => 'Crédito Concedido:',
        'stat_total'         => 'Total de Clientes',
        'stat_total_desc'    => ':count habilitados para vendas',
        'stat_active'        => 'Clientes Ativos',
        'stat_active_desc'   => ':count inativos ou desativados',
        'stat_debt'          => 'Dívidas Pendentes',
        'stat_debt_desc'     => 'Contas correntes a receber',
        'stat_credit'        => 'Crédito Global Concedido',
        'stat_credit_desc'   => 'Teto máximo de crédito concedido',
        'search_placeholder' => 'Pesquisar por nome, telefone, NUIT ou email...',
        'status_all'         => 'Todos os Clientes',
        'status_active'      => 'Apenas Ativos',
        'status_with_debt'   => 'Com Dívida Ativa',
        'status_inactive'    => 'Inativos',
        'filter'             => 'Filtrar',
        'clear_filters'      => 'Limpar Filtros',
        'col_customer'       => 'Cliente',
        'col_contact'        => 'Contacto & NUIT',
        'col_address'        => 'Endereço / Localização',
        'col_credit_limit'   => 'Limite Crédito',
        'col_debt'           => 'Dívida Atual',
        'col_status'         => 'Estado',
        'col_actions'        => 'Ações',
        'no_phone'           => 'Sem telefone',
        'nuit_prefix'        => 'NUIT:',
        'badge_active'       => 'Ativo',
        'badge_inactive'     => 'Inativo',
        'view_profile_title' => 'Ver Ficha / Perfil',
        'edit_title'         => 'Editar Cadastro',
        'empty_title'        => 'Nenhum cliente encontrado',
        'empty_desc_table'   => 'Não encontramos registos com os filtros selecionados ou ainda não há clientes cadastrados.',
        'nd_fallback'        => 'N/D',
        'no_address'         => 'Sem morada',
        'card_profile'       => 'Ficha',
        'card_edit'          => 'Editar',
        'active_dot_title'   => 'Cliente Ativo',
        'inactive_dot_title' => 'Cliente Inativo',
        'empty_desc_grid'    => 'Ajuste os filtros ou cadastre um novo cliente.',
    ],

];
