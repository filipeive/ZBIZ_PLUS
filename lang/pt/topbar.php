<?php

/*
|--------------------------------------------------------------------------
| Barra superior: pesquisa, filial, notificações, teste, menu do utilizador (PT)
|--------------------------------------------------------------------------
| Itens partilhados com o menu lateral (Perfil & Conta, Definições, Terminar
| Sessão, fallback do nome, título do POS) reutilizam as chaves nav.*.
*/

return [

    'page_title_default' => 'Painel',

    'search' => [
        'placeholder'  => 'Pesquisar produtos, vendas, clientes…',
        'quick_access' => 'Acesso Rápido',
        'new_sale'     => 'Nova Venda',
        'products'     => 'Produtos',
        'expenses'     => 'Despesas',
        'reports'      => 'Relatórios',
        'debts'        => 'Fiados',
        'stock'        => 'Stock',
        'loading'      => 'A pesquisar…',
        'no_results'   => 'Nenhum resultado para',
        'see_full'     => 'Ver pesquisa completa →',
        'see_all_for'  => 'Ver todos os resultados para',
    ],

    'branch' => [
        'fallback' => 'Filial',
        'switch'   => 'Alternar Filial',
        'none'     => 'Sem filiais',
    ],

    'notifications' => [
        'title'           => 'Notificações',
        'mark_read'       => 'Marcar Lidas',
        'center'          => 'Central',
        'low_stock_title' => 'Stock Baixo & Validade',
        'low_stock_items' => 'produto(s) a expirar ou em baixo stock',
        'none_pending'    => 'Sem notificações pendentes!',
        'see_all'         => 'Ver todas as notificações →',
    ],

    'trial' => [
        'badge_title'  => 'Plano de Teste: :days dia(s) restante(s). Clique para ver detalhes e ativar licença.',
        'label'        => 'Teste:',
        'expired'      => 'Expirado',
        'expired_full' => 'Teste Expirado',
        'activate'     => 'Activar',
    ],

    'user' => [
        'trial_short'   => 'Teste',
        'expired_short' => 'exp.',
        'active'        => 'Activo',
        'plan_active'   => 'Plano Activo',
        'owner_console' => 'Owner Console',
    ],

    'theme' => [
        'to_light' => 'Mudar para Modo Claro',
        'to_dark'  => 'Mudar para Modo Escuro',
    ],

];
