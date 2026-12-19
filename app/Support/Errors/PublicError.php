<?php

namespace App\Support\Errors;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PDOException;
use Throwable;

/**
 * S9: mensagem de erro segura para devolver ao cliente.
 *
 * As mensagens de negócio (excepções lançadas pela própria aplicação) passam.
 * Erros de base de dados, erros do PHP e mensagens com SQL, caminhos ou
 * ficheiros são substituídos por um texto genérico com uma referência; o
 * detalhe fica apenas no log, associado a essa referência.
 */
final class PublicError
{
    private const GENERIC = 'Ocorreu um erro interno ao processar o pedido.';

    private const UNSAFE_PATTERNS = [
        '/SQLSTATE/i',
        '/\(Connection: /',
        '/\b(select|insert into|update|delete from)\s+[`"]?\w/i',
        '#(/home\d*/|/var/www/|/usr/|/tmp/|[A-Z]:\\\\)#',
        '/\.php\b/',
        '/\bvendor[\\\\\/]/',
        '/Stack trace/i',
    ];

    public static function message(Throwable $e, ?string $generic = null): string
    {
        if (self::isSafe($e)) {
            return Str::limit($e->getMessage(), 300);
        }

        $ref = self::reference($e);

        return ($generic ?? self::GENERIC) . ' (ref: ' . $ref . ')';
    }

    /** Referência curta registada no log com o detalhe completo. */
    public static function reference(Throwable $e): string
    {
        $ref = strtoupper(Str::random(8));
        Log::error('[PublicError ' . $ref . '] ' . get_class($e) . ': ' . $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        return $ref;
    }

    public static function isSafe(Throwable $e): bool
    {
        if ($e instanceof QueryException || $e instanceof PDOException || !$e instanceof \Exception) {
            return false;
        }

        $message = $e->getMessage();
        if ($message === '') {
            return false;
        }

        foreach (self::UNSAFE_PATTERNS as $pattern) {
            if (preg_match($pattern, $message)) {
                return false;
            }
        }

        return true;
    }
}
