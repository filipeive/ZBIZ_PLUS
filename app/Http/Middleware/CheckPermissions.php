<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Helpers\PermissionHelper;
use Symfony\Component\HttpFoundation\Response;

class CheckPermissions
{
    public function handle(Request $request, Closure $next, ...$permissions): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Verificar se a conta está ativa (forma mais robusta)
        if (isset($user->is_active) && !$user->is_active) {
            // C11.6: o guard de tokens (RequestGuard) não tem logout(); antes isto dava 500.
            $token = \App\Support\Auth\ApiTokenPolicy::currentTokenOf($user instanceof \App\Models\User ? $user : null);
            $token?->delete();
            $guard = Auth::guard();
            if ($guard instanceof \Illuminate\Contracts\Auth\StatefulGuard) {
                $guard->logout();
            } elseif ($request->hasSession()) {
                Auth::guard('web')->logout();
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Conta desativada. Contacte o administrador.'], 401);
            }

            return redirect()->route('login')
                ->withErrors(['account' => 'Sua conta está inativa. Entre em contato com o administrador.']);
        }

        // Se não há permissões específicas, apenas verificar se está logado e ativo
        if (empty($permissions)) {
            return $next($request);
        }

        // Verificar permissões específicas
        foreach ($permissions as $permissionGroup) {
            $orPermissions = explode('|', $permissionGroup);
            $granted = false;
            foreach ($orPermissions as $perm) {
                if (PermissionHelper::userCan(trim($perm))) {
                    $granted = true;
                    break;
                }
            }

            if (!$granted) {
                \Log::warning('Acesso negado', [
                    'user_id' => $user->id,
                    'user_role' => $user->role,
                    'permission' => $permissionGroup,
                    'url' => $request->url(),
                    'method' => $request->method(),
                ]);

                if ($request->ajax() || $request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Você não tem permissão para executar esta ação.',
                        'required_permission' => $permissionGroup
                    ], 403);
                }

                return redirect()->back()
                    ->withErrors([
                        'permission' => 'Você não tem permissão para acessar esta funcionalidade.'
                    ])
                    ->withInput();
            }
        }

        return $next($request);
    }
}