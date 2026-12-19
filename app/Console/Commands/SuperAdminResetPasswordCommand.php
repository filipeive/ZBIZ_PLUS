<?php

namespace App\Console\Commands;

use App\Console\Concerns\ReadsPrivilegedPassword;
use App\Models\User;
use App\Services\Auth\SuperAdminProvisioner;
use Illuminate\Console\Command;
use Throwable;

/** C11.1: recuperação de acesso do super admin (revoga tokens, sessões e "lembrar-me"). */
class SuperAdminResetPasswordCommand extends Command
{
    use ReadsPrivilegedPassword;

    protected $signature = 'zbiz:super-admin:reset-password
                            {--email= : Email do super admin}
                            {--password-stdin : Ler a nova palavra-passe da entrada padrão}';

    protected $description = 'Define uma nova palavra-passe para um super admin existente e revoga os seus acessos activos';

    public function handle(SuperAdminProvisioner $provisioner): int
    {
        $email = mb_strtolower(trim((string) $this->option('email')));
        $user = $email !== '' ? User::withoutGlobalScopes()->where('email', $email)->first() : null;

        if (!$user || !$user->isSuperAdmin()) {
            $this->error('Não existe um super admin com esse email.');

            return self::FAILURE;
        }

        if ($this->input->isInteractive() && !$this->option('password-stdin')
            && !$this->confirm("Definir nova palavra-passe para {$user->email} e terminar todas as sessões e tokens desta conta?", false)) {
            $this->line('Operação cancelada.');

            return self::FAILURE;
        }

        $password = $this->readPrivilegedPassword();
        if ($password === null) {
            $this->error('Palavra-passe não fornecida. Nada foi alterado.');

            return self::FAILURE;
        }

        try {
            $provisioner->resetPassword($user, $password);
        } catch (Throwable $e) {
            $this->error($e->getMessage() . ' Nada foi alterado.');

            return self::FAILURE;
        } finally {
            $password = null;
        }

        $this->info("Palavra-passe de {$user->email} redefinida; sessões e tokens revogados.");

        return self::SUCCESS;
    }
}
