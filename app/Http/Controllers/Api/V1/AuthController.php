<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Login and issue API token.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->with('role')->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['As credenciais fornecidas estão incorretas.'],
            ]);
        }

        if (!$user->is_active) {
            return response()->json(['message' => 'Conta desativada. Contacte o administrador.'], 403);
        }

        // C11.6: token com expiração absoluta (aditivo: campo expires_at na resposta).
        $issued = \App\Support\Auth\ApiTokenPolicy::issue($user, 'api-token');
        $token = $issued->plainTextToken;

        return response()->json([
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_at' => $issued->accessToken->expires_at?->toIso8601String(),
            'user'       => [
                'id'         => $user->id,
                'name'       => $user->name,
                'email'      => $user->email,
                'role'       => $user->role?->name,
                'tenant_id'  => $user->tenant_id,
                'branch_id'  => $user->branch_id,
                'is_active'  => $user->is_active,
            ],
        ]);
    }

    /**
     * Registo público de contas — DESACTIVADO (C9.5).
     *
     * Não existia nenhum cliente desta rota e ela criava utilizadores em qualquer
     * tenant indicado no pedido, devolvendo um token. Contas novas são criadas
     * apenas por provisionamento interno autorizado: o administrador da empresa
     * (UserController, permissão manage_users) ou o registo web de uma empresa nova.
     *
     * A resposta é sempre a mesma e o pedido não é validado, para não permitir
     * enumerar emails nem tenants. As tentativas ficam registadas sem dados sensíveis.
     */
    public function register(Request $request): JsonResponse
    {
        \Illuminate\Support\Facades\Log::warning('Tentativa de registo público na API recusada', [
            'ip'               => $request->ip(),
            'user_agent'       => \Illuminate\Support\Str::limit((string) $request->userAgent(), 120),
            'authenticated'    => $request->bearerToken() !== null,
            'tenant_requested' => $request->filled('tenant_id'),
            'email_sha256'     => $request->filled('email') ? hash('sha256', strtolower(trim((string) $request->input('email')))) : null,
        ]);

        return response()->json([
            'message' => 'O registo público de contas não está disponível. Peça ao administrador da sua empresa que crie a sua conta.',
        ], 403);
    }

    /**
     * Get the authenticated user.
     */
    public function user(Request $request): JsonResponse
    {
        return response()->json($request->user()->load('role'));
    }

    /**
     * Logout and revoke token.
     */
    public function logout(Request $request): JsonResponse
    {
        // C11.6: com token pessoal revoga-o; com sessão (Sanctum stateful) termina a sessão.
        $token = \App\Support\Auth\ApiTokenPolicy::currentTokenOf($request->user());
        if ($token) {
            $token->delete();
        } elseif ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Sessão encerrada com sucesso.']);
    }

    /**
     * C11.6: tokens da própria conta (sem o valor do token).
     */
    public function tokens(Request $request): JsonResponse
    {
        $current = \App\Support\Auth\ApiTokenPolicy::currentTokenOf($request->user());

        return response()->json([
            'data' => $request->user()->tokens()->orderByDesc('id')->get()->map(fn ($t) => [
                'id'           => $t->id,
                'name'         => $t->name,
                'created_at'   => $t->created_at?->toIso8601String(),
                'last_used_at' => $t->last_used_at?->toIso8601String(),
                'expires_at'   => $t->expires_at?->toIso8601String(),
                'current'      => $current && (int) $current->id === (int) $t->id,
            ])->values(),
        ]);
    }

    /**
     * C11.6: revogação individual de um token da própria conta (404 para tokens alheios).
     */
    public function revokeToken(Request $request, int $tokenId): JsonResponse
    {
        $token = $request->user()->tokens()->whereKey($tokenId)->first();
        abort_if(!$token, 404);
        $token->delete();

        return response()->json(['message' => 'Token revogado.']);
    }

    /**
     * Update profile.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $request->validate([
            'name'  => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'phone' => 'sometimes|nullable|string|max:20',
        ]);

        $user->update($request->only('name', 'email', 'phone'));

        return response()->json(['message' => 'Perfil atualizado.', 'user' => $user]);
    }

    /**
     * Change password.
     */
    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Senha atual incorreta.'], 422);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return response()->json(['message' => 'Senha alterada com sucesso.']);
    }

    /**
     * Forgot password — envia mesmo o link de redefinição.
     *
     * 1.9 (R-list): antes devolvia "sucesso" sem fazer nada (fluxo simulado). Agora usa o
     * broker Laravel, o mesmo do ramo de e-mail do fluxo web. A resposta é sempre neutra,
     * para não revelar se o e-mail existe (sem enumeração de contas); o rate limiting está
     * na rota (`throttle:5,1`).
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email']);

        Password::sendResetLink($request->only('email'));

        return response()->json([
            'message' => 'Se o email existir, receberá instruções de redefinição.',
        ]);
    }

    /**
     * Reset password — redefine mesmo a senha a partir do token.
     *
     * 1.9 (R-list): antes validava e devolvia "sucesso" sem redefinir nada. Agora usa o
     * broker Laravel: valida o token, grava a nova senha e regenera o `remember_token`.
     * A mudança de senha dispara a revogação dos tokens de API no modelo `User`
     * (`ApiTokenPolicy::revokeAll`), invalidando sessões de API anteriores.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'Não foi possível redefinir a senha. O token é inválido ou expirou.',
            ], 422);
        }

        return response()->json(['message' => 'Senha redefinida com sucesso.']);
    }
}
