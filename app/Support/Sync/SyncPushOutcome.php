<?php

namespace App\Support\Sync;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;

/**
 * C11.7 (C10-F04): resultado real de um envio de sincronização.
 *
 * Só são confirmados os registos que a nuvem devolve individualmente como `created` ou
 * `already_exists` para um offline_id enviado. Tudo o resto fica pendente e é reenviado
 * na próxima execução (o offline_id torna o reenvio idempotente no servidor).
 */
final class SyncPushOutcome
{
    public const SUCCESS = 'success';
    public const PARTIAL = 'partial';
    public const REJECTED = 'rejected';
    public const AUTH_ERROR = 'auth_error';
    public const VALIDATION_ERROR = 'validation_error';
    public const SERVER_ERROR = 'server_error';
    public const NETWORK_ERROR = 'network_error';
    public const INVALID_RESPONSE = 'invalid_response';

    private const CONFIRMED_STATUSES = ['created', 'already_exists'];
    private const MAX_SAMPLES = 5;

    /**
     * @param list<string> $confirmedSales     offline_ids confirmados
     * @param list<string> $confirmedMovements offline_ids confirmados
     * @param list<string> $errorSamples       amostra curta de erros, sem dados do corpo inteiro
     */
    private function __construct(
        public readonly string $status,
        public readonly int $sentSales,
        public readonly int $sentMovements,
        public readonly array $confirmedSales = [],
        public readonly array $confirmedMovements = [],
        public readonly ?int $httpStatus = null,
        public readonly string $message = '',
        public readonly array $errorSamples = [],
        public readonly ?array $json = null,
    ) {
    }

    /**
     * @param list<string> $sentSaleIds
     * @param list<string> $sentMovementIds
     */
    public static function fromResponse(Response $response, array $sentSaleIds, array $sentMovementIds): self
    {
        $code = $response->status();
        $json = self::decode($response);
        $sentS = count($sentSaleIds);
        $sentM = count($sentMovementIds);
        $serverMessage = is_array($json) && is_string($json['message'] ?? null) ? Str::limit($json['message'], 160) : '';

        if (!$response->successful()) {
            $status = match (true) {
                in_array($code, [401, 403], true) => self::AUTH_ERROR,
                $code === 422 => self::VALIDATION_ERROR,
                $code >= 500 => self::SERVER_ERROR,
                default => self::REJECTED,
            };
            $detail = is_array($json) && is_string($json['code'] ?? null) ? ' [' . Str::limit($json['code'], 40) . ']' : '';

            return new self($status, $sentS, $sentM, httpStatus: $code, message: trim("HTTP {$code}{$detail} {$serverMessage}"));
        }

        if (!is_array($json)) {
            return new self(self::INVALID_RESPONSE, $sentS, $sentM, httpStatus: $code, message: 'Resposta da nuvem não é JSON válido.');
        }
        if (($json['success'] ?? null) !== true) {
            $status = ($json['success'] ?? null) === false ? self::REJECTED : self::INVALID_RESPONSE;

            return new self($status, $sentS, $sentM, httpStatus: $code, message: $serverMessage ?: 'A nuvem não confirmou o lote.');
        }
        if (($sentS > 0 && !is_array($json['sales_results'] ?? null))
            || ($sentM > 0 && !is_array($json['movements_results'] ?? null))) {
            return new self(self::INVALID_RESPONSE, $sentS, $sentM, httpStatus: $code, message: 'Resposta da nuvem sem resultados por registo.', json: $json);
        }

        $samples = [];
        $answered = 0;
        $confirmedS = self::confirmed($json['sales_results'] ?? [], $sentSaleIds, 'venda', $samples, $answered);
        $confirmedM = self::confirmed($json['movements_results'] ?? [], $sentMovementIds, 'movimento', $samples, $answered);

        $sent = $sentS + $sentM;
        $ok = count($confirmedS) + count($confirmedM);
        $missing = $sent - $answered;
        $status = match (true) {
            $ok === $sent => self::SUCCESS,
            $ok > 0 => self::PARTIAL,
            $missing > 0 => self::INVALID_RESPONSE,
            default => self::REJECTED,
        };
        $message = match ($status) {
            self::SUCCESS => 'Todos os registos foram confirmados pela nuvem.',
            self::PARTIAL => "Só {$ok} de {$sent} registos foram confirmados; os restantes ficam pendentes."
                . ($missing > 0 ? " {$missing} sem resposta da nuvem." : ''),
            self::INVALID_RESPONSE => "Resposta incompleta: {$missing} de {$sent} registos sem resultado.",
            default => 'A nuvem rejeitou todos os registos enviados.',
        };

        return new self($status, $sentS, $sentM, $confirmedS, $confirmedM, $code, $message, array_slice($samples, 0, self::MAX_SAMPLES), $json);
    }

