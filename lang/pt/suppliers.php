<?php

/*
|--------------------------------------------------------------------------
| Fornecedores & Parceiros Comerciais (PT)
|--------------------------------------------------------------------------
| Lote de listagens 8: suppliers/index.blade.php.
| Dados (nome, NUIT, contacto, telefone, dados bancários) não traduzidos.
*/

return [

    'index' => [
        'title'              => 'Fornecedores',
        'page_title'         => 'Gestão de Fornecedores & Parceiros',

        // Cabeçalho
        'header'             => 'Fornecedores & Parceiros Comerciais',
        'subtitle'           => 'Registo de entidades fornecedoras, coordenadas bancárias, compras e despesas associadas.',

        // Comutador de vista
        'view_grid_title'    => 'Modo Grelha',
        'view_grid'          => 'Grelha',
        'view_table_title'   => 'Modo Tabela',
        'view_table'         => 'Tabela',

        // Ação
        'new_supplier_title' => 'Novo Fornecedor',
        'new_supplier'       => 'Novo Fornecedor',

        // Métricas
        'indicators'         => 'Indicadores de Fornecimento',
        'show_metrics'       => 'Ver Métricas',
        'hide_metrics'       => 'Ocultar Métricas',

        // Barra compacta
        'compact_total'      => 'Total Fornecedores:',
        'compact_active'     => 'Ativos:',
        'compact_inactive'   => 'Inativos:',
        'compact_products'   => 'Artigos Vinculados:',

        // Cartões KPI
        'stat_total'          => 'Total de Fornecedores',
        'stat_total_desc'     => 'Parceiros comerciais cadastrados',
        'stat_active'         => 'Fornecedores Ativos',
        'stat_active_desc'    => 'Habilitados para compras e despesas',
        'stat_inactive'       => 'Fornecedores Inativos',
        'stat_inactive_desc'  => 'Desabilitados temporariamente',
        'stat_products'       => 'Artigos em Catálogo',
        'stat_products_desc'  => 'Produtos vinculados a fornecedores',

        // Filtros
        'search_ph'          => 'Buscar por fornecedor, pessoa de contacto, NUIT ou telefone...',
        'filter_all_status'  => 'Todos os Estados',
        'status_active'      => 'Ativos (Habilitados)',
        'status_inactive'    => 'Inativos (Desabilitados)',
        'filter_submit'      => 'Filtrar',
        'filter_clear_title' => 'Limpar Filtros',

        // Cartão
        'nuit_label'         => 'NUIT:',
        'nd'                 => 'N/D',
        'toggle_active'      => 'Ativo (clique para desabilitar)',
        'toggle_inactive'    => 'Inativo (clique para habilitar)',
        'no_contact'         => 'Sem contacto',
        'stat_products_label' => 'Produtos',
        'stat_expenses_label' => 'Despesas',
        'disable'            => 'Desabilitar',
        'enable'             => 'Habilitar',
        'edit'               => 'Editar',

        // Estado vazio (grelha)
        'empty_grid_title'   => 'Nenhum fornecedor encontrado',
        'empty_grid_desc'    => 'Não existem parceiros comerciais registados com os parâmetros de pesquisa.',
        'empty_cta'          => 'Registar Novo Fornecedor',

        // Cabeçalhos de tabela
        'th_supplier'        => 'Fornecedor',
        'th_contact'         => 'Contacto / NUIT',
        'th_bank'            => 'Coordenadas Bancárias',
        'th_products'        => 'Produtos',
        'th_expenses'        => 'Despesas',
        'th_status'          => 'Estado',
        'th_actions'         => 'Ações',

        // Tabela
        'terms_label'        => 'Termos:',
        'toggle_title'       => 'Clique para alternar estado',
        'badge_enabled'      => 'Habilitado',
        'badge_disabled'     => 'Desabilitado',
        'edit_supplier'      => 'Editar Fornecedor',

        // Estado vazio (tabela)
        'empty_table_title'  => 'Nenhum fornecedor cadastrado',
        'empty_table_desc'   => 'Não existem fornecedores correspondentes aos critérios de pesquisa.',
    ],

    'form' => [
        'back'             => 'Voltar aos Fornecedores',
        'name'             => 'Nome da Empresa / Fornecedor',
        'name_ph'          => 'Ex: Distribuidora Farmacêutica Nacional, Lda',
        'contact_person'   => 'Pessoa de Contacto / Vendedor',
        'contact_ph'       => 'Ex: Dra. Ana Paula ou Sr. Carlos',
        'contact_edit_ph'  => 'Ex: Dra. Ana Paula',
        'phone'            => 'Telefone / Celular',
        'phone_ph'         => 'Ex: +258 84 999 8888',
        'email'            => 'Endereço de E-mail',
        'email_ph'         => 'pedidos@fornecedor.co.mz',
        'nuit'             => 'NUIT do Fornecedor',
        'nuit_ph'          => 'Ex: 400987654',
        'nuit_hint'        => 'Importante para faturação e despesas comerciais',
        'address'          => 'Endereço / Armazém',
        'address_ph'       => 'Ex: Zona Industrial da Machava, Matola',
        'bank_details'     => 'Dados Bancários (BIM, BCI, NIB, IBAN)',
        'bank_details_ph'  => 'Ex: Millennium BIM - Conta: 123456789 | NIB: 000100000012345678901',
        'payment_terms'    => 'Termos & Prazos de Pagamento',
        'payment_terms_ph' => 'Ex: Pronto Pagamento, 15 Dias, 30 Dias',
        'terms_edit_ph'    => 'Ex: Pronto Pagamento, 30 Dias',
        'is_active'        => 'Fornecedor Ativo / Habilitado',
        'notes'            => 'Notas & Observações Internas',
        'notes_ph'         => 'Informações de produtos fornecidos, prazos de entrega, descontos acordados...',
        'cancel'           => 'Cancelar',
    ],

    'create' => [
        'title'      => 'Novo Fornecedor',
        'page_title' => 'Registar Novo Fornecedor',
        'heading'    => 'Novo Fornecedor Comercial',
        'subtitle'   => 'Registe os dados cadastrais, pessoa de contacto, NUIT e coordenadas bancárias do parceiro.',
        'save'       => 'Guardar Fornecedor',
    ],

    'edit' => [
        'title'      => 'Editar Fornecedor - :name',
        'page_title' => 'Editar Fornecedor',
        'heading'    => 'Editar Fornecedor: :name',
        'subtitle'   => 'Atualize os dados cadastrais, contactos e condições de pagamento do parceiro.',
        'update'     => 'Atualizar Fornecedor',
    ],

];
