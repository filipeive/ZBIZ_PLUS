<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** S9 (P4): saída de stock acima do disponível. Mensagem de negócio, segura para o cliente. */
class InsufficientStockException extends DomainException
{
    public function __construct(
        public readonly string $productName,
        public readonly float $available,
        public readonly float $requested,
    ) {
        parent::__construct(sprintf(
            'Stock insuficiente para «%s»: disponível %s, pedido %s.',
            $productName, self::format($available), self::format($requested)
        ));
    }

    /** Mostra inteiros como "10" e fraccionados como "1.5", sem zeros à direita. */
    private static function format(float $value): string
    {
        $formatted = number_format($value, 3, '.', '');

        return str_contains($formatted, '.') ? rtrim(rtrim($formatted, '0'), '.') : $formatted;
    }

    public function render(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->getMessage(),
                'code'    => 'insufficient_stock',
                'errors'  => ['items' => [$this->getMessage()]],
            ], 422);
        }

        return back()->withInput()->with('error', $this->getMessage());
    }
}
