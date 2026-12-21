<?php

namespace Tests\Feature\I18n;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * 4.4 (passo 1): português é o idioma por omissão e as mensagens de validação
 * saem em PT, eliminando a mistura de idiomas (ecrã PT com erros em inglês).
 */
class DefaultLocaleTest extends TestCase
{
    public function test_application_default_locale_is_portuguese(): void
    {
        $this->assertSame('pt', config('app.locale'));
        $this->assertSame('pt', config('app.fallback_locale'));
        $this->assertSame('pt', app()->getLocale());
    }

    public function test_validation_messages_are_in_portuguese(): void
    {
        $validator = Validator::make(
            ['nome' => '', 'idade' => 'abc'],
            ['nome' => 'required', 'idade' => 'integer']
        );

        $this->assertTrue($validator->fails());

        $this->assertSame('O campo nome é obrigatório.', $validator->errors()->first('nome'));
        $this->assertSame('O campo idade deve ser um número inteiro.', $validator->errors()->first('idade'));
    }

    public function test_english_locale_still_resolves_english_messages(): void
    {
        app()->setLocale('en');

        $validator = Validator::make(['name' => ''], ['name' => 'required']);

        $this->assertTrue($validator->fails());
        $this->assertSame('The name field is required.', $validator->errors()->first('name'));

        app()->setLocale('pt');
    }
}
