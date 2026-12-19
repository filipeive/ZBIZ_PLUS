<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\FinancialAccount;
use App\Models\SalaryPayment;
use App\Models\UserActivity;
use App\Models\TemporaryPassword;
use App\Services\Billing\SubscriptionService;
use App\Services\FinancialService;
use App\Traits\LogsActivity; 
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use LogsActivity; 

    /**
     * Fields a tenant administrator may set through the user forms.
     * tenant_id, branch_id (on update) and audit columns are never mass-assigned from the request.
     */
    private const EDITABLE_FIELDS = [
        'name', 'employee_code', 'email', 'phone', 'monthly_salary', 'hire_date',
        'job_title', 'document_number', 'role_id', 'branch_id',
    ];

    /**
     * Users are not tenant-scoped globally, so every {user} route must check ownership.
     * Returns 404 (not 403) so the existence of other tenants' users is not revealed.
     */
    private function ensureSameTenant(User $user): void
    {
        $actor = auth()->user();
        // O super admin só tem âmbito global sem tenant activo (fora do modo suporte).
        if ($actor?->isSuperAdmin() && current_tenant_id() === null) {
            return;
        }

        $tenantId = current_tenant_id() ?? $actor?->tenant_id;
        abort_if($tenantId === null || (int) $user->tenant_id !== (int) $tenantId, 404);
    }

    /** C11.3: alvo tem de ser do mesmo tenant e gerível pelo actor (admins só por admins; super admin só pelo super admin). */
    private function ensureCanManage(User $user): void
    {
        $this->ensureSameTenant($user);
        abort_unless(\App\Support\Auth\PermissionDelegation::canManageUser(auth()->user(), $user), 403, 'Sem autorização para gerir este utilizador.');
    }

    /**
     * C11.3: papéis que o actor pode atribuir (o super_admin só pelo super admin; um
     * não-admin só atribui papéis cujas permissões já tem e não privilegiadas).
     */
    private function assignableRoles()
    {
        return Role::query()
            ->whereIn('id', \App\Support\Auth\PermissionDelegation::assignableRoleIds(auth()->user(), current_tenant()))
            ->get();
    }

    /** @param int|null $keepRoleId papel actual do alvo (pode ser mantido mesmo que o actor não o pudesse atribuir) */
    private function assignableRoleRule(?int $keepRoleId = null): \Illuminate\Validation\Rules\In
    {
        $ids = \App\Support\Auth\PermissionDelegation::assignableRoleIds(auth()->user(), current_tenant());
        if ($keepRoleId !== null) {
            $ids[] = $keepRoleId;
        }

        return \Illuminate\Validation\Rule::in(array_values(array_unique($ids)));
    }

    public function index(Request $request)
    {
        $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;
        $isEmployeesView = $request->routeIs('users.employees');
        $query = User::with(['role', 'activeTemporaryPasswords', 'branch'])->orderBy('name');

        if (!auth()->user()->isSuperAdmin() || current_tenant_id() !== null) {
            $query->where('tenant_id', $tenantId);
        }

        if ($isEmployeesView) {
            $query->whereHas('role', fn ($q) => $q->whereIn('name', ['staff', 'manager', 'cashier', 'stock_manager']));
        }

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('role') && !$isEmployeesView) {
            $query->whereHas('role', fn($q) => $q->where('name', $request->role));
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        // Aplicar ordenação
        $sortBy = $request->get('sort', 'name');
        $sortDirection = $request->get('direction', 'asc');
        
        if (in_array($sortBy, ['name', 'email', 'created_at', 'last_login_at'])) {
            $query->orderBy($sortBy, $sortDirection);
        } else {
            $query->orderBy('name', 'asc');
        }

        $users = $query->paginate(15)->withQueryString();

        $baseStatQuery = User::query();
        if (!auth()->user()->isSuperAdmin() || current_tenant_id() !== null) {
            $baseStatQuery->where('tenant_id', $tenantId);
        }

        $stats = [
            'total' => (clone $baseStatQuery)->count(),
            'active' => (clone $baseStatQuery)->where('is_active', true)->count(),
            'admin' => (clone $baseStatQuery)->whereHas('role', fn($q) => $q->where('name', 'admin'))->count(),
            'manager' => (clone $baseStatQuery)->whereHas('role', fn($q) => $q->where('name', 'manager'))->count(),
            'staff' => (clone $baseStatQuery)->whereHas('role', fn($q) => $q->whereIn('name', ['staff', 'cashier', 'stock_manager']))->count(),
            'with_temp_password' => (clone $baseStatQuery)->whereHas('activeTemporaryPasswords')->count(),
        ];

        return view('users.index', compact('users', 'stats', 'isEmployeesView'));
    }

    public function create()
    {
        $roles = $this->assignableRoles();
        $defaultRole = request('role');
        return view('users.create', compact('roles', 'defaultRole'));
    }

    /**
     * Store a newly created user.
     */
    public function store(Request $request)
    {
        $tenant = current_tenant();
        if ($tenant && !app(SubscriptionService::class)->canCreateUser($tenant)) {
            return back()
                ->withInput()
                ->with('error', 'O limite de utilizadores do pacote atual foi atingido. Atualize o plano para adicionar mais colaboradores.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'employee_code' => 'nullable|string|max:50|unique:users,employee_code',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'monthly_salary' => 'nullable|numeric|min:0',
            'hire_date' => 'nullable|date',
            'job_title' => 'nullable|string|max:100',
            'document_number' => 'nullable|string|max:50',
            'role_id' => ['required', $this->assignableRoleRule()],
            'branch_id' => ['nullable', \Illuminate\Validation\Rule::exists('branches', 'id')->where('tenant_id', current_tenant_id() ?? auth()->user()?->tenant_id)],
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $data = $request->only(self::EDITABLE_FIELDS);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('user-photos', 'public');
        }

        $data['password'] = Hash::make($request->password);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['tenant_id'] = current_tenant_id() ?? auth()->user()?->tenant_id;
        $data['branch_id'] = $request->input('branch_id', current_branch_id() ?? auth()->user()?->branch_id);

        $user = User::create($data);

        // Registrar log
        $this->logActivity('create', "Criou novo usuário: {$user->name}", $user);

        return $this->success('users.index', 'Usuário criado com sucesso!');
    }

    public function show(User $user)
    {
        $this->ensureSameTenant($user);
        $user->load(['role', 'activities' => function($query) {
            $query->latest()->limit(5);
        }, 'temporaryPasswords' => function($query) {
            $query->latest()->limit(3);
        }, 'salaryPayments' => function ($query) {
            $query->with(['account', 'payer'])->latest('payment_date')->limit(10);
        }]);

        $financialAccounts = FinancialAccount::operational()
            ->orderBy('sort_order')
            ->get();

        return view('users.show', compact('user', 'financialAccounts'));
    }

    public function edit(User $user)
    {
        $this->ensureCanManage($user);
        $roles = $this->assignableRoles();
        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, User $user)
    {
        $this->ensureCanManage($user);

        $rules = [
            'name' => 'required|string|max:255',
            'employee_code' => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('users', 'employee_code')->ignore($user->id)],
            'email' => ['required', 'email', \Illuminate\Validation\Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable|string|max:20',
            'monthly_salary' => 'nullable|numeric|min:0',
            'hire_date' => 'nullable|date',
            'job_title' => 'nullable|string|max:100',
            'document_number' => 'nullable|string|max:50',
            'role_id' => ['required', $this->assignableRoleRule((int) $user->role_id)],
            'branch_id' => ['nullable', \Illuminate\Validation\Rule::exists('branches', 'id')->where('tenant_id', $user->tenant_id)],
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

        // C11.3: ninguém (excepto o super admin) altera o próprio papel pela gestão de utilizadores.
        if ((int) $user->id === (int) auth()->id() && !auth()->user()->isSuperAdmin()
            && (int) $request->input('role_id') !== (int) $user->role_id) {
            throw \Illuminate\Validation\ValidationException::withMessages(['role_id' => 'Não pode alterar o seu próprio papel.']);
        }

        if ($request->filled('password')) {
            $rules['password'] = 'required|string|min:8|confirmed';
        }

        $request->validate($rules);

        $oldName = $user->name;
        $data = $request->only(self::EDITABLE_FIELDS);
        if (!$request->filled('branch_id')) {
            unset($data['branch_id']);
        }

        if ($request->hasFile('photo')) {
            if ($user->photo_path) {
                Storage::disk('public')->delete($user->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('user-photos', 'public');
        }

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
            
            // Invalidar senhas temporárias quando senha for alterada manualmente
            $user->activeTemporaryPasswords()->update(['is_used' => true]);
        }

        $data['is_active'] = $request->boolean('is_active');

        $user->update($data);

        // Registrar log
        $this->logActivity('update', "Atualizou usuário de '{$oldName}' para '{$user->name}'", $user);

        return $this->success('users.index', 'Usuário atualizado com sucesso!');
    }

    public function storeSalaryPayment(Request $request, User $user, FinancialService $financialService)
    {
        $this->ensureSameTenant($user);
        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'base_amount' => 'required|numeric|min:0',
            'variable_amount' => 'nullable|numeric|min:-1500|max:1500',
            'payment_date' => 'required|date',
            'reference_month' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $baseAmount = (float) $validated['base_amount'];
        $variableAmount = (float) ($validated['variable_amount'] ?? 0);
        $totalAmount = $baseAmount + $variableAmount;

        $description = "Pagamento de salário - {$user->name}";
        if ($variableAmount > 0) {
            $description .= " (Base: " . number_format($baseAmount, 2) . " + Variável: " . number_format($variableAmount, 2) . ")";
        }

        $salaryPayment = $financialService->createSalaryPayment([
            'user_id' => $user->id,
            'financial_account_id' => $validated['financial_account_id'],
            'paid_by' => auth()->id(),
            'amount' => $totalAmount,
            'base_amount' => $baseAmount,
            'variable_amount' => $variableAmount,
            'payment_date' => $validated['payment_date'],
            'reference_month' => $validated['reference_month'] ?? null,
            'description' => $description,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->logActivity('salary_payment', "Registrou pagamento salarial para {$user->name} (MT " . number_format($totalAmount, 2) . ")", $user);

        return redirect()->route('users.show', $user)->with('success', 'Pagamento salarial registrado com sucesso.');
    }

    /**
     * Upload signed receipt for a salary payment.
     */
    public function uploadSalaryReceipt(Request $request, User $user, SalaryPayment $payment)
    {
        $this->ensureSameTenant($user);
        $request->validate([
            'signed_receipt' => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
        ]);

        // Remover recibo anterior se existir
        if ($payment->signed_receipt_path) {
            Storage::disk('public')->delete($payment->signed_receipt_path);
        }

        $path = $request->file('signed_receipt')->store('salary-receipts/' . $user->id, 'public');
        $payment->update(['signed_receipt_path' => $path]);

        $this->logActivity('receipt_upload', "Carregou recibo assinado do pagamento salarial #{$payment->id} de {$user->name}", $user);

        return redirect()->route('users.show', $user)->with('success', 'Recibo assinado carregado com sucesso.');
    }

    /**
     * Generate printable salary receipt.
     */
    public function salaryReceipt(User $user, SalaryPayment $payment)
    {
        $this->ensureSameTenant($user);
        $pdf = Pdf::loadView('users.salary-receipt', compact('user', 'payment'));
        
        $filename = 'recibo-salario-' . $user->id . '-' . ($payment->reference_month ? $payment->reference_month->format('m-Y') : $payment->payment_date->format('m-Y')) . '.pdf';
        
        return $pdf->stream($filename);
    }

    public function payroll(Request $request)
    {
        $referenceMonth = Carbon::parse($request->input('reference_month', now()->startOfMonth()->format('Y-m-d')))
            ->startOfMonth();

        $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;

        $employeesQuery = User::with(['role'])
            ->whereHas('role', fn ($query) => $query->whereIn('name', ['staff', 'cashier', 'stock_manager', 'manager']))
            ->where('is_active', true)
            ->orderBy('name');

        if (!auth()->user()->isSuperAdmin() || current_tenant_id() !== null) {
            $employeesQuery->where('tenant_id', $tenantId);
        }

        $employees = $employeesQuery->get();

        $paymentsByUser = SalaryPayment::whereMonth('reference_month', $referenceMonth->month)
            ->whereYear('reference_month', $referenceMonth->year)
            ->get()
            ->groupBy('user_id');

        $payrollRows = $employees->map(function (User $employee) use ($paymentsByUser, $referenceMonth) {
            $baseSalary = (float) ($employee->monthly_salary ?? 0);
            $payments = $paymentsByUser->get($employee->id, collect());
            $paidAmount = (float) $payments->sum('amount');
            $balance = $baseSalary - $paidAmount;

            return [
                'employee' => $employee,
                'reference_month' => $referenceMonth,
                'base_salary' => $baseSalary,
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'status' => $baseSalary <= 0
                    ? 'undefined'
                    : ($balance <= 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'pending')),
                'payments' => $payments, // Adicionado os pagamentos para mostrar recibos
            ];
        });

        $summary = [
            'employees' => $payrollRows->count(),
            'base_total' => (float) $payrollRows->sum('base_salary'),
            'paid_total' => (float) $payrollRows->sum('paid_amount'),
            'balance_total' => (float) $payrollRows->sum('balance'),
        ];

        $financialAccounts = FinancialAccount::operational()->orderBy('sort_order')->get();

        return view('users.payroll', compact('referenceMonth', 'payrollRows', 'summary', 'financialAccounts'));
    }

    /**
     * Remove the specified user.
     */
    public function destroy(User $user)
    {
        $this->ensureCanManage($user);
        $this->authorize('canDelete', $user);

        $userName = $user->name;

        if ($user->photo_path) {
            Storage::disk('public')->delete($user->photo_path);
        }

        $user->delete();

        // Registrar log
        $this->logActivity('delete', "Excluiu usuário: {$userName}", $user);

        return $this->success('users.index', 'Usuário excluído com sucesso!');
    }

    /**
     * Toggle user status.
     */
    public function toggleStatus(User $user)
    {
        $this->ensureCanManage($user);
        if (!auth()->user()->canEdit($user)) {
            return response()->json([
                'success' => false,
                'error' => 'Você não tem permissão para alterar o status deste usuário.'
            ], 403);
        }

        $currentStatus = $user->is_active;
        $user->update(['is_active' => !$currentStatus]);

        // Se desativado, invalidar senhas temporárias
        if (!$currentStatus === false) {
            $user->activeTemporaryPasswords()->update(['is_used' => true]);
        }

        // Registrar log
        $this->logActivity('status_change', "Alterou status do usuário '{$user->name}' para " . (!$currentStatus ? 'ativo' : 'inativo'), $user);

        return response()->json([
            'success' => true,
            'message' => "Usuário {$user->name} " . (!$currentStatus ? 'ativado' : 'desativado') . " com sucesso!",
            'new_status' => !$currentStatus
        ]);
    }

    /**
     * Display user activity log / audit trail.
     */
    public function activity(Request $request, ?User $user = null)
    {
        $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;
        $currentUser = auth()->user();

        // Se o usuário passou um ID via rota ou query param
        $selectedUserId = $user?->id ?? $request->query('user_id');

        $isGlobalOwner = $currentUser->isSuperAdmin() && !$tenantId;

        $query = UserActivity::with(['user.role'])
            ->when(!$isGlobalOwner, fn($q) => $q->where('tenant_id', $tenantId));

        // Se for um usuário comum sem permissão de auditoria/gestão, restringe estritamente às suas próprias atividades
        $canAuditAll = $currentUser->isAdmin() || $currentUser->isSuperAdmin() || $currentUser->isManager() || $currentUser->hasPermission('manage_users');

        if (!$canAuditAll) {
            $selectedUserId = $currentUser->id;
        }

        if ($selectedUserId) {
            $targetUser = User::when(!$isGlobalOwner, fn($q) => $q->where('tenant_id', $tenantId))->find($selectedUserId);
            if ($targetUser) {
                if ($targetUser->id !== $currentUser->id && !$currentUser->canView($targetUser)) {
                    return redirect()->route('users.index')->with('error', 'Você não tem permissão para visualizar a atividade deste usuário.');
                }
                $query->where('user_id', $targetUser->id);
                $user = $targetUser;
            }
        } else {
            $user = null; // Visão global de auditoria de todos os utilizadores da empresa
        }

        // Filtro opcional por tipo de ação
        if ($action = $request->query('action')) {
            $query->where('action', $action);
        }

        // Filtro opcional por data
        if ($startDate = $request->query('start_date')) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate = $request->query('end_date')) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $activities = $query->latest()->paginate(25)->withQueryString();

        // Lista de usuários para o dropdown de filtro
        $usersList = $canAuditAll
            ? User::when(!$isGlobalOwner, fn($q) => $q->where('tenant_id', $tenantId))->orderBy('name')->get()
            : collect([$currentUser]);

        // Lista de ações distintas registradas
        $actionsList = UserActivity::when(!$isGlobalOwner, fn($q) => $q->where('tenant_id', $tenantId))
            ->select('action')
            ->distinct()
            ->pluck('action');

        $statsQuery = UserActivity::when(!$isGlobalOwner, fn($q) => $q->where('tenant_id', $tenantId));
        if ($selectedUserId) {
            $statsQuery->where('user_id', $selectedUserId);
        }

        $activityStats = [
            'total'      => $activities->total(),
            'logins'     => (clone $statsQuery)->whereIn('action', ['login', 'logout'])->count(),
            'operations' => (clone $statsQuery)->whereIn('action', ['create', 'financial_transaction_create', 'sale_create'])->count(),
            'updates'    => (clone $statsQuery)->where('action', 'update')->count(),
            'deletes'    => (clone $statsQuery)->where('action', 'delete')->count(),
            'security'   => (clone $statsQuery)->whereIn('action', ['password_reset', 'status_change', 'permission_change'])->count(),
        ];

        return view('users.activity', compact('user', 'activities', 'usersList', 'actionsList', 'activityStats'));
    }
    
    /**
     * Reset user password with temporary password system.
     */
    public function resetPassword(User $user)
    {
        $this->ensureCanManage($user);
        if (!auth()->user()->canEdit($user)) {
            return response()->json([
                'success' => false,
                'error' => 'Você não tem permissão para resetar a senha deste usuário.'
            ], 403);
        }

        try {
            // Gerar senha temporária
            $temporaryPassword = $this->generateSecurePassword();
            
            // S9: registo temporário e nova senha na mesma transacção.
            $tempPassword = \Illuminate\Support\Facades\DB::transaction(function () use ($user, $temporaryPassword) {
                $temp = TemporaryPassword::createForUser($user, $temporaryPassword, 24);
                $user->update(['password' => Hash::make($temporaryPassword)]);

                return $temp;
            });

            // Registrar log
            $this->logActivity('password_reset', "Resetou senha do usuário: {$user->name} (Expira em 24h)", $user);

            return response()->json([
                'success' => true,
                'password' => $temporaryPassword,
                'expires_at' => $tempPassword->expires_at->format('d/m/Y H:i'),
                'message' => 'Senha resetada com sucesso! A senha temporária expira em 24 horas.'
            ]);

        } catch (\Exception $e) {
            $ref = \App\Support\Errors\PublicError::reference($e);

            return response()->json([
                'success' => false,
                'error' => 'Erro interno do servidor ao resetar a senha. (ref: ' . $ref . ')'
            ], 500);
        }
    }

    /**
     * Show temporary passwords for a user.
     */
    public function temporaryPasswords(User $user)
    {
        $this->ensureCanManage($user);
        if (!auth()->user()->canView($user)) {
            return $this->error('users.index', 'Você não tem permissão para visualizar as senhas temporárias deste usuário.');
        }

        $temporaryPasswords = $user->temporaryPasswords()->with('createdBy')->paginate(10);

        return view('users.temporary-passwords', compact('user', 'temporaryPasswords'));
    }

    /**
     * Invalidate all temporary passwords for a user.
     */
    public function invalidateTemporaryPasswords(User $user)
    {
        $this->ensureCanManage($user);
        if (!auth()->user()->canEdit($user)) {
            return response()->json([
                'success' => false,
                'error' => 'Você não tem permissão para invalidar as senhas temporárias deste usuário.'
            ], 403);
        }

        $count = $user->activeTemporaryPasswords()->count();
        
        $user->activeTemporaryPasswords()->update(['is_used' => true]);

        // Registrar log
        $this->logActivity('password_invalidate', "Invalidou {$count} senha(s) temporária(s) do usuário: {$user->name}", $user);

        return response()->json([
            'success' => true,
            'message' => "Invalidadas {$count} senha(s) temporária(s) com sucesso!"
        ]);
    }

    /**
     * Generate a secure temporary password.
     */
    private function generateSecurePassword(int $length = 12): string
    {
        // C11.6: só random_int (CSPRNG); str_shuffle usa um gerador não criptográfico.
        $sets = ['abcdefghijklmnopqrstuvwxyz', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', '0123456789', '!@#$%&*'];
        $all = implode('', $sets);
        $chars = [];
        foreach ($sets as $set) {
            $chars[] = $set[random_int(0, strlen($set) - 1)];
        }
        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    /**
     * C11.6: revogação administrativa dos tokens de API de um utilizador gerível.
     */
    public function revokeTokens(User $user)
    {
        $this->ensureCanManage($user);
        $count = \App\Support\Auth\ApiTokenPolicy::revokeAll($user, 'revogação administrativa');

        return back()->with('success', $count > 0 ? "{$count} sessão(ões) de API terminada(s)." : 'O utilizador não tinha sessões de API activas.');
    }
}
