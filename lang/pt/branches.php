<?php

/*
|--------------------------------------------------------------------------
| Filiais & Lojas (PT)
|--------------------------------------------------------------------------
| Lote de listagens 11: branches/index.blade.php.
| Dados (nome, código, endereço, telefone) não traduzidos.
*/

return [

    'index' => [
        'title'              => 'Filiais & Lojas',
        'page_title'         => 'Gestão de Filiais e Unidades',

        // Cabeçalho
        'header'             => 'Unidades & Filiais da Empresa',
        'subtitle'           => 'Faça a gestão dos pontos de venda, armazéns e alterne entre unidades.',

        // Comutador de vista
        'view_grid_title'    => 'Modo Cartão (Mobile / Tablet)',
        'view_grid'          => 'Grid',
        'view_table_title'   => 'Modo Tabela (Desktop)',
        'view_table'         => 'Tabela',
        'new_branch'         => 'Registar Nova Filial',

        // Cartão / tabela
        'code_fallback'      => 'FL',
        'badge_main'         => 'Matriz / Sede',
        'active_now'         => 'Ativa Agora',
        'switch'             => 'Alternar',
        'address_fallback'   => 'Endereço não especificado',
        'phone_label'        => 'Telefone',
        'nd'                 => 'N/D',
        'collaborators_label' => 'Colaboradores',
        'users_suffix'       => 'utilizadores',
        'status_operating'   => 'Em Operação',
        'status_inactive'    => 'Inativa',
        'edit_branch'        => 'Editar Filial',
        'delete_confirm_grid' => 'Tem a certeza que deseja eliminar/desativar esta filial?',
        'delete_confirm_table' => 'Tem a certeza que deseja eliminar esta filial?',
        'delete_branch'      => 'Eliminar Filial',

        // Estado vazio (grelha)
        'empty_title'        => 'Nenhuma filial registada',
        'empty_desc'         => 'Crie a sua primeira filial para gerir stock e vendas em múltiplos locais.',

        // Cabeçalhos de tabela
        'th_code'            => 'Código & Filial',
        'th_type'            => 'Tipo / Sede',
        'th_address'         => 'Endereço',
        'th_contact'         => 'Contacto',
        'th_collaborators'   => 'Colaboradores',
        'th_status'          => 'Estado',
        'th_actions'         => 'Ações Rápidas',
        'badge_main_table'   => 'Sede / Matriz',
        'pos_point'          => 'Ponto de Venda',

        // Estado vazio (tabela)
        'empty_table'        => 'Nenhuma filial registada.',
    ],

    'form' => [
        'back'             => 'Voltar',
        'name'             => 'Nome da Filial / Loja *',
        'name_ph'          => 'Ex: Filial Matola Rio, Armazém Central, Loja Shopping...',
        'code'             => 'Código / Sigla',
        'code_ph'          => 'Ex: MAT-01',
        'phone'            => 'Telefone / Contacto',
        'phone_ph'         => 'Ex: +258 84 123 4567',
        'email'            => 'Email da Filial',
        'email_ph'         => 'Ex: matola@empresa.co.mz',
        'address'          => 'Endereço / Localização',
        'address_ph'       => 'Ex: Av. 25 de Setembro, Nº 123',
        'is_main_html'     => 'Definir como <strong>Matriz / Sede Principal</strong> da empresa',
        'is_active'        => 'Filial Ativa para Vendas, Stock e Turnos de Caixa',
        'cancel'           => 'Cancelar',
    ],

    'create' => [
        'title'      => 'Nova Filial',
        'page_title' => 'Registar Nova Filial / Loja',
        'heading'    => 'Adicionar Unidade',
        'subtitle'   => 'Registe uma nova loja, balcão de vendas ou armazém.',
        'submit'     => 'Registar Filial',
    ],

    'edit' => [
        'title'      => 'Editar Filial: :name',
        'page_title' => 'Editar Filial',
        'subtitle'   => 'Edite as informações cadastrais desta filial.',
        'submit'     => 'Guardar Alterações',
    ],

];
