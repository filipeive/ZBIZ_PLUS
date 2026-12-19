<?php

namespace App\Support\Auth;

use App\Models\User;
use App\Models\UserActivity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * C11.6 (C10-E2/R7): política dos tokens Sanctum.
 *
 * - Tokens novos têm `expires_at` absoluto (SANCTUM_TOKEN_TTL_MINUTES, 30 dias por omissão).
 * - Todos os tokens expiram por inactividade (SANCTUM_TOKEN_IDLE_MINUTES, 30 dias).
 * - Tokens antigos sem `expires_at` continuam aceites (transição sem logout em massa),
 *   sujeitos à inactividade e, se configurado, a SANCTUM_LEGACY_TOKENS_VALID_UNTIL.
 * - A conta tem de estar activa: um token de conta desactivada nunca autentica (401).
 * - Mudança/reposição de palavra-passe e desactivação revogam os tokens da conta.
 */
final class ApiTokenPolicy
{
    public static function issue(User $user, string $name = 'api-token'): NewAccessToken
    {
        $ttl = (int) config('sanctum.token_ttl_minutes', 0);

        return $user->createToken($name, ['*'], $ttl > 0 ? now()->addMinutes($ttl) : null);
    }

    /** Callback de Sanctum::authenticateAccessTokensUsing. */
    public static function accepts(PersonalAccessToken $token, bool $isValid): bool
    {
        if (!$isValid) {
            return false;
        }

        $user = $token->tokenable;
        if (!$user || (isset($user->is_active) && !$user->is_active)) {
            return false;
        }

        // S9 (N2): TTL absoluto também pela data de emissão (defesa em profundidade face a expires_at).
        // Só para tokens emitidos com expiração; os antigos (sem expires_at) seguem o corte legado.
        $ttl = (int) config('sanctum.token_ttl_minutes', 0);
        if ($ttl > 0 && $token->expires_at !== null && $token->created_at && $token->created_at->lt(now()->subMinutes($ttl))) {
            return false;
        }

        $idle = (int) config('sanctum.token_idle_minutes', 0);
        $lastSeen = $token->last_used_at ?? $token->created_at;
        if ($idle > 0 && $lastSeen && $lastSeen->lt(now()->subMinutes($idle))) {
            return false;
        }

        if ($token->expires_at === null && ($cutoff = self::legacyCutoff()) && now()->gte($cutoff)) {
            return false;
        }

        return true;
    }

    public static function legacyCutoff(): ?CarbonImmutable
    {
        $raw = trim((string) config('sanctum.legacy_tokens_valid_until', ''));
        if ($raw === '') {
            return null;
        }
        try {
            return CarbonImmutable::parse($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Token pessoal do pedido actual, se o utilizador se autenticou com um. */
    public static function currentTokenOf(?User $user): ?PersonalAccessToken
    {
        $token = $user?->currentAccessToken();

        return $token instanceof PersonalAccessToken ? $token : null;
    }

    /**
     * Revoga os tokens da conta. Devolve quantos foram revogados.
     * $keepCurrent: preserva o token com que o próprio utilizador fez o pedido.
     */
    public static function revokeAll(User $user, string $reason, bool $keepCurrent = false): int
    {
        $query = PersonalAccessToken::query()
            ->where('tokenable_type', $user->getMorphClass())
            ->where('tokenable_id', $user->getKey());

        if ($keepCurrent) {
            $actor = Auth::user();
            $current = $actor instanceof User && (int) $actor->getKey() === (int) $user->getKey()
                ? self::currentTokenOf($actor)
                : null;
            if ($current) {
                $query->whereKeyNot($current->getKey());
            }
        }

        $count = $query->delete();

        if ($count > 0) {
            UserActivity::create([
                'tenant_id'   => $user->tenant_id,
                'user_id'     => Auth::id() ?? $user->id,
                'action'      => 'api_tokens_revoked',
                'model_type'  => User::class,
                'model_id'    => $user->id,
                'description' => "{$count} token(s) de API revogado(s): {$reason}.",
            ]);
        }

        return $count;
    }
}
