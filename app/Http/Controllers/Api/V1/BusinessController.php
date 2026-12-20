<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicApi\PublicBusinessResource;
use App\Support\PublicApi\PublicTenant;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BusinessController extends Controller
{
    /**
     * Public business info endpoint — no auth required.
     *
     * C13 SEC-01: o tenant vem do IdentifyTenant (antes lia X-Tenant-ID directamente e ignorava
     * o utilizador autenticado); só empresas activas ou em período experimental são públicas; a
     * resposta só tem os campos de PublicBusinessResource (sem telefone, e-mail nem morada).
     */
    public function businessInfo(Request $request): JsonResponse
    {
        $tenant = PublicTenant::current();

        if (!$tenant) {
            return response()->json(['message' => 'Negócio não encontrado.'], 404);
        }

        return response()->json((new PublicBusinessResource($tenant))->resolve($request));
    }
}
