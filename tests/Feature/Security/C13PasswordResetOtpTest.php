<?php

namespace Tests\Feature\Security;

use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Phone\MozambiquePhone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * C13 SEC-02 / SEC-09 / FUN-06: recuperação de palavra-passe por SMS.
 *
 * Cenário reproduzido na auditoria: 40 OTP errados seguidos e o código certo continuava a
 * repor a palavra-passe; números não registados davam uma mensagem diferente; o número de
 * destino aparecia por inteiro; "841112233" era procurado como "25841112233".
 */
class C13PasswordResetOtpTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'NovaSenhaSegura123';

    private function makeUser(string $phone, ?Tenant $tenant = null): User
    {
        return User::factory()->create([
            'phone'     => $phone,
            'password'  => Hash::make('senha-antiga-123'),
            'tenant_id' => $tenant?->id,
        ]);
    }

    private function requestOtp(string $phone): TestResponse
    {
        return $this->post('/forgot-password', ['email' => $phone]);
    }

    private function submitOtp(string $otp): TestResponse
    {
        return $this->post('/forgot-password/verify-otp', [
            'otp'                   => $otp,
            'password'              => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ]);
    }

    private function wrongOtpFor(string $otp): string
    {
        return $otp === '111111' ? '222222' : '111111';
    }

    private function cachedOtp(User $user): ?string
    {
        return Cache::get("password_reset_otp_{$user->id}")['otp'] ?? null;
    }

    private function passwordWasReset(User $user): bool
    {
        return Hash::check(self::NEW_PASSWORD, $user->fresh()->password);
    }

    // ---- SEC-02: tentativas por código ---------------------------------------------------

    public function test_c13_scenario_forty_wrong_codes_then_the_right_one_does_not_reset_the_password(): void
    {
        $user = $this->makeUser('841112233');
        $this->requestOtp('841112233')->assertRedirect(route('password.otp.verify'));
        $otp = $this->cachedOtp($user);
        $this->assertNotNull($otp);

        for ($i = 0; $i < 40; $i++) {
            $this->submitOtp($this->wrongOtpFor($otp));
        }
        $this->submitOtp($otp);

        $this->assertFalse($this->passwordWasReset($user), 'Depois de 40 tentativas o código certo não pode repor a palavra-passe.');
        $this->assertNull($this->cachedOtp($user));
    }

    public function test_code_is_invalidated_after_five_wrong_attempts_even_without_ip_throttling(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $user = $this->makeUser('841112233');
        $this->requestOtp('841112233');
        $otp = $this->cachedOtp($user);

        for ($i = 1; $i <= 4; $i++) {
            $this->submitOtp($this->wrongOtpFor($otp))->assertSessionHasErrors('otp');
            $this->assertSame($otp, $this->cachedOtp($user), "O código ainda é válido depois de {$i} erro(s).");
        }

        $this->submitOtp($this->wrongOtpFor($otp))
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');

        $this->assertNull($this->cachedOtp($user));
        $this->submitOtp($otp)->assertRedirect(route('password.request'));
        $this->assertFalse($this->passwordWasReset($user));
    }

    public function test_right_code_after_four_wrong_attempts_still_resets_the_password(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $user = $this->makeUser('841112233');
        $this->requestOtp('841112233');
        $otp = $this->cachedOtp($user);

        for ($i = 0; $i < 4; $i++) {
            $this->submitOtp($this->wrongOtpFor($otp));
        }

        $this->submitOtp($otp)->assertRedirect(route('login'))->assertSessionHas('success');
        $this->assertTrue($this->passwordWasReset($user));
        $this->assertNull($this->cachedOtp($user));
    }

    public function test_requesting_new_codes_does_not_give_unlimited_attempts_to_the_same_user(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $user = $this->makeUser('841112233');

        // Dois códigos × 5 erros = 10 falhas: o limite por utilizador e por hora.
        for ($round = 0; $round < 2; $round++) {
            $this->requestOtp('841112233');
            $otp = $this->cachedOtp($user);
            for ($i = 0; $i < 5; $i++) {
                $this->submitOtp($this->wrongOtpFor($otp));
            }
        }

        $this->requestOtp('841112233');
        $otp = $this->cachedOtp($user);
        $this->assertNotNull($otp, 'O terceiro pedido ainda está dentro do limite de envios.');

        $this->submitOtp($otp)->assertRedirect(route('password.request'));
        $this->assertFalse($this->passwordWasReset($user), 'Depois de 10 falhas numa hora nem o código certo é aceite.');
    }

    public function test_at_most_three_codes_are_sent_per_number_in_fifteen_minutes(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $user = $this->makeUser('841112233');

        $codes = [];
        for ($i = 0; $i < 4; $i++) {
            $this->requestOtp('841112233')->assertRedirect(route('password.otp.verify'));
            $codes[] = Cache::get("password_reset_otp_{$user->id}");
            Cache::forget("password_reset_otp_{$user->id}");
        }

        $this->assertNotNull($codes[0]);
        $this->assertNotNull($codes[2]);
        $this->assertNull($codes[3], 'O quarto pedido em 15 minutos não gera nem envia código.');
    }

    // ---- Limites por IP --------------------------------------------------------------------

    public function test_code_requests_are_throttled_per_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->requestOtp('84000000' . $i)->assertStatus(302);
        }

        $this->requestOtp('841234999')->assertStatus(429);
    }

    public function test_code_submissions_are_throttled_per_ip(): void
    {
        $this->makeUser('841112233');
        $this->requestOtp('841112233');

        $statuses = [];
        for ($i = 0; $i < 11; $i++) {
            $statuses[] = $this->submitOtp('000000')->status();
        }

        $this->assertSame(429, end($statuses));
    }

    // ---- SEC-09: enumeração e exposição do número ------------------------------------------

    public function test_registered_and_unregistered_numbers_get_the_same_response(): void
    {
        $this->makeUser('841112233');

        $known = $this->requestOtp('841112233');
        $known->assertRedirect(route('password.otp.verify'))
            ->assertSessionHas('status', PasswordResetLinkController::NEUTRAL_SENT_MESSAGE)
            ->assertSessionHasNoErrors();

        $this->flushSession();

        $unknown = $this->requestOtp('847770000');
        $unknown->assertRedirect(route('password.otp.verify'))
            ->assertSessionHas('status', PasswordResetLinkController::NEUTRAL_SENT_MESSAGE)
            ->assertSessionHasNoErrors();

        $this->get(route('password.otp.verify'))->assertOk();
    }

    public function test_unregistered_number_cannot_reset_anything_and_fails_like_a_wrong_code(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $victim = $this->makeUser('841112233');
        $this->requestOtp('847770000');

        $this->submitOtp('123456')->assertSessionHasErrors('otp');
        $this->assertFalse($this->passwordWasReset($victim));
    }

    public function test_full_phone_number_is_not_echoed_back(): void
    {
        $this->makeUser('841112233');
        $this->requestOtp('841112233');

        $page = $this->get(route('password.otp.verify'));
        $page->assertOk()
            ->assertDontSee('841112233')
            ->assertSee('+258 84 *** **33');
    }

    // ---- FUN-06: normalização ---------------------------------------------------------------

    /** @return array<string, array{string, string}> */
    public static function storedAndTypedNumbers(): array
    {
        return [
            'gravado nacional, escrito nacional'           => ['841112233', '841112233'],
            'gravado 258, escrito nacional (bug ltrim)'     => ['258841112233', '841112233'],
            'gravado +258, escrito nacional'                => ['+258841112233', '841112233'],
            'gravado nacional, escrito +258 com espaços'    => ['841112233', '+258 84 111 2233'],
            'gravado nacional, escrito 00258'               => ['851112233', '00258851112233'],
            'gravado 258, escrito com traços'               => ['258821112233', '82-111-2233'],
            'prefixo 86'                                    => ['861112233', '258861112233'],
            'prefixo 87'                                    => ['+258871112233', '871112233'],
        ];
    }

    /** @dataProvider storedAndTypedNumbers */
    public function test_user_is_found_whatever_format_the_number_was_stored_or_typed_in(string $stored, string $typed): void
    {
        $user = $this->makeUser($stored);

        $this->requestOtp($typed)->assertRedirect(route('password.otp.verify'));

        $this->assertNotNull($this->cachedOtp($user), "Número gravado '{$stored}' não encontrado a partir de '{$typed}'.");
    }

    public function test_normalisation_strips_the_prefix_not_the_characters(): void
    {
        $this->assertSame('841112233', MozambiquePhone::national('841112233'));
        $this->assertSame('841112233', MozambiquePhone::national('+258 84 111 2233'));
        $this->assertSame('825551234', MozambiquePhone::national('258825551234'));
        $this->assertNull(MozambiquePhone::national('811112233'), '81 não é prefixo móvel moçambicano.');
        $this->assertNull(MozambiquePhone::national('12345678'));

        $candidates = MozambiquePhone::lookupCandidates('841112233');
        $this->assertContains('258841112233', $candidates);
        $this->assertNotContains('25841112233', $candidates);
    }

    public function test_a_number_that_only_resembles_another_does_not_match_it(): void
    {
        // Com ltrim, "+258 8 4111 2233" e "41112233" chegavam a variantes partilhadas.
        $user = $this->makeUser('25841112233');
        $this->requestOtp('841112233');

        $this->assertNull($this->cachedOtp($user));
    }

    // ---- Isolamento ------------------------------------------------------------------------

    public function test_code_issued_for_one_user_cannot_reset_another_user(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $tenantA = Tenant::create(['name' => 'Loja A', 'slug' => 'loja-a-otp', 'business_type' => 'retail', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Loja B', 'slug' => 'loja-b-otp', 'business_type' => 'retail', 'status' => 'active']);
        $alice = $this->makeUser('841112233', $tenantA);
        $bob = $this->makeUser('842223344', $tenantB);

        $this->requestOtp('841112233');
        $aliceOtp = $this->cachedOtp($alice);

        $this->withSession([
            'password_reset_user_id'    => $bob->id,
            'password_reset_phone'      => 'x',
            'password_reset_expires_at' => now()->addMinutes(10)->getTimestamp(),
        ]);
        $this->submitOtp($aliceOtp);

        $this->assertFalse($this->passwordWasReset($bob));
        $this->assertFalse($this->passwordWasReset($alice));
    }

    public function test_expired_reset_session_is_refused(): void
    {
        $user = $this->makeUser('841112233');
        $this->requestOtp('841112233');
        $otp = $this->cachedOtp($user);

        $this->travel(16)->minutes();

        $this->submitOtp($otp)->assertRedirect(route('password.request'));
        $this->assertFalse($this->passwordWasReset($user));
    }
}
