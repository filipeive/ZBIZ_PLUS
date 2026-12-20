<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use Illuminate\Http\Request;

/**
 * C13 SEC-04: per_page sem limite devolvia tudo numa resposta (per_page=100000).
 * Mesmo limite que Api\V1\UserController já usava.
 */
trait BoundedPagination
{
    protected function perPage(Request $request, int $default = 20, int $max = 100): int
    {
        return min($max, max(1, (int) $request->get('per_page', $default)));
    }
}
