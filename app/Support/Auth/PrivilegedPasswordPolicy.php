<?php

namespace App\Support\Auth;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Robustez mínima das palavras-passe de contas privilegiadas criadas por
 * comandos de instalação (super admin, administrador inicial de uma empresa).
 *
 * As mensagens nunca repetem a palavra-passe.
 */
final class PrivilegedPasswordPolicy
{
    public const MIN_LENGTH = 12;

    /** Palavras que tornam a palavra-passe previsível (comparação sem maiúsculas). */
    private const FORBIDDEN_FRAGMENTS = ['password', 'palavrapasse', 'senha', 'zbiz', 'zbpos', '123456', 'qwerty'];

    /** @return list<string> mensagens de erro; vazio quando aceite */
    public static function errors(?string $password, ?string $email = null): array
    {
        if (!is_string($password) || $password === '') {
            return ['A palavra-passe é obrigatória.'];
        }

        $validator = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', 'max:255', Password::min(self::MIN_LENGTH)->letters()->mixedCase()->numbers()->symbols()]],
            [],
            ['password' => 'palavra-passe']
        );

        $errors = $validator->errors()->get('password');

        if (preg_match('/\s/', $password)) {
            $errors[] = 'A palavra-passe não pode conter espaços.';
        }

        $lower = mb_strtolower($password);
        foreach (self::FORBIDDEN_FRAGMENTS as $fragment) {
            if (str_contains($lower, $fragment)) {
                $errors[] = 'A palavra-passe contém uma palavra ou sequência previsível.';
                break;
            }
        }

        $local = mb_strtolower((string) strstr((string) $email, '@', true));
        if (mb_strlen($local) >= 4 && str_contains($lower, $local)) {
            $errors[] = 'A palavra-passe não pode conter o nome do email.';
        }

        return array_values(array_unique($errors));
    }

    public static function passes(?string $password, ?string $email = null): bool
    {
        return self::errors($password, $email) === [];
    }
}
