<?php

return [
    'failed' => 'Os dados de acesso não correspondem aos nossos registos.',
    'password' => 'A palavra-passe fornecida está incorreta.',
    'throttle' => 'Muitas tentativas de acesso. Por favor, tente novamente em :seconds segundos.',

    'login' => [
        'title' => 'Entrar',
        'subtitle' => 'Plataforma de Gestão & Faturação',
        'login_placeholder' => 'E-mail, Usuário ou Telemóvel',
        'password_placeholder' => 'Palavra-passe',
        'toggle_password' => 'Mostrar / Ocultar Senha',
        'remember' => 'Lembrar-me',
        'forgot_password' => 'Esqueceu a senha?',
        'submit' => 'ENTRAR',
        'submitting' => 'Acedendo...',
    ],

    'change_password' => [
        'title' => 'Alterar Palavra-passe Temporária',
        'heading' => 'Palavra-passe Temporária',
        'description' => 'Por razões de segurança, defina uma nova palavra-passe definitiva para continuar.',
        'current_password' => 'Palavra-passe Atual (Temporária)',
        'new_password' => 'Nova Palavra-passe Definitiva',
        'confirm_password' => 'Confirmar Nova Palavra-passe',
        'submit' => 'Atualizar Palavra-passe & Entrar',
    ],

    'confirm_password' => [
        'title' => 'Confirmar senha',
        'subtitle' => 'Confirme a sua senha para continuar',
        'heading' => 'Confirmar senha',
        'description' => 'Esta é uma área segura. Confirme a sua palavra-passe antes de continuar.',
        'password' => 'Palavra-passe',
        'submit' => 'Confirmar',
    ],

    'forgot_password' => [
        'title' => 'Recuperar Senha',
        'subtitle' => 'Recupere o acesso à sua conta',
        'heading' => 'Recuperar senha',
        'description' => 'Informe o seu e-mail ou número de telemóvel para receber o código de recuperação por SMS ou link por e-mail.',
        'email_or_phone' => 'E-mail ou Telemóvel',
        'placeholder' => 'seu@email.com ou 841234567',
        'submit' => 'Continuar (E-mail ou SMS)',
        'back_to_login' => 'Voltar para o login',
    ],

    'reset_password' => [
        'title' => 'Redefinir senha',
        'subtitle' => 'Crie uma nova senha segura para a conta',
        'heading' => 'Nova senha',
        'description' => 'Confirme o e-mail e defina a sua nova senha.',
        'email' => 'E-mail',
        'password' => 'Senha',
        'confirm_password' => 'Confirmar senha',
        'submit' => 'Guardar nova senha',
    ],

    'verify' => [
        'title' => 'Verificar e-mail',
        'subtitle' => 'Confirme o seu endereço de e-mail',
        'heading' => 'Verificar e-mail',
        'description' => 'Antes de continuar, verifique se recebeu o link de confirmação no seu e-mail.',
        'resent' => 'Um novo link de verificação foi enviado para o seu e-mail.',
        'resend' => 'Reenviar link de verificação',
    ],

    'verify_email' => [
        'title' => 'Verificar e-mail',
        'subtitle' => 'Confirme a sua conta para continuar',
        'heading' => 'Verificar e-mail',
        'description' => 'Antes de continuar, confirme o endereço de e-mail usado na criação da conta.',
        'notice' => 'Enviámos um link para o endereço indicado. Clique no link para ativar a sua conta antes de continuar a usar o ZBIZ+.',
        'resend' => 'Reenviar verificação por e-mail',
        'logout' => 'Sair da conta',
    ],

    'verify_otp' => [
        'title' => 'Verificar Código SMS',
        'subtitle' => 'Redefinição de palavra-passe com código SMS',
        'heading' => 'Código de Verificação',
        'description_html' => 'Digite o código de 6 dígitos enviado por SMS para <strong class="text-sky-600 font-mono">:phone</strong>.',
        'otp_label' => 'Código SMS (6 Dígitos)',
        'new_password' => 'Nova Palavra-passe',
        'password_placeholder' => 'Mínimo 8 caracteres',
        'confirm_password' => 'Confirmar Nova Palavra-passe',
        'confirm_placeholder' => 'Repita a nova palavra-passe',
        'submit' => 'Gravar Nova Palavra-passe',
        'resend' => 'Reenviar Código',
        'go_to_login' => 'Ir para o Login',
    ],
];
