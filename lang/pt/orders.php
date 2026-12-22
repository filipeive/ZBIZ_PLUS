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

    'create' => [
        'meta_title'          => 'Novo Pedido / Encomenda',
        'meta_page_title'     => 'Registo de Nova Encomenda',
        'header_title'        => 'Novo Pedido / Ordem de Serviço',
        'subtitle'            => 'Registe artigos encomendados, datas previstas de entrega e sinal financeiro inicial.',
        'back_orders'         => 'Voltar aos Pedidos',
        'items_title'         => 'Itens da Encomenda',
        'select_product'      => 'Selecione produto ou serviço a incluir...',
        'add'                 => 'Adicionar',
        'th_item'             => 'Item / Artigo',
        'th_quantity'         => 'Quantidade',
        'th_unit_price'       => 'Preço Unit.',
        'th_subtotal'         => 'Subtotal',
        'th_action'           => 'Ação',
        'specs_title'         => 'Especificações do Pedido',
        'description_label'   => 'Descrição Detalhada do Pedido *',
        'description_ph'      => 'Especificações técnicas, dimensões, materiais pretendidos...',
        'internal_notes'      => 'Notas Internas',
        'notes_ph'            => 'Observações internas para a equipa de produção...',
        'customer_deadline'   => 'Cliente & Prazo',
        'phone_label'         => 'Contacto Telefónico',
        'delivery_date_label' => 'Data Prevista de Entrega',
        'table_label'         => 'Mesa',
        'no_table'            => 'Sem mesa / balcão',
        'seats'               => 'lugares',
        'priority_label'      => 'Prioridade *',
        'prio_medium'         => 'Média / Normal',
        'total_deposit'       => 'Total & Sinal',
        'total_estimated'     => 'Valor Total Estimado',
        'advance_deposit'     => 'Sinal Adiantado (MT)',
        'remaining_balance'   => 'Saldo Restante:',
        'save_order'          => 'Guardar Encomenda',
        'js_add_item'         => 'Adicione pelo menos um item à encomenda antes de gravar.',
    ],

    'edit' => [
        'meta_title'          => 'Editar Pedido #',
        'header_title'        => 'Editar Encomenda',
        'subtitle'            => 'Atualize os itens da ordem de serviço, cliente e condições financeiras.',
        'view_order'          => 'Ver Pedido',
        'back'                => 'Voltar',
        'description_label'   => 'Descrição / Ordem de Serviço *',
        'customer_id_title'   => 'Identificação do Cliente',
        'phone_label'         => 'Telefone de Contacto',
        'delivery_date_label' => 'Prazo de Entrega',
        'priority_label'      => 'Prioridade',
        'financial_summary'   => 'Resumo Financeiro',
        'total_estimated'     => 'Total Estimado:',
        'advance_paid'        => 'Adiantamento Pago (MT)',
        'pending_balance'     => 'Saldo Pendente:',
        'js_no_items'         => 'Nenhum item adicionado à encomenda.',
    ],

    'show' => [
        'meta_title'           => 'Pedido #',
        'meta_page_title'      => 'Detalhes do Pedido #',
        'order_label'          => 'Pedido',
        'created_at_prefix'    => 'Criado em',
        'date_unregistered'    => 'Data não registada',
        'thermal_pos'          => 'Talão Térmico POS (80mm)',
        'view_invoice'         => 'Ver Fatura',
        'edit_order'           => 'Editar Pedido',
        'complete_invoice'     => 'Concluir / Faturar',
        'priority_prefix'      => 'Prioridade',
        'table_prefix'         => 'Mesa:',
        'customer_prefix'      => 'Cliente:',
        'walk_in_customer'     => 'Cliente Avulso',
        'invoice_registered'   => 'Fatura Registada:',
        'pos_receipt_short'    => 'Talão POS',
        'order_total'          => 'Total da Encomenda',
        'remaining_prefix'     => 'Restante:',
        'settled'              => 'Liquidado',
        'order_date'           => 'Data do Pedido',
        'immediate'            => 'Imediato',
        'operator_responsible' => 'Operador Responsável',
        'operator_fallback'    => 'Operador',
        'payment_status'       => 'Estado do Pagamento',
        'partial_deposit'      => 'Parcial (Sinal Pago)',
        'payment_pending'      => 'Pagamento Pendente',
        'description_purpose'  => 'Descrição / Finalidade do Pedido',
        'notes_instructions'   => 'Observações & Instruções',
        'internal_note_label'  => 'Nota Interna:',
        'order_items'          => 'Itens do Pedido',
        'items_subtitle'       => 'Relação de artigos e serviços solicitados',
        'th_article_service'   => 'Artigo / Serviço',
        'th_unit_price'        => 'Preço Unitário',
        'catalog_product'      => 'Produto do Catálogo',
        'no_items'             => 'Nenhum item registado neste pedido.',
        'items_total'          => 'Total dos Itens:',
        'deposit_received'     => 'Sinal / Adiantamento Recebido:',
        'remaining_to_charge'  => 'Saldo Restante a Cobrar:',
        'settlement_status'    => 'Estado de Liquidação:',
        'fully_settled'        => 'Liquidado na Totalidade',
    ],

    'details' => [
        'customer_info'     => 'Informações do Cliente',
        'delivery_prefix'   => 'Entrega:',
        'overdue'           => 'Atrasado',
        'desc_priority'     => 'Descrição & Prioridade',
        'no_description'    => 'Sem descrição detalhada.',
        'th_price'          => 'Preço',
        'no_items_short'    => 'Nenhum item registado',
        'total_value'       => 'Valor Total:',
        'deposit_received'  => 'Sinal Recebido:',
        'remaining_value'   => 'Valor Restante:',
        'linked_debt'       => 'Dívida Vinculada',
        'debt_status'       => 'Estado da Dívida:',
        'original'          => 'Original',
        'remaining'         => 'Restante',
        'view_debt_dossier' => 'Ver Dossiê da Dívida',
        'full_page'         => 'Página Completa',
    ],

    'complete' => [
        'meta_title'               => 'Concluir Pedido #',
        'meta_page_title'          => 'Finalização da Encomenda #',
        'header'                   => 'Concluir & Despachar Pedido',
        'cancel'                   => 'Cancelar',
        'total_estimated'          => 'Total Estimado',
        'advance'                  => 'Sinal Adiantado',
        'balance_due'              => 'Saldo a Liquidar',
        'close_procedure'          => 'Destino / Procedimento de Fecho *',
        'opt_sale'                 => 'Gerar Venda Definitiva (Pagamento Imediato do Saldo)',
        'opt_debt'                 => 'Converter Saldo em Fiado / Dívida de Cliente',
        'payment_method_remaining' => 'Método de Pagamento do Valor Restante',
        'pm_cash'                  => 'Dinheiro em Caixa',
        'pm_card'                  => 'POS / Cartão',
        'info_sale'                => 'A encomenda será marcada como entregue e a fatura será gerada.',
        'debt_due_date'            => 'Data de Vencimento do Fiado',
        'info_debt'                => 'Será registada uma nova dívida em nome de :name.',
        'confirm'                  => 'Confirmar Conclusão',
    ],

];