    public static function fromException(\Throwable $e, int $sentSales, int $sentMovements): self
    {
        $kind = $e instanceof ConnectionException && str_contains(strtolower($e->getMessage()), 'timed out')
            ? 'Tempo limite excedido'
            : 'Falha de ligação';

        return new self(self::NETWORK_ERROR, $sentSales, $sentMovements, message: $kind . ': ' . Str::limit($e->getMessage(), 160));
    }

    public function isSuccess(): bool
    {
        return $this->status === self::SUCCESS;
    }

    public function isPartial(): bool
    {
        return $this->status === self::PARTIAL;
    }

    /** A resposta é um lote válido da nuvem (completo ou parcial), cujo conteúdo pode ser lido. */
    public function isValidBatch(): bool
    {
        return in_array($this->status, [self::SUCCESS, self::PARTIAL], true);
    }

    public function pendingCount(): int
    {
        return ($this->sentSales + $this->sentMovements) - count($this->confirmedSales) - count($this->confirmedMovements);
    }

    public function label(): string
    {
        return match ($this->status) {
            self::SUCCESS => 'sucesso',
            self::PARTIAL => 'parcial',
            self::REJECTED => 'rejeitado',
            self::AUTH_ERROR => 'erro de autenticação/autorização',
            self::VALIDATION_ERROR => 'erro de validação',
            self::SERVER_ERROR => 'erro no servidor central',
            self::NETWORK_ERROR => 'erro de rede',
            self::INVALID_RESPONSE => 'resposta inválida ou incompleta',
            default => $this->status,
        };
    }

    public function toArray(): array
    {
        return [
            'status'              => $this->status,
            'label'               => $this->label(),
            'http_status'         => $this->httpStatus,
            'sent_sales'          => $this->sentSales,
            'sent_movements'      => $this->sentMovements,
            'confirmed_sales'     => count($this->confirmedSales),
            'confirmed_movements' => count($this->confirmedMovements),
            'pending'             => $this->pendingCount(),
            'message'             => $this->message,
            'errors'              => $this->errorSamples,
        ];
    }

    private static function decode(Response $response): ?array
    {
        try {
            $data = json_decode($response->body(), true, 64, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    /**
     * @param list<string> $sentIds
     * @param list<string> $samples
     * @return list<string>
     */
    private static function confirmed(mixed $results, array $sentIds, string $kind, array &$samples, int &$answered): array
    {
        if (!is_array($results)) {
            return [];
        }
        $sent = array_fill_keys($sentIds, true);
        $confirmed = [];
        $seen = [];
        foreach ($results as $row) {
            if (!is_array($row) || !is_string($row['offline_id'] ?? null) || !isset($sent[$row['offline_id']])) {
                continue;
            }
            $id = $row['offline_id'];
            if (!isset($seen[$id])) {
                $seen[$id] = true;
                $answered++;
            }
            if (in_array($row['status'] ?? null, self::CONFIRMED_STATUSES, true)) {
                $confirmed[$id] = true;
            } elseif (count($samples) < self::MAX_SAMPLES) {
                $samples[] = "{$kind} {$id}: " . Str::limit((string) ($row['status'] ?? 'sem estado'), 30)
                    . (isset($row['error']) && is_string($row['error']) ? ' — ' . Str::limit($row['error'], 80) : '');
            }
        }

        return array_keys($confirmed);
    }
}
