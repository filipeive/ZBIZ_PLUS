<?php

/*
|--------------------------------------------------------------------------
| Despesas & Gastos (PT)
|--------------------------------------------------------------------------
| Lote de listagens 9: expenses/index.blade.php (listagem + modais criar/editar
| despesa e mini-modal de categoria). Inclui strings em JS (Alpine).
| Dados (descrição, nomes de categoria/conta/produto, valores) não traduzidos.
*/

return [

    'index' => [
        // Secções / cabeçalho (fallbacks)
        'title_fallback'           => 'Despesas & Gastos',
        'subtitle_fallback'        => 'Controle de Despesas & Saídas de Caixa',
        'header_fallback'          => 'Despesas Registadas',
        'header_subtitle_fallback' => 'Registe custos operacionais, compras de materiais, rendas e saídas de caixa.',
        'badge_operational'        => 'Operacional',

        // Barra de ações
        'view_grid_title'    => 'Modo Cartão',
        'view_grid'          => 'Grid',
        'view_table_title'   => 'Modo Tabela',
        'view_table'         => 'Tabela',
        'filters_title'      => 'Filtros',
        'filters'            => 'Filtros',
        'categories_title'   => 'Categorias',
        'categories'         => 'Categorias',
        'new_expense_title'  => 'Nova Despesa',
        'new_expense'        => 'Nova Despesa',

        // Métricas
        'metrics_period'     => 'Métricas do Período',
        'show_metrics'       => 'Ver Métricas',
        'hide_metrics'       => 'Ocultar Métricas',
        'compact_total'      => 'Total Despesas:',
        'compact_avg'        => 'Média por Despesa:',
        'compact_highest'    => 'Maior Despesa:',
        'compact_lowest'     => 'Menor Despesa:',
        'stat_total'         => 'Total de Despesas',
        'stat_total_desc'    => 'Total de saídas confirmadas',
        'stat_avg'           => 'Média por Despesa',
        'stat_avg_desc'      => 'Valor médio por lançamento',
        'stat_highest'       => 'Maior Despesa',
        'stat_highest_desc'  => 'Maior valor único registado',
        'stat_lowest'        => 'Menor Despesa',
        'stat_lowest_desc'   => 'Menor valor único registado',

        // Filtros
        'filter_dates'       => 'Período de Datas',
        'filter_search'      => 'Pesquisar Descrição',
        'filter_search_ph'   => 'Procurar despesa...',
        'filter_submit'      => 'Filtrar',
        'filter_clear'       => 'Limpar',

        // Cartão / tabela
        'cat_fallback'       => 'Geral',
        'doc_label'          => 'Doc:',
        'attachment'         => 'Anexo',
        'attachment_title'   => 'Ver Comprovativo / Fatura Anexada',
        'amount_paid'        => 'Valor Pago',
        'edit_expense'       => 'Editar Despesa',
        'delete_confirm'     => 'Tem certeza que deseja apagar esta despesa?',
        'delete_expense'     => 'Apagar Despesa',
        'empty_period'       => 'Nenhuma despesa registada neste período.',

        // Métodos de pagamento / tipos de conta
        'pm_cash'            => 'Dinheiro',
        'pm_mpesa'           => 'M-Pesa',
        'pm_emola'           => 'e-Mola',
        'pm_mobile'          => 'Carteira Móvel',
        'pm_transfer'        => 'Transf. Bancária',
        'pm_card'            => 'Cartão',
        'acct_bank'          => 'Banco',
        'acct_generic'       => 'Conta',
        'cash_account_fallback' => 'Caixa Principal',

        // Cabeçalhos de tabela
        'th_date'            => 'Data',
        'th_description'     => 'Descrição da Despesa',
        'th_category'        => 'Categoria',
        'th_receipt'         => 'Nº Recibo / Doc',
        'th_method'          => 'Método Pagamento',
        'th_account'         => 'Conta Origem',
        'th_amount'          => 'Valor (MT)',
        'th_actions'         => 'Ações',

        // Modal criar
        'modal_new_title'    => 'Registar Nova Despesa',
        'modal_new_sub'      => 'Lance saídas de dinheiro do caixa ou contas bancárias',
        'errors_heading'     => 'Por favor, corrija os erros abaixo:',
        'field_description'  => 'Descrição do Gasto *',
        'field_description_ph' => 'Ex: Pagamento de Energia EDM / Água / Material de Limpeza',
        'field_category'     => 'Categoria da Despesa *',
        'quick_new'          => 'Nova',
        'manage'             => 'Gerir',
        'manage_title'       => 'Gerir categorias em nova aba',
        'select_category'    => 'Selecione a categoria',
        'operational_tag'    => '(Operacional)',
        'field_account'      => 'Conta Financeira (Origem) *',
        'select_account'     => 'Selecione a conta de saída',
        'balance_label'      => 'Saldo:',
        'field_amount'       => 'Valor do Gasto (MT) *',
        'field_date'         => 'Data do Pagamento *',
        'field_receipt'      => 'Nº Recibo / Fatura (Opcional)',
        'field_receipt_ph'   => 'Ex: FT 2026/894 ou REC-042',
        'field_file'         => 'Comprovativo (Ficheiro)',
        'file_formats'       => 'Formatos: PDF, JPG, PNG (máx. 5MB)',
        'link_stock'         => 'Vincular a Compra de Artigo / Stock (Opcional)',
        'field_product'      => 'Artigo do Catálogo',
        'select_product'     => 'Selecione o artigo...',
        'current_stock'      => 'Stock atual:',
        'field_quantity'     => 'Quantidade Adquirida',
        'cancel'             => 'Cancelar',
        'save_expense'       => 'Registar Despesa',

        // Modal editar
        'edit_modal_sub'     => 'Atualize categoria, conta financeira, valor, data ou comprovativo',
        'field_new_file'     => 'Novo Comprovativo (Opcional)',
        'view_current'       => 'Ver atual',
        'field_notes'        => 'Observações (Opcional)',
        'field_notes_ph'     => 'Notas internas ou observações...',
        'save_changes'       => 'Guardar Alterações',

        // Mini-modal categoria
        'cat_modal_title'    => 'Nova Categoria de Despesa',
        'cat_modal_sub'      => 'Classificação para controlo de custos',
        'cat_name'           => 'Nome da Categoria *',
        'cat_name_ph'        => 'Ex: Transporte / Combustível / Alimentação',
        'cat_desc'           => 'Descrição (Opcional)',
        'cat_desc_ph'        => 'Breve nota sobre a finalidade deste gasto',
        'cat_operational'    => 'Despesa Operacional',
        'cat_operational_hint' => '(visível no caixa do dia a dia)',
        'save_category'      => 'Guardar Categoria',
        'saving'             => 'A guardar...',

        // Strings JS (Alpine)
        'js_cat_required'    => 'O nome da categoria é obrigatório.',
        'js_cat_added'       => 'Categoria adicionada e selecionada!',
        'js_cat_error'       => 'Erro ao criar categoria.',
        'js_cat_comm_error'  => 'Erro de comunicação ao criar categoria.',
    ],

    'rent' => [
        'doc_title'         => 'Recibo de Renda - :ref',
        'title'             => 'Recibo de Renda',
        'ref'               => 'Ref:',
        'received_from'     => 'Recebemos de',
        'mr'                => 'Senhor',
        'landlord_fallback' => 'Proprietário / Gerente do Imóvel',
        'reference_month'   => 'Mês Referência',
        'location'          => 'Localização',
        'amount_of'         => 'A Importância de',
        'regarding'         => 'Referente a',
        'issue_date'        => 'Data de Emissão',
        'notes'             => 'Observações',
        'landlord_sign'     => 'Assinatura do Locador',
        'tenant_sign'       => 'Assinatura do Locatário',
        'legal_note'        => 'Este documento é um comprovante de quitação de aluguer.',
    ],

    'edit' => [
        'title'           => 'Editar Despesa #:id',
        'page_title'      => 'Editar Despesa & Saída de Caixa',
        'subtitle'        => 'Modifique a classificação, valor ou observações do pagamento.',
        'back'            => 'Voltar',
        'select_category' => 'Selecione uma categoria...',
        'account'         => 'Conta Financeira de Saída *',
        'select_account'  => 'Selecione a conta de caixa...',
        'date'            => 'Data da Despesa *',
        'amount'          => 'Valor da Saída (MT) *',
        'description'     => 'Descrição / Finalidade *',
        'description_ph'  => 'Ex: Pagamento de eletricidade, compra de suprimentos...',
        'receipt'         => 'Nº do Recibo / Fatura Fornecedor',
        'receipt_ph'      => 'Ex: FT 2026/089',
        'file'            => 'Comprovativo (Opcional)',
        'link_product'    => 'Vincular a Produto de Stock (Opcional)',
        'no_product'      => 'Nenhum produto vinculado',
        'in_stock'        => 'em stock',
        'quantity_ph'     => 'Quantidade',
        'notes'           => 'Observações Detalhadas',
        'submit'          => 'Atualizar Despesa',
    ],

    'show' => [
        'title'              => 'Detalhes da Despesa #:id',
        'page_title'         => 'Extrato da Despesa #:id',
        'back'               => 'Voltar às Despesas',
        'edit'               => 'Editar',
        'rent_receipt'       => 'Recibo de Renda',
        'cash_out'           => 'Saída de Caixa',
        'category_label'     => 'Categoria:',
        'amount_label'       => 'Montante Desembolsado',
        'payment_date'       => 'Data do Pagamento',
        'account'            => 'Conta Financeira',
        'registered_by'      => 'Registado Por',
        'system'             => 'Sistema',
        'notes_label'        => 'Notas / Observações',
        'receipt_title'      => 'Comprovativo de Pagamento',
        'upload'             => 'Carregar Comprovativo',
        'document_attached'  => 'Documento anexado',
        'view'               => 'Visualizar',
        'empty_receipt'      => 'Nenhum comprovativo anexado até ao momento.',
        'upload_modal_title' => 'Carregar Comprovativo Digital',
        'file_label'         => 'Ficheiro (JPEG, PNG ou PDF - Máx: 5MB)',
        'save_file'          => 'Guardar Ficheiro',
    ],

];
