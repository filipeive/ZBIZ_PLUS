<?php

namespace Tests\Feature\Owner;

use App\Models\LandingSection;
use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\LandingPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LandingCmsTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName, string $email): User
    {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

        return User::create([
            'name'      => ucfirst($roleName) . ' User',
            'email'     => $email,
            'password'  => bcrypt('password123'),
            'role_id'   => $role->id,
            'is_active' => true,
        ]);
    }

    public function test_landing_seeder_creates_all_13_sections_and_does_not_overwrite_edits(): void
    {
        $this->seed(LandingPageSeeder::class);

        $this->assertDatabaseCount('landing_sections', 13);

        $hero = LandingSection::where('section_key', 'hero')->firstOrFail();
        $content = $hero->content;
        $content['headline'] = 'Título Personalizado pelo Dono';
        $hero->update(['content' => $content]);

        // Correr novamente não deve sobrescrever edições existentes
        $this->seed(LandingPageSeeder::class);

        $hero->refresh();
        $this->assertSame('Título Personalizado pelo Dono', $hero->content['headline']);
    }

    public function test_owner_cms_requires_super_admin_authentication(): void
    {
        $this->get(route('owner.cms.index'))->assertRedirect(route('login'));

        $admin = $this->createUserWithRole('admin', 'admin-cms-test@zbizpos.com');

        $this->actingAs($admin)->get(route('owner.cms.index'))->assertForbidden();
        $this->actingAs($admin)->put(route('owner.cms.update', 'hero'), [])->assertForbidden();
        $this->actingAs($admin)->post(route('owner.cms.reset', 'hero'))->assertForbidden();
        $this->actingAs($admin)->post(route('owner.cms.reset-all'))->assertForbidden();
    }

    public function test_super_admin_can_edit_hide_sanitize_and_reset_welcome_sections(): void
    {
        $this->seed(LandingPageSeeder::class);
        $owner = $this->createUserWithRole('super_admin', 'owner-cms-test@zbizpos.com');

        $this->actingAs($owner)
            ->get(route('owner.cms.index'))
            ->assertOk()
            ->assertSee('Editor da Página Inicial (Welcome)');

        // 1. Editar Hero e verificar na página pública
        $this->actingAs($owner)
            ->put(route('owner.cms.update', 'hero'), [
                'is_visible' => '1',
                'content' => [
                    'badge' => 'Selo Editado CMS',
                    'headline' => 'Sistema ERP Comercial Editado no CMS',
                    'subheadline' => 'Subtítulo customizado em Moçambique.',
                    'primary_cta_label' => 'Começar Agora CMS',
                    'secondary_cta_label' => 'Planos',
                    'checks_text' => "Offline Ready\nSuporte 24h",
                    'mobile_heading' => 'Apps Disponíveis',
                    'android_sub' => 'APK',
                    'android_label' => 'Android ZBIZ',
                    'android_url' => 'javascript:alert(1)',
                    'ios_sub' => 'Safari',
                    'ios_label' => 'iPhone ZBIZ',
                ],
            ])
            ->assertRedirect(route('owner.cms.index', ['section' => 'hero']));

        // 2. Ocultar secção FAQ e editar Footer + Planos
        $this->actingAs($owner)
            ->put(route('owner.cms.update', 'faq'), [
                'is_visible' => '0',
                'content' => [
                    'title' => 'Perguntas Ocultadas',
                    'items' => [
                        ['question' => 'Pergunta secreta', 'answer' => 'Resposta oculta'],
                    ],
                ],
            ])
            ->assertRedirect(route('owner.cms.index', ['section' => 'faq']));

        $this->actingAs($owner)
            ->put(route('owner.cms.update', 'footer'), [
                'is_visible' => '1',
                'content' => [
                    'brand_name' => 'ZBIZ',
                    'brand_accent' => '+',
                    'developer_credit' => '· Equipa Fdsmultiservices CMS',
                    'apk_label' => 'Baixar APK',
                    'apk_url' => 'https://zbizplus.online/downloads/zbiz-plus.apk',
                    'whatsapp_label' => '(+258) 86 213 4230',
                    'whatsapp_url' => 'https://wa.me/258862134230',
                    'email_label' => 'suporte@zbizplus.online',
                    'email_url' => 'mailto:suporte@zbizplus.online',
                    'copyright_brand' => 'ZBIZ+ Online',
                ],
            ])
            ->assertRedirect(route('owner.cms.index', ['section' => 'footer']));

        Cache::flush();

        $welcome = $this->get('/');
        $welcome->assertOk()
            ->assertSee('Sistema ERP Comercial Editado no CMS')
            ->assertSee('Offline Ready')
            ->assertSee('Equipa Fdsmultiservices CMS')
            ->assertDontSee('javascript:alert(1)')
            ->assertDontSee('Perguntas Ocultadas')
            ->assertDontSee('Pergunta secreta');

        // 3. Testar reset individual de secção e reset global
        $this->actingAs($owner)
            ->post(route('owner.cms.reset', 'hero'))
            ->assertRedirect(route('owner.cms.index', ['section' => 'hero']));

        $this->get('/')
            ->assertOk()
            ->assertSee('O sistema de gestão simples para vender, controlar o stock e fechar a caixa.');

        $this->actingAs($owner)
            ->post(route('owner.cms.reset-all'))
            ->assertRedirect(route('owner.cms.index'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Perguntas frequentes');
    }

    public function test_plan_prices_render_with_centavos_on_welcome_and_register_and_support_decimals_in_cms(): void
    {
        $this->seed(LandingPageSeeder::class);

        Plan::firstOrCreate(
            ['slug' => 'starter'],
            [
                'name' => 'Starter',
                'description' => 'Plano inicial de teste',
                'monthly_price' => 1250.00,
                'annual_price' => 12000.00,
                'max_branches' => 1,
                'max_users' => 2,
                'max_products' => 500,
                'features' => ['pos'],
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        $this->get('/')
            ->assertOk()
            ->assertSee('1.250,00')
            ->assertSee('2.950,00')
            ->assertSee('4.500,00')
            ->assertSee('5.500,00')
            ->assertDontSee('>1.250<', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('1.250,00 MT/mês');

        $owner = $this->createUserWithRole('super_admin', 'owner-cms-price-test@zbizpos.com');

        $this->actingAs($owner)
            ->put(route('owner.cms.update', 'plans'), [
                'is_visible' => '1',
                'content' => [
                    'eyebrow' => 'Planos',
                    'title' => 'Preços transparentes',
                    'subtitle' => 'Todos em Meticais.',
                    'cycle_monthly_label' => 'Mensal',
                    'cycle_semiannual_label' => 'Semestral · −10%',
                    'cycle_annual_label' => 'Anual · −20%',
                    'comparison_title' => 'Comparação',
                    'cards' => [
                        [
                            'slug' => 'starter',
                            'sector' => 'retail',
                            'name' => 'Starter Decimal',
                            'description' => 'Teste com centavos',
                            'monthly_price' => '1250.50',
                            'badge' => '',
                            'cta_label' => 'Experimente grátis',
                            'features_text' => '1 filial',
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('owner.cms.index', ['section' => 'plans']));

        Cache::flush();

        $this->get('/')
            ->assertOk()
            ->assertSee('1.250,50');
    }
}
