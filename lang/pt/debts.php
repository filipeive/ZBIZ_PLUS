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

    // Vocabulário de pagamento partilhado (payment + modal de show)
    'pay' => [
        'method_cash_physical' => 'Dinheiro Físico / Caixa',
        'method_cash_register' => 'Dinheiro em Caixa',
        'method_card_pos'      => 'Cartão / POS (TPA)',
        'method_bank_transfer' => 'Transferência Bancária',
        'cancel'               => 'Cancelar',
        'confirm_payment'      => 'Confirmar Pagamento',
    ],

    'edit' => [
        'meta_title'       => 'Editar Dívida #:id',
        'meta_page_title'  => 'Editar Registo de Dívida',
        'header_title'     => 'Editar Dívida',
        'back'             => 'Voltar',
        'note_label'       => 'Nota:',
        'note_text'        => 'Apenas os dados de identificação, prazos e observações podem ser editados. Valores e artigos faturados não podem ser alterados para manter a integridade fiscal.',
        'client_info'      => 'Informações do Cliente',
        'employee_info'    => 'Informações do Funcionário',
        'label_linked_employee' => 'Funcionário Vinculado',
        'label_debt_date'  => 'Data da Dívida',
        'label_due_date'   => 'Data de Vencimento',
        'label_description' => 'Descrição *',
        'label_notes'      => 'Observações',
        'account_status'   => 'Estado da Conta',
        'status_word'      => 'Status',
        'original_amount'  => 'Valor Original',
        'already_paid'     => 'Já Amortizado',
        'remaining'        => 'Saldo Restante',
        'save_changes'     => 'Salvar Alterações',
        'view_full_statement' => 'Ver Extrato Completo',
    ],

    'payment' => [
        'meta_title'       => 'Registar Pagamento de Fiado #:id',
        'meta_page_title'  => 'Registar Amortização / Pagamento',
        'header_title'     => 'Amortização de Dívida',
        'fallback_client'  => 'Cliente',
        'subtitle_suffix'  => 'Registo financeiro de liquidação',
        'back_to_dossier'  => 'Voltar ao Dossiê',
        'total_paid'       => 'Total Já Amortizado',
        'current_balance'  => 'Saldo Devedor Atual',
        'label_amount'     => 'Valor a Pagar (MT) *',
        'max_hint_prefix'  => 'Máximo a amortizar:',
        'label_payment_date' => 'Data do Pagamento *',
        'label_payment_method' => 'Método de Pagamento *',
        'label_reference'  => 'Referência / Comprovativo',
        'ph_reference'     => 'Ex: Nº Transação M-Pesa / Cheque',
        'label_notes'      => 'Observações do Pagamento',
        'ph_notes'         => 'Notas adicionais sobre esta liquidação...',
    ],

    'show' => [
        'meta_title'       => 'Detalhes da Conta a Receber #:id',
        'meta_page_title'  => 'Extrato da Dívida / Fiado #:id',
        'header_title'     => 'Dívida',
        'fallback_client'  => 'Cliente Avulso',
        'subtitle'         => 'Extrato completo de cobrança, histórico de amortizações e detalhes dos artigos vinculados.',
        'back'             => 'Voltar',
        'print_statement_title' => 'Imprimir Extrato da Conta em A4',
        'statement_a4'     => 'Extrato A4',
        'register_payment' => 'Registar Pagamento',
        'card_original_label' => 'Valor Original da Dívida',
        'card_original_desc' => 'Montante inicial contratado',
        'card_paid_desc'   => 'Soma de pagamentos validados',
        'card_balance_desc_paid' => 'Conta liquidada integralmente',
        'card_balance_desc_pending' => 'Valor remanescente a receber',
        'card_status_label' => 'Estado & Vencimento',
        'status_paid'      => 'Liquidado',
        'status_overdue'   => 'Vencido',
        'status_pending'   => 'Pendente',
        'limit_prefix'     => 'Limite:',
        'no_limit'         => 'Sem data limite estipulada',
        'debtor_dossier'   => 'Dossiê do Devedor',
        'id_contact_data'  => 'Identificação e dados de contacto',
        'full_name'        => 'Nome Completo',
        'phone_contact'    => 'Contacto Telefónico',
        'document_bi_nuit' => 'Documento (BI/NUIT)',
        'register_date'    => 'Data do Registo',
        'not_defined'      => 'Não definida',
        'responsible_operator' => 'Operador Responsável',
        'origin_sale'      => 'Venda de Origem',
        'sale_prefix'      => 'Venda #',
        'items_acquired'   => 'Artigos Adquiridos a Fiado',
        'items_suffix'     => 'item(s)',
        'th_product_service' => 'Produto / Serviço',
        'th_qty'           => 'Qtd',
        'product_misc'     => 'Produto Avulso',
        'payments_history' => 'Histórico de Amortizações & Pagamentos',
        'records_suffix'   => 'registo(s)',
        'th_payment_date'  => 'Data Pagamento',
        'th_method'        => 'Método',
        'th_operator'      => 'Operador',
        'th_amount_paid'   => 'Valor Amortizado',
        'th_receipt'       => 'Comprovativo',
        'fallback_cash'    => 'Dinheiro',
        'fallback_register' => 'Caixa',
        'receipt_a4_title' => 'Recibo Oficial A4',
        'thermal_title'    => 'Talão Térmico (80mm)',
        'thermal_label'    => 'Térmico',
        'download_pdf_title' => 'Descarregar PDF',
        'empty_payments'   => 'Nenhuma amortização registada até ao momento.',
        'modal_title'      => 'Registar Amortização de Fiado',
        'modal_amount_label' => 'Montante a Pagar (MT) *',
        'remaining_prefix' => 'Saldo restante:',
        'modal_method_label' => 'Forma de Pagamento *',
        'modal_date_label' => 'Data do Pagamento',
    ],

];
