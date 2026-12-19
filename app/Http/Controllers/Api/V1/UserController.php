<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Auth\PermissionDelegation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Gestão de utilizadores pela API (C11.3): mesmo tenant, papéis atribuíveis
 * segundo a política de delegação, admins só geridos por admins, super admins
 * só pelo super admin, e ninguém altera o próprio papel.
 */
class UserController extends Controller
{
    private function tenantId(Request $request): ?int
    {
        return $request->user()?->tenant_id;
    }

    private function authorizeTarget(Request $request, User $user): void
    {
        abort_if($this->tenantId($request) === null || (int) $user->tenant_id !== (int) $this->tenantId($request), 404);
        abort_unless(PermissionDelegation::canManageUser($request->user(), $user), 403, 'Sem autorização para gerir este utilizador.');
    }

    private function roleRule(Request $request, ?int $keepRoleId = null): \Illuminate\Validation\Rules\In
    {
        $ids = PermissionDelegation::assignableRoleIds($request->user(), $request->user()->tenant);
        if ($keepRoleId !== null) {
            $ids[] = $keepRoleId;
        }

        return Rule::in(array_values(array_unique($ids)));
    }

    private function branchRule(Request $request): \Illuminate\Validation\Rules\Exists
    {
        return Rule::exists('branches', 'id')->where('tenant_id', $this->tenantId($request));
    }

    public function index(Request $request): JsonResponse
    {
        $users = User::where('tenant_id', $this->tenantId($request))
            ->with('role')
            ->orderBy('name')
            ->paginate(min(100, max(1, (int) $request->get('per_page', 20))));

        return response()->json($users);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        abort_if((int) $user->tenant_id !== (int) $this->tenantId($request), 404);

        return response()->json(['data' => $user->load('role')]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => 'required|email|unique:users',
            'password'  => 'required|string|min:8',
            'role_id'   => ['required', $this->roleRule($request)],
            'branch_id' => ['nullable', $this->branchRule($request)],
            'phone'     => 'nullable|string|max:20',
            'job_title' => 'nullable|string|max:100',
        ]);

        $data['tenant_id'] = $this->tenantId($request);
        $data['password']  = Hash::make($data['password']);
        $data['is_active'] = true;

        $user = User::create($data);

        return response()->json(['message' => 'Utilizador criado.', 'data' => $user->load('role')], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorizeTarget($request, $user);

        $data = $request->validate([
            'name'      => 'sometimes|string|max:255',
            'phone'     => 'nullable|string|max:20',
            'job_title' => 'nullable|string|max:100',
            'branch_id' => ['nullable', $this->branchRule($request)],
            'role_id'   => ['nullable', $this->roleRule($request, (int) $user->role_id)],
        ]);

        if (isset($data['role_id']) && (int) $user->id === (int) $request->user()->id && (int) $data['role_id'] !== (int) $user->role_id) {
            throw ValidationException::withMessages(['role_id' => 'Não pode alterar o seu próprio papel.']);
        }
        if (array_key_exists('role_id', $data) && $data['role_id'] === null) {
            unset($data['role_id']);
        }

        $user->update($data);

        return response()->json(['message' => 'Utilizador atualizado.', 'data' => $user]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorizeTarget($request, $user);
        abort_if((int) $user->id === (int) $request->user()->id, 422, 'Não pode eliminar a sua própria conta.');

        $user->delete();

        return response()->json(['message' => 'Utilizador eliminado.']);
    }

    public function toggleStatus(Request $request, User $user): JsonResponse
    {
        $this->authorizeTarget($request, $user);
        abort_if((int) $user->id === (int) $request->user()->id, 422, 'Não pode desactivar a sua própria conta.');

        $user->update(['is_active' => !$user->is_active]);

        return response()->json(['message' => 'Estado alterado.', 'is_active' => $user->is_active]);
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $this->authorizeTarget($request, $user);

        $request->validate(['password' => 'required|string|min:8|confirmed']);
        $user->update(['password' => Hash::make($request->password)]);

        return response()->json(['message' => 'Senha redefinida com sucesso.']);
    }

    /**
     * C11.6: revogação administrativa dos tokens de API (mesmas regras de hierarquia).
     */
    public function revokeTokens(Request $request, User $user): JsonResponse
    {
        $this->authorizeTarget($request, $user);
        $count = \App\Support\Auth\ApiTokenPolicy::revokeAll($user, 'revogação administrativa');

        return response()->json(['message' => 'Tokens revogados.', 'revoked' => $count]);
    }
}
