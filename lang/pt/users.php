<?php

/*
|--------------------------------------------------------------------------
| Utilizadores & Funcionários (PT)
|--------------------------------------------------------------------------
| Lote de listagens 10: users/index.blade.php (modos utilizadores e funcionários).
| Dados e accessors do modelo (role_display, employee_label, status_display,
| last_login_formatted, formatted_monthly_salary) não traduzidos.
*/

return [

    'index' => [
        // Título / cabeçalho (por modo)
        'page_title_employees' => 'Funcionários & Colaboradores',
        'page_title_users'     => 'Utilizadores do Sistema',
        'heading_employees'    => 'Gestão de Funcionários',
        'heading_users'        => 'Gestão de Utilizadores',
        'badge_employees'      => 'Equipa & RH',
        'badge_users'          => 'Gestão de Acessos',
        'records_suffix'       => 'registos',
        'desc_employees'       => 'Administração de cargos, dados contratuais e remuneração da equipa.',
        'desc_users'           => 'Controlo de utilizadores, funções, permissões de acesso e senhas.',

        // Comutador de vista
        'view_grid_title'    => 'Modo Cartão',
        'view_grid'          => 'Grid',
        'view_table_title'   => 'Modo Tabela',
        'view_table'         => 'Tabela',

        // Ações
        'payroll_title'      => 'Folha Salarial Mensal',
        'payroll'            => 'Folha Salarial',
        'new_employee'       => 'Novo Colaborador',
        'new_user'           => 'Novo Utilizador',

        // Métricas
        'metrics_heading'    => 'Métricas de Utilizadores & Acessos',
        'metrics_toggle_aria' => 'Alternar visualização de métricas',
        'show_metrics'       => 'Ver Métricas',
        'hide_metrics'       => 'Ocultar Métricas',
        'compact_total'      => 'Total:',
        'compact_active'     => 'Ativos:',
        'compact_admin'      => 'Admins:',
        'compact_manager'    => 'Gerentes:',
        'compact_staff'      => 'Staff / Op:',
        'compact_temp'       => 'Senha Temp:',
        'stat_total'         => 'Total',
        'stat_active'        => 'Ativos',
        'stat_admin'         => 'Admins',
        'stat_manager'       => 'Gerentes',
        'stat_staff'         => 'Staff / Op.',
        'stat_temp'          => 'Senha Temp.',

        // Filtros
        'search_ph'          => 'Buscar por nome, email ou cargo...',
        'filter_all_roles'   => 'Todas as Funções',
        'filter_all_status'  => 'Todos os Estados',
        'status_active'      => 'Ativos',
        'status_inactive'    => 'Inativos',
        'filter_submit_title' => 'Filtrar Resultados',
        'filter_submit'      => 'Filtrar',
        'filter_clear_title' => 'Limpar Filtros',
        'filter_clear'       => 'Limpar',
        'showing_prefix'     => 'A mostrar',
        'records_count_suffix' => 'registo(s)',

        // Cartão
        'cargo_label'        => 'Cargo:',
        'salary_label'       => 'Salário:',
        'view_profile'       => 'Ver Perfil',
        'edit'               => 'Editar',
        'delete'             => 'Excluir',
        'empty_title'        => 'Nenhum registo encontrado.',
        'empty_desc'         => 'Tente ajustar a pesquisa ou os filtros selecionados.',

        // Cabeçalhos de tabela
        'th_user'            => 'Utilizador',
        'th_job'             => 'Cargo & Doc.',
        'th_salary'          => 'Salário Base',
        'th_role'            => 'Função',
        'th_status'          => 'Estado',
        'th_last_login'      => 'Último Acesso',
        'th_actions'         => 'Ações',
        'no_document'        => 'Sem BI/Doc',
        'hire_prefix'        => 'Adm:',

        // Modal eliminar
        'delete_title'       => 'Confirmar Eliminação',
        'delete_text_before' => 'Tem a certeza que deseja eliminar o utilizador',
        'delete_text_after'  => '? Todos os acessos e permissões associadas serão revogados.',
        'cancel'             => 'Cancelar',
        'confirm_delete'     => 'Sim, Eliminar',
    ],

];
