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

    'create' => [
        'meta_title'          => 'Novo Fiado / Dívida',
        'meta_page_title'     => 'Registo de Nova Dívida',
        'header_title_prefix' => 'Nova Dívida de',
        'type_products'       => 'Produtos / Artigos',
        'type_money'          => 'Dinheiro / Adiantamento',
        'header_subtitle'     => 'Registe o devedor, artigos concedidos a fiado ou valores monetários e condições de amortização.',
        'back_to_debts'       => 'Voltar às Dívidas',

        'client_info'         => 'Informações do Cliente',
        'debtor_info'         => 'Informações do Funcionário / Devedor',
        'label_customer_name' => 'Nome do Cliente *',
        'label_phone'         => 'Telefone',
        'label_document_nuit_bi' => 'Documento (NUIT / BI)',
        'label_select_employee' => 'Selecionar Funcionário',
        'label_external_person' => 'Pessoa Externa',
        'opt_choose_employee' => 'Escolha um funcionário...',
        'label_full_name'     => 'Nome Completo *',
        'label_document'      => 'Documento',
        'label_debt_amount'   => 'Valor da Dívida (MT) *',

        'products_section_title' => 'Artigos / Produtos a Fiado',
        'opt_select_product'  => 'Selecione um produto...',
        'opt_no_stock'        => 'SEM STOCK',
        'in_stock_suffix'     => 'em stock',
        'btn_add'             => 'Adicionar',
        'th_product'          => 'Produto',
        'th_quantity'         => 'Quantidade',
        'th_unit_price'       => 'Preço Unit.',
        'th_subtotal'         => 'Subtotal',
        'th_action'           => 'Ação',
        'total_general'       => 'Total Geral:',

        'terms_section_title' => 'Condições & Prazos',
        'label_debt_date'     => 'Data da Dívida *',
        'label_due_date'      => 'Data de Vencimento / Limite',
        'label_description'   => 'Descrição / Motivo *',
        'label_notes'         => 'Observações Adicionais',

        'summary_title'       => 'Resumo da Dívida',
        'summary_type_label'  => 'Tipo de Dívida:',
        'summary_type_products' => 'Artigos a Fiado',
        'summary_type_money'  => 'Dinheiro / Empréstimo',
        'summary_total_items' => 'Total de Artigos',
        'products_word'       => 'produtos',
        'summary_amount_total' => 'Montante Total',
        'label_initial_payment' => 'Entrada Inicial (MT)',
        'initial_payment_hint' => 'Deixar vazio se não houver amortização imediata',
        'btn_submit'          => 'Confirmar & Criar Dívida',

        'ph_external_name'    => 'Digite o nome da pessoa externa...',
        'js_select_product'   => 'Selecione um produto',
        'js_no_stock'         => 'Produto sem stock disponível',
        'js_max_stock'        => 'Estoque máximo atingido para ',
        'js_add_one_product'  => 'Adicione pelo menos um produto',
    ],

];
