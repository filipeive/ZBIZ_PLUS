<?php

namespace Tests\Feature\Security;

use App\Services\SmsService;
use Tests\TestCase;

/**
 * C13: o .env local tem credenciais reais do httpSMS. A suite não pode herdá-las,
 * senão os testes de recuperação, pré-registo e aprovação enviam SMS reais.
 */
class TestSuiteSmsSafetyTest extends TestCase
{
    public function test_sms_credentials_are_blank_in_the_test_environment(): void
    {
        $this->assertEmpty(config('services.httpsms.key'));
        $this->assertEmpty(env('HTTPSMS_KEY'));
        $this->assertEmpty(env('HTTPSMS_API_KEY'));
    }

    public function test_sms_service_refuses_to_send_without_credentials(): void
    {
        [$sent, $message] = SmsService::sendSms('841234567', 'teste');

        // A salvaguarda da Fase A recusa SMS em ambiente testing antes mesmo de olhar
        // para as credenciais, por isso a mensagem é a do bloqueio de testing.
        $this->assertFalse($sent);
        $this->assertStringContainsString('disabled in the test environment', $message);
    }
}
