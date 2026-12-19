<?php

namespace App\Console\Commands;

use App\Console\Concerns\ReadsPrivilegedPassword;
use App\Services\Auth\SuperAdminProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Env;
use Throwable;

/** C11.1: criação inicial do super admin, separada dos seeders de dados. */
class SuperAdminCreateCommand extends Command
{
    use ReadsPrivilegedPassword;

    protected $signature = 'zbiz:super-admin:create
                            {--email= : Email do super admin (ou SUPERADMIN_EMAIL)}
                            {--name= : Nome (ou SUPERADMIN_NAME)}
                            {--phone= : Telemóvel (ou SUPERADMIN_PHONE)}
                            {--password-stdin : Ler a palavra-passe da entrada padrão}';

    protected $description = 'Cria o super admin da plataforma com uma palavra-passe explícita (nunca impressa)';

    public function handle(SuperAdminProvisioner $provisioner): int
    {
        $email = trim((string) ($this->option('email') ?: Env::get('SUPERADMIN_EMAIL', '')));
        if ($email === '' && $this->input->isInteractive()) {
            $email = trim((string) $this->ask('Email do super admin'));
        }
        if ($email === '') {
            $this->error('Indique o email (--email ou SUPERADMIN_EMAIL).');

            return self::FAILURE;
        }

        $password = $this->readPrivilegedPassword('SUPERADMIN_PASSWORD');
        if ($password === null) {
            $this->error('Palavra-passe não fornecida. Use o modo interactivo, --password-stdin ou SUPERADMIN_PASSWORD. Nada foi criado.');

            return self::FAILURE;
        }

        try {
            $user = $provisioner->create(
                (string) ($this->option('name') ?: Env::get('SUPERADMIN_NAME', 'Super Admin')),
                $email,
                $password,
                $this->option('phone') ?: Env::get('SUPERADMIN_PHONE')
            );
        } catch (Throwable $e) {
            $this->error($e->getMessage() . ' Nada foi criado.');

            return self::FAILURE;
        } finally {
            $password = null;
        }

        $this->info("Super admin criado: {$user->email} (a palavra-passe não é apresentada).");

        return self::SUCCESS;
    }
}
