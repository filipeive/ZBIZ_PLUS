<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Role;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with structural production essentials.
     * ZERO test data, ZERO test users, ZERO test sales.
     */
    public function run(): void
    {
        // 1. Planos de Subscrição do ZBIZ+ e CMS da Landing Page.
        // C11.1: o super admin já não é criado aqui (sem palavras-passe por omissão);
        // usar `php artisan zbiz:super-admin:create` na instalação inicial.
        $this->call([
            PlanSeeder::class,
            LandingPageSeeder::class,
        ]);

        // 2. Perfis de Acesso Essenciais do Sistema
        $roles = [
            ['name' => 'super_admin', 'description' => 'Super Administrador da Plataforma'],
            ['name' => 'admin',       'description' => 'Administrador da Empresa / Gerente Geral'],
            ['name' => 'manager',     'description' => 'Gerente de Loja / Farmacêutico Responsável'],
            ['name' => 'cashier',     'description' => 'Operador de Caixa / Balcão de Venda'],
        ];

        foreach ($roles as $roleData) {
            Role::firstOrCreate(
                ['name' => $roleData['name'], 'guard_name' => 'web'],
                ['description' => $roleData['description']]
            );
        }

        if (!app(\App\Services\Auth\SuperAdminProvisioner::class)->exists()) {
            $this->command?->warn('Nenhum super admin existe. Crie-o com: php artisan zbiz:super-admin:create');
        }
    }
}
