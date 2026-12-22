<?php

/*
|--------------------------------------------------------------------------
| Contas a Receber & Fiados (PT)
|--------------------------------------------------------------------------
| Lote de listagens 4: debts/index.blade.php.
| Dados (nome/telefone/funcionário do devedor, datas, valores) não traduzidos.
*/

return [

    'index' => [
        'title'              => 'Gestão de Contas a Receber / Fiados',
        'page_title'         => 'Contas a Receber & Fiados',

        // Cabeçalho
        'header'             => 'Contas a Receber & Fiados',
        'subtitle'           => 'Controlo de fiado a clientes, dívidas corporativas, cobranças e histórico de amortizações.',

        // Comutador de vista
        'view_grid_title'    => 'Modo Grelha',
        'view_grid'          => 'Grelha',
        'view_table_title'   => 'Modo Tabela',
        'view_table'         => 'Tabela',

        // Ações
        'report_debtors'       => 'Relatório de Devedores',
        'report_debtors_short' => 'Relatório',
        'new_debt_title'       => 'Registar Dívida',
        'new_debt'             => 'Registar Dívida',

        // Métricas
        'indicators'         => 'Indicadores de Cobrança',
        'show_metrics'       => 'Ver Métricas',
        'hide_metrics'       => 'Ocultar Métricas',

        // Barra compacta
        'compact_total'      => 'Total a Cobrar:',
        'compact_overdue'    => 'Vencidas:',
        'compact_active'     => 'Contas Ativas:',
        'compact_paid_month' => 'Liquidadas Este Mês:',

        // Cartões KPI
        'stat_pending'       => 'Total Pendente a Cobrar',
        'stat_pending_desc'  => 'Saldo em aberto de clientes e fiados',
        'stat_overdue'       => 'Dívidas Vencidas / Alerta',
        'stat_overdue_desc'  => 'Ultrapassaram o prazo de pagamento',
        'stat_active'        => 'Contas Ativas',
        'stat_active_desc'   => 'Devedores com saldo positivo',
        'stat_paid'          => 'Liquidadas Este Mês',
        'stat_paid_desc'     => 'Amortizações integrais concluídas',

        // Filtros
        'filter_search_ph'   => 'Buscar por cliente, funcionário ou telefone...',
        'filter_all_status'  => 'Todos os Estados',
        'status_active'      => 'Pendentes (Por Pagar)',
        'status_partial'     => 'Parcialmente Pagos',
        'status_paid'        => 'Liquidados na Totalidade',
        'filter_all_types'   => 'Todos os Tipos',
        'type_product_opt'   => 'Fiado de Produtos / Venda',
        'type_money_opt'     => 'Adiantamento / Dinheiro',
        'filter_submit'      => 'Filtrar',
        'filter_clear_title' => 'Limpar Filtros',

        // Etiquetas de estado
        'badge_paid'         => 'Liquidado',
        'badge_overdue'      => 'Vencido',
        'badge_pending'      => 'Pendente',

        // Valores por omissão (dados em falta)
        'fallback_customer'   => 'Cliente Avulso',
        'fallback_no_contact' => 'Sem contacto',

        // Cartão
        'created_label'      => 'Criado:',
        'due_label'          => '• Limite:',
        'amortized_label'    => 'Amortizado:',
        'balance_due'        => 'Saldo Devedor',
        'view_statement'     => 'Ver Extrato',
        'pay'                => 'Pagar',

        // Estado vazio (grelha)
        'empty_grid_title'   => 'Nenhuma conta a receber encontrada',
        'empty_grid_desc'    => 'Não existem registos de fiado ou dívidas para os filtros selecionados.',
        'empty_grid_cta'     => 'Registar Novo Fiado',

        // Cabeçalhos de tabela
        'th_date'            => 'Data Registo',
        'th_debtor'          => 'Devedor / Cliente',
        'th_contact'         => 'Contacto',
        'th_original'        => 'Valor Original',
        'th_paid'            => 'Já Pago',
        'th_balance'         => 'Saldo Devedor',
        'th_status'          => 'Estado',
        'th_actions'         => 'Ações',

        // Tipo na linha da tabela
        'type_money_label'   => 'Empréstimo / Dinheiro',
        'type_product_label' => 'Fiado de Artigos',

        // Estado vazio (tabela)
        'empty_table_title'  => 'Nenhuma conta a receber pendente',
        'empty_table_desc'   => 'Não existem fiados registados com os parâmetros de pesquisa atuais.',
    ],

];
