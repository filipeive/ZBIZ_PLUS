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
        public readonly int $available,
        public readonly int $requested,
    ) {
        parent::__construct(sprintf(
            'Stock insuficiente para «%s»: disponível %d, pedido %d.',
            $productName, $available, $requested
        ));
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
