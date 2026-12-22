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
        // Painel do carrinho (cart-panel)
        'cart' => [
            'total_pay'            => 'Total a Pagar',
            'summary_billing'      => 'Resumo & Faturação',
            'items'                => 'itens',
            'retro_date_title'     => 'Definir data/hora retroativa',
            'clear'                => 'Limpar',
            'close_cart_title'     => 'Fechar Carrinho',
            'customer'             => 'Cliente',
            'customer_ph'          => 'Cliente Final / Avulso',
            'contact'              => 'Contacto / Telemóvel',
            'datetime'             => 'Data & Hora da Transação',
            'items_in_cart'        => 'Artigos no Carrinho',
            'discount_f3'          => 'Desconto (F3)',
            'edit_prices'          => 'Editar Preços',
            'empty_title'          => 'Nenhum artigo selecionado',
            'empty_desc'           => 'Clique nos artigos do catálogo à esquerda para adicionar.',
            'general_discount'     => 'Desconto Geral na Venda',
            'value'                => 'Valor',
            'modality'             => 'Modalidade',
            'fixed_value'          => 'Valor Fixo (MT)',
            'percentage'           => 'Percentagem (%)',
            'apply_discount'       => 'Aplicar Desconto',
            'reset'                => 'Repor',
            'subtotal_gross'       => 'Subtotal Bruto:',
            'item_discount'        => 'Desconto nos Artigos:',
            'general_discount_row' => 'Desconto Geral:',
            'total_volume'         => 'Volume Total:',
            'net_total'            => 'Total Líquido',
            'payment_means'        => 'Meio de Pagamento',
            'pm_cash'              => 'Dinheiro (Numerário)',
            'pm_card'              => 'Cartão / TPA (POS)',
            'pm_transfer'          => 'Transferência Bancária',
            'pm_credit'            => 'Crédito / Conta Corrente',
            'notes'                => 'Observações',
            'notes_ph'             => 'Nota opcional na fatura...',
            'amount_received'      => 'Valor Recebido (MT)',
            'change_due'           => 'Troco a Devolver',
            'finalize_sale'        => 'Finalizar Venda (Ctrl+Enter)',
            'create_order'         => 'Criar Encomenda',
            'register_credit'      => 'Registar a Crédito',
        ],
        // Modais e gavetas (create-modals)
        'modals' => [
            'edit_prices_title'        => 'Ajuste Manual de Preços por Artigo',
            'th_article'               => 'Artigo',
            'th_qty'                   => 'Qtd',
            'th_base_price'            => 'Preço Base',
            'th_final_price'           => 'Preço Final (MT)',
            'th_unit_discount'         => 'Desconto Unit.',
            'cancel'                   => 'Cancelar',
            'save_changes'             => 'Salvar Alterações',
            'convert_order_title'      => 'Converter Carrinho em Encomenda',
            'customer_name'            => 'Nome do Cliente *',
            'phone'                    => 'Telefone',
            'description_instructions' => 'Descrição / Instruções *',
            'delivery_date'            => 'Data de Entrega',
            'priority'                 => 'Prioridade',
            'prio_low'                 => 'Baixa',
            'prio_medium'              => 'Média',
            'prio_high'                => 'Alta',
            'prio_urgent'              => 'Urgente',
            'estimated_amount'         => 'Valor Estimado (MT)',
            'advance'                  => 'Sinal / Adiantamento',
            'confirm_order'            => 'Confirmar Pedido',
            'debt_title'               => 'Venda a Crédito / Registar Dívida',
            'warning_label'            => 'Atenção:',
            'warning_text'             => 'Os produtos serão deduzidos do stock imediatamente e o saldo devedor será lançado na conta corrente do cliente.',
            'debt_desc'                => 'Descrição do Crédito *',
            'sale_date'                => 'Data da Venda *',
            'due_30d'                  => 'Vencimento (Padrão 30d)',
            'debt_notes'               => 'Notas / Termos de Pagamento',
            'debt_notes_ph'            => 'Condições acordadas com o cliente...',
            'confirm_credit'           => 'Confirmar Crédito',
        ],
    ],

];
