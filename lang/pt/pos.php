<?php

/*
|--------------------------------------------------------------------------
| Ponto de Venda (POS) — ecrã principal (PT)
|--------------------------------------------------------------------------
| Lote 1: index, cabeçalho, catálogo, carrinho e navegação móvel.
| (Modais, scripts e recibos seguem em lotes posteriores.)
*/

return [

    'index' => [
        'page_title' => 'ZBIZ+ POS 2.0 | Ponto de Venda & Frente de Caixa',
    ],

    'header' => [
        'go_dashboard'    => 'Ir para o Painel Principal',
        'main_counter'    => 'Balcão Principal',
        'operator'        => 'Operador',
        'shift'           => 'Turno',
        'close_drawer'    => 'Fechar Caixa',
        'close_shift_aria' => 'Encerrar turno de caixa atual',
        'open_drawer'     => 'Abrir Caixa',
        'open_shift_aria' => 'Abrir novo turno de caixa',
        'tables_aria'     => 'Abrir mapa de mesas do restaurante (F7)',
        'tables_title'    => 'Mapa de Mesas (F7)',
        'tables_label'    => 'Mesas:',
        'occupied_suffix' => 'ocupada(s)',
        'online'          => 'ONLINE',
        'offline_cache'   => 'OFFLINE (Vendas em Cache)',
        'sync'            => 'Sync',
        'review'          => 'Rever',
        'exit_title'      => 'Fechar Ponto de Venda e Voltar ao Painel Principal',
        'exit'            => 'Sair do POS',
    ],

    'catalog' => [
        'search_placeholder' => '[F2] Ler Código de Barras, SKU ou Nome...',
        'search_aria'    => 'Pesquisar produto por código de barras, SKU ou nome',
        'clear_search_aria' => 'Limpar texto de pesquisa',
        'all'            => 'Todos',
        'products'       => 'Produtos',
        'services'       => 'Serviços',
        'low_stock'      => 'Stock Baixo',
        'all_categories' => 'Todas Categorias',
        'loading'        => 'Carregando catálogo da loja...',
        'empty_title'    => 'Nenhum artigo ou serviço encontrado',
        'empty_sub'      => 'Tente pesquisar por outro termo ou limpe os filtros para visualizar os produtos disponíveis.',
        'clear_filters'  => 'Limpar Filtros e Ver Todos',
        'promo'          => 'PROMO',
        'service_label'  => 'Serviço',
        'qty_prefix'     => 'Qtd: ',
        'listed'         => 'Listados:',
        'items'          => 'Artigos:',
        'services_count' => 'Serviços:',
        'active'         => 'Catálogo Ativo',
    ],

    'cart' => [
        'customer_label'      => 'Cliente da Venda',
        'walk_in'             => 'Cliente Avulso (Consumidor Final)',
        'change_customer_aria' => 'Alterar cliente da venda atual (F4)',
        'customer_btn'        => '[F4] Cliente',
        'service_label'       => 'Atendimento:',
        'occupied'            => 'Ocupada',
        'free'                => 'Livre',
        'seats_suffix'        => 'lug.',
        'counter_sale'        => 'Venda Balcão (Sem Mesa)',
        'unlink_table_title'  => 'Desvincular mesa e voltar para Balcão',
        'change_table'        => 'Trocar Mesa',
        'tables_f7'           => 'Mesas (F7)',
        'open_bill'           => 'Conta em aberto:',
        'items_launched_suffix' => 'artigo(s) lançado(s)',
        'pull_consumption'    => 'Puxar Consumo',
        'empty_title'         => 'O carrinho está vazio',
        'empty_sub'           => 'Passe um leitor de código de barras ou selecione artigos no catálogo à esquerda.',
        'decrease_qty'        => 'Diminuir quantidade',
        'increase_qty'        => 'Aumentar quantidade',
        'remove_item'         => 'Remover artigo do carrinho',
        'discount'            => 'Desconto Comercial',
        'reset'               => 'Zerar',
        'fixed_value'         => 'Valor Fixo (MT):',
        'include_vat'         => 'Incluir IVA (16%)',
        'vat_included_title'  => 'Preços de venda já incluem os 16% de IVA',
        'included'            => 'Incluso',
        'vat_add_title'       => 'Adicionar 16% de IVA sobre o valor dos produtos',
        'exempt'              => 'Isento (Art. 9º)',
        'subtotal'            => 'Subtotal:',
        'discount_line'       => 'Desconto Comercial:',
        'vat_incl_line'       => 'IVA 16% (Incluso):',
        'vat_add_line'        => 'IVA 16% (+Adicional):',
        'tax_regime'          => 'Regime Fiscal:',
        'vat_exemption'       => 'Isenção de IVA (Art. 9º CIVA)',
        'total_due'           => 'TOTAL A PAGAR:',
        'clear'               => '[ESC] Limpar',
        'send_kitchen'        => 'Lançar na Cozinha',
        'close_table_bill'    => '[F9] FECHAR CONTA DA MESA',
        'cancel'              => '[ESC] Cancelar',
        'cancel_aria'         => 'Cancelar venda atual e esvaziar carrinho (ESC)',
        'finalize'            => '[F9] FINALIZAR',
        'finalize_aria'       => 'Abrir modal para finalizar a venda (F9)',
    ],

    'mobile' => [
        'catalog' => 'Catálogo',
        'cart'    => 'Carrinho',
    ],

];
