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

    'create' => [
        'title'            => 'Novo Utilizador / Colaborador',
        'page_title'       => 'Cadastrar Utilizador',
        'heading'          => 'Novo Utilizador / Colaborador',
        'subtitle'         => 'Preencha os dados de credencial e informações contratuais.',
        'back_title'       => 'Voltar para a Lista',
        'back'             => 'Voltar',
        'photo'            => 'Foto de Perfil (Opcional)',
        'name'             => 'Nome Completo *',
        'employee_code'    => 'Código do Funcionário',
        'employee_code_ph' => 'Ex: EMP-004',
        'email'            => 'Email de Acesso *',
        'phone'            => 'Telefone de Contacto',
        'phone_ph'         => '+258 84 000 0000',
        'job_title'        => 'Cargo / Função Exercida',
        'job_title_ph'     => 'Ex: Técnico de Impressão, Gerente...',
        'document'         => 'Nº de BI / Documento',
        'document_ph'      => 'Ex: 110100234567M',
        'salary'           => 'Salário Base Mensal (MT)',
        'hire_date'        => 'Data de Admissão',
        'password'         => 'Palavra-passe *',
        'password_confirm' => 'Confirmar Palavra-passe *',
        'role'             => 'Nível de Permissão / Role *',
        'role_select'      => 'Selecione o nível...',
        'active'           => 'Conta Ativa no Sistema',
        'cancel'           => 'Cancelar',
        'save'             => 'Salvar Utilizador',
    ],

    'edit' => [
        'title'            => 'Editar Utilizador: :name',
        'page_title'       => 'Editar Utilizador',
        'subtitle'         => 'Edite as informações pessoais, cargo e permissões.',
        'photo'            => 'Atualizar Foto de Perfil',
        'phone'            => 'Telefone',
        'job_title'        => 'Cargo / Função',
        'document'         => 'Documento de Identificação',
        'password'         => 'Nova Palavra-passe (Deixar em branco para manter)',
        'password_confirm' => 'Confirmar Nova Palavra-passe',
        'role'             => 'Função / Role *',
        'active'           => 'Utilizador Ativo',
        'save'             => 'Atualizar Dados',
    ],

    'show' => [
        'title'              => 'Perfil: :name',
        'page_title'         => 'Perfil do Utilizador',
        'cargo_label'        => 'Cargo:',
        'back_title'         => 'Voltar à Lista',
        'ficha'              => 'Ficha do Colaborador',
        'code'               => 'Código',
        'document_bi'        => 'Documento BI',
        'salary_undefined'   => 'Não definido',
        'temp_pw_title'      => 'Histórico de Senhas Temporárias',
        'temp_pw'            => 'Senhas Temporárias',
        'pay_history'        => 'Histórico de Vencimentos & Salários',
        'pay_new_title'      => 'Registar Novo Pagamento',
        'pay_new'            => 'Novo Pagamento',
        'th_date'            => 'Data',
        'th_month'           => 'Mês Ref.',
        'th_account'         => 'Conta',
        'th_amount'          => 'Valor Pago',
        'th_receipt'         => 'Comprovativo',
        'receipt_signed'     => 'Assinado',
        'receipt_pending'    => 'Pendente',
        'print_receipt'      => 'Imprimir Recibo',
        'upload_photo'       => 'Carregar Foto',
        'no_payments'        => 'Nenhum pagamento salarial registado.',
        'recent_activity'    => 'Atividades Recentes',
        'view_all'           => 'Ver Todas',
        'no_activity'        => 'Nenhuma atividade recente registada.',
        'pay_modal_title'    => 'Registar Pagamento Salarial: :name',
        'account_out'        => 'Conta de Saída *',
        'base_salary_mt'     => 'Salário Base (MT) *',
        'adjust_bonus'       => 'Ajuste / Bónus (±)',
        'payment_date'       => 'Data Pagamento *',
        'reference_month'    => 'Mês de Referência',
        'notes'              => 'Notas',
        'notes_ph'           => 'Observações...',
        'confirm_payment'    => 'Confirmar Pagamento',
        'upload_modal_title' => 'Carregar Recibo Assinado',
        'file_label'         => 'Ficheiro (JPEG, PNG ou PDF)',
        'save_receipt'       => 'Salvar Recibo',
    ],

    'details' => [
        'role_label'       => 'Cargo / Função:',
        'staff'            => 'Staff',
        'status_label'     => 'Estado da Conta:',
        'active'           => 'Ativo',
        'inactive'         => 'Inativo',
        'registered_label' => 'Data de Registo:',
        'edit_user'        => 'Editar Utilizador',
    ],

];
