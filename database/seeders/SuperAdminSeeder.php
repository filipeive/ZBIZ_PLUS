<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Services\Auth\SuperAdminProvisioner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Env;
use RuntimeException;

/**
 * Super admin da plataforma (C11.1).
 *
 * - Se já existir um super admin: não altera nada (nunca repõe palavras-passe).
 * - Se não existir: cria-o só com SUPERADMIN_EMAIL e SUPERADMIN_PASSWORD explícitos
 *   e robustos; caso contrário falha sem criar nada.
 * - Nunca imprime a palavra-passe.
 *
 * Já não é chamado pelo DatabaseSeeder: a criação inicial faz-se com
 * `php artisan zbiz:super-admin:create`. Este seeder fica disponível para
 * automatização explícita (`db:seed --class=SuperAdminSeeder`).
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $provisioner = app(SuperAdminProvisioner::class);
        $provisioner->superAdminRole();

        foreach ([
            'admin'   => 'Administrador da Empresa / Gerente Geral',
            'manager' => 'Gerente de Loja / Farmacêutico Responsável',
            'cashier' => 'Operador de Caixa / Balcão de Venda',
        ] as $name => $description) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web'], ['description' => $description]);
        }

        if ($provisioner->exists()) {
            $this->command?->info('Super admin já existe: nenhuma alteração feita (a palavra-passe nunca é reposta por seeders).');

            return;
        }

        $email = trim((string) Env::get('SUPERADMIN_EMAIL', ''));
        $password = Env::get('SUPERADMIN_PASSWORD');

        if ($email === '' || !is_string($password) || $password === '') {
            throw new RuntimeException(
                'Super admin não criado: defina SUPERADMIN_EMAIL e SUPERADMIN_PASSWORD, ou use '
                . '`php artisan zbiz:super-admin:create`. Não existe palavra-passe por omissão.'
            );
        }

        $user = $provisioner->create(
            (string) Env::get('SUPERADMIN_NAME', 'Super Admin'),
            $email,
            $password,
            Env::get('SUPERADMIN_PHONE')
        );

        $this->command?->info("Super admin criado: {$user->email} (a palavra-passe não é apresentada).");
    }
}
