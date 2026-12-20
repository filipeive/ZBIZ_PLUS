<?php

namespace App\Support\Phone;

/**
 * Números de telemóvel moçambicanos (+258, 9 dígitos nacionais começados por 82–87).
 *
 * C13 (FUN-06): a recuperação por SMS usava ltrim($digits, '258'), que retira os
 * caracteres 2, 5 e 8 do início em vez do prefixo; "841112233" virava "25841112233".
 */
final class MozambiquePhone
{
    /** Número nacional de 9 dígitos, ou null se não for um telemóvel moçambicano. */
    public static function national(string $input): ?string
    {
        $digits = preg_replace('/\D/', '', $input) ?? '';

        if (strlen($digits) === 14 && str_starts_with($digits, '00258')) {
            $digits = substr($digits, 5);
        } elseif (strlen($digits) === 12 && str_starts_with($digits, '258')) {
            $digits = substr($digits, 3);
        }

        return preg_match('/^8[2-7]\d{7}$/', $digits) ? $digits : null;
    }

    /**
     * Formatos em que o número pode estar gravado em users.phone.
     *
     * @return list<string>
     */
    public static function lookupCandidates(string $input): array
    {
        $digits = preg_replace('/\D/', '', $input) ?? '';
        $national = self::national($input);

        if ($national === null) {
            return $digits === '' ? [] : [$digits];
        }

        return array_values(array_unique([
            $digits,
            $national,
            '258' . $national,
            '+258' . $national,
        ]));
    }

    /** "+258 84 *** **33": confirma o número sem o revelar por inteiro. */
    public static function mask(string $input): string
    {
        $national = self::national($input);
        if ($national === null) {
            $digits = preg_replace('/\D/', '', $input) ?? '';

            return strlen($digits) > 2 ? str_repeat('*', strlen($digits) - 2) . substr($digits, -2) : '**';
        }

        return '+258 ' . substr($national, 0, 2) . ' *** **' . substr($national, -2);
    }
}
