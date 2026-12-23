<?php

/*
|--------------------------------------------------------------------------
| Estrutura da aplicação: barra de suporte, avisos de licença, rodapé, nav móvel (PT)
|--------------------------------------------------------------------------
*/

return [

    'support' => [
        'active'       => 'MODO SUPORTE TÉCNICO ATIVO:',
        'operating_on' => 'A operar na empresa',
        'branch'       => 'Filial',
        'client'       => 'Cliente',
        'main_branch'  => 'Sede',
        'leave'        => 'Sair do Suporte & Voltar ao Owner',
    ],

    'license' => [
        'expired_title'    => 'Acesso Operacional Expirado / Suspenso',
        'expired_desc'     => 'A licença desta empresa expirou. O sistema está em modo de somente-leitura e novas vendas ou alterações estão bloqueadas.',
        'activate'         => 'Activar Licença',
        'day'              => '{1}dia|[2,*]dias',
        'expiring_title'   => 'Atenção: A sua licença expira em :days :unit (:date)',
        'expiring_desc'    => 'Renove com antecedência para garantir a continuidade ininterrupta das vendas e emissão de talões.',
        'renew_whatsapp'   => 'Renovar no WhatsApp',
        'enter_key'        => 'Inserir Chave',
        'renew_notice'     => 'Aviso de Renovação: Licença ativa por mais :days dias (até :date)',
        'renew_notice_desc' => 'Contacte a equipa da Fdsmultiservices para emitir a renovação programada.',
        'contact_support'  => 'Contactar Suporte',
    ],

    'support_short' => 'Suporte',

    'footer' => [
        'tagline'       => 'Enterprise Cloud & POS Suite',
        'developed_by'  => 'Desenvolvido por',
        'whatsapp_support' => 'WhatsApp Suporte',
        'email_support' => 'Email de Suporte',
    ],

    'mobile' => [
        'companies'          => 'Empresas',
        'licenses'           => 'Licenças',
        'preregistrations_title' => 'Pré-Registos & Empresas',
        'cms_site'           => 'CMS Site',
        'accounts'           => 'Contas',
        'home'               => 'Início',
        'stock'              => 'Stock',
        'sales'              => 'Vendas',
        'open_pos_title'     => 'Abrir PDV / Caixa',
        'open_menu_title'    => 'Abrir Menu Lateral',
        'menu'               => 'Menu',
    ],

    'a11y' => [
        'close'           => 'Fechar',
        'remove_item'     => 'Remover item',
        'toggle_password' => 'Mostrar / ocultar palavra-passe',
        'search'          => 'Pesquisar',
    ],

];
