<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\LicenseKey;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\LicenseService;
use App\Services\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TenantControlCenterController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeOwner();

        $tenants = Tenant::query()
            ->with(['currentSubscription.plan', 'latestLicenseKey'])
            ->withCount(['branches', 'users', 'products'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nuit', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('business_type'), fn ($query) => $query->where('business_type', $request->business_type))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Métricas Executivas SaaS
        $mrr = DB::table('subscriptions')
            ->join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->where('subscriptions.status', 'active')
            ->sum('plans.monthly_price');

        $stats = [
            'total' => Tenant::count(),
            'active' => Tenant::where('status', 'active')->count(),
            'trial' => Tenant::where('status', 'trial')->count(),
            'pending' => Tenant::where('status', 'pending')->count(),
            'suspended' => Tenant::where('status', 'suspended')->count(),
            'offline' => Tenant::where('installation_mode', 'offline')->count(),
            'expiring' => Tenant::whereNotNull('license_expires_at')
                ->whereBetween('license_expires_at', [now(), now()->addDays(30)])
                ->count(),
            'total_users' => User::count(),
            'total_branches' => Branch::count(),
            'total_licenses' => LicenseKey::count(),
            'active_licenses' => LicenseKey::where('status', 'active')->count(),
            'mrr' => (float) $mrr,
            'arr' => (float) ($mrr * 12),
        ];

        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();

        return view('owner.tenants.index', compact('tenants', 'stats', 'plans'));
    }

    public function store(Request $request, LicenseService $licenses): RedirectResponse
    {
        $this->authorizeOwner();

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:30',
            'nuit' => 'nullable|string|max:20',
            'business_type' => 'required|string|in:retail,pharmacy,reprography,restaurant,services,other',
            'plan_id' => 'required|exists:plans,id',
            'installation_mode' => 'required|string|in:cloud,local_online,offline',
            'duration_months' => 'required|integer|in:1,3,6,12,24',
            'admin_name' => 'required|string|max:150',
            'admin_email' => 'required|email|max:150|unique:users,email',
            'admin_password' => 'required|string|min:6',
        ]);

        $slug = Str::slug($validated['name']);
        if (Tenant::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }

        $plan = Plan::findOrFail($validated['plan_id']);
        $expiresAt = now()->addMonths((int) $validated['duration_months']);

        $tenant = DB::transaction(function () use ($validated, $slug, $plan, $expiresAt, $licenses) {
            $tenant = Tenant::create([
                'name' => $validated['name'],
                'slug' => $slug,
                'email' => $validated['email'] ?? $validated['admin_email'],
                'phone' => $validated['phone'] ?? null,
                'nuit' => $validated['nuit'] ?? null,
                'business_type' => $validated['business_type'],
                'status' => 'active',
                'installation_mode' => $validated['installation_mode'],
                'license_status' => 'active',
                'license_expires_at' => $expiresAt,
                'subscription_ends_at' => $expiresAt,
            ]);

            $branch = Branch::create([
                'tenant_id' => $tenant->id,
                'name' => 'Sede Principal',
                'code' => 'SEDE',
                'is_main' => true,
                'is_active' => true,
            ]);

            // 2.4.7: a empresa criada aqui tinha de ter contas financeiras, senão as vendas
            // não lançam no razão. Provisionamento idempotente das contas por omissão.
            app(\App\Services\Financial\TenantFinancialAccountProvisioner::class)->ensureDefaults($tenant, $branch);

            $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

            User::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => Hash::make($validated['admin_password']),
                'role_id' => $adminRole->id,
                'is_active' => true,
            ]);

            Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'current_period_starts_at' => now(),
                'current_period_ends_at' => $expiresAt,
                'payment_method' => 'manual',
                'last_payment_reference' => 'OWNER-CREATION',
            ]);

            $licenses->issue(
                $tenant,
                $plan,
                now(),
                $expiresAt,
                $validated['installation_mode'],
                auth()->user(),
                $tenant->name,
                'Chave inicial emitida na criação manual do tenant'
            );

            return $tenant;
        });

        $latestKey = $tenant->licenseKeys()->latest()->first();

        return redirect()->route('owner.tenants.show', $tenant)
            ->with('success', "Empresa '{$tenant->name}' registada com sucesso!")
            ->with('issued_license_key_code', $latestKey?->key_code);
    }

    public function impersonate(Tenant $tenant): RedirectResponse
    {
        $this->authorizeOwner();

        session([
            'is_support_mode' => true,
            'support_owner_id' => auth()->id(),
            'current_tenant_id' => $tenant->id,
        ]);
        $mainBranch = $tenant->branches()->where('is_main', true)->first() ?? $tenant->branches()->first();
        session(['current_branch_id' => $mainBranch?->id]);

        Log::info('Modo suporte iniciado.', [
            'support_owner_id' => auth()->id(),
            'tenant_id' => $tenant->id,
            'ip' => request()->ip(),
        ]);

        return redirect()->route('dashboard.index')
            ->with('success', "A aceder ao ambiente da empresa: {$tenant->name} (Modo Suporte)");
    }

    public function leaveImpersonate(): RedirectResponse
    {
        $this->authorizeOwner();

        $tenantId = session('current_tenant_id');

        session()->forget(['is_support_mode', 'support_owner_id', 'current_tenant_id', 'current_branch_id']);

        Log::info('Modo suporte terminado.', [
            'support_owner_id' => auth()->id(),
            'tenant_id' => $tenantId,
        ]);

        return redirect()->route('owner.tenants.index')->with('success', 'Saiu do modo suporte.');
    }

    public function certificate(Tenant $tenant, LicenseKey $license): View
    {
        $this->authorizeOwner();
        abort_unless($license->tenant_id === $tenant->id, 404);

        $license->load(['plan', 'tenant', 'issuer']);

        return view('owner.tenants.certificate', compact('tenant', 'license'));
    }

    public function downloadCertificatePdf(Tenant $tenant, LicenseKey $license)
    {
        $this->authorizeOwner();
        abort_unless($license->tenant_id === $tenant->id, 404);

        $license->load(['plan', 'tenant', 'issuer']);

        $pdf = app('dompdf.wrapper');
        $pdf->loadView('owner.tenants.certificate_pdf', compact('tenant', 'license'))
            ->setPaper('a4', 'portrait');

        $cleanTenant = Str::slug($tenant->name);
        $cleanKey = $license->key_code ?? ('LIC-' . $license->id);

        return $pdf->download("Certificado_ZBIZ_{$cleanTenant}_{$cleanKey}.pdf");
    }

    public function simulateExpiration(Tenant $tenant): RedirectResponse
    {
        $this->authorizeOwner();

        $pastDate = now()->subDay();

        $tenant->update([
            'status' => 'active',
            'license_status' => 'expired',
            'license_expires_at' => $pastDate,
            'trial_ends_at' => $pastDate,
            'subscription_ends_at' => $pastDate,
        ]);

        if ($tenant->currentSubscription) {
            $tenant->currentSubscription->update([
                'status' => 'expired',
                'current_period_ends_at' => $pastDate,
                'trial_ends_at' => $pastDate,
            ]);
        }

        return redirect()->route('owner.tenants.show', $tenant)
            ->with('warning', "Expiração simulada com sucesso! A empresa '{$tenant->name}' está agora com a licença/teste expirada (somente-leitura com bloqueio de vendas e gravações).");
    }

    public function suspendTenant(Tenant $tenant): RedirectResponse
    {
        $this->authorizeOwner();

        $tenant->update([
            'status' => 'suspended',
            'license_status' => 'suspended',
        ]);

        if ($tenant->currentSubscription) {
            $tenant->currentSubscription->update([
                'status' => 'suspended',
            ]);
        }

        return redirect()->route('owner.tenants.show', $tenant)
            ->with('warning', "Empresa '{$tenant->name}' suspensa com sucesso! O acesso a todos os módulos operacionais foi bloqueado.");
    }

    public function reactivateTenant(Tenant $tenant): RedirectResponse
    {
        $this->authorizeOwner();

        $futureDate = now()->addYear();

        $tenant->update([
            'status' => 'active',
            'license_status' => 'active',
            'license_expires_at' => $futureDate,
            'subscription_ends_at' => $futureDate,
        ]);

        if ($tenant->currentSubscription) {
            $tenant->currentSubscription->update([
                'status' => 'active',
                'current_period_starts_at' => now(),
                'current_period_ends_at' => $futureDate,
            ]);
        }

        return redirect()->route('owner.tenants.show', $tenant)
            ->with('success', "Empresa '{$tenant->name}' reativada com sucesso por 1 ano!");
    }

    public function show(Request $request, Tenant $tenant): View
    {
        $this->authorizeOwner();

        $showArchived = $request->boolean('show_archived', false);

        $tenant->load([
            'branches',
            'users.role',
            'currentSubscription.plan',
            'licenseKeys' => function ($query) use ($showArchived) {
                if ($showArchived) {
                    $query->withTrashed();
                }
                $query->with('plan')->latest();
            },
        ]);

        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();
        $archivedLicensesCount = \App\Models\LicenseKey::onlyTrashed()->where('tenant_id', $tenant->id)->count();

        return view('owner.tenants.show', compact('tenant', 'plans', 'showArchived', 'archivedLicensesCount'));
    }

    public function update(Request $request, Tenant $tenant, LicenseService $licenses): RedirectResponse
    {
        $this->authorizeOwner();

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:30',
            'nuit' => 'nullable|string|max:20',
            'business_type' => 'required|string|in:retail,pharmacy,reprography,restaurant,services,other',
            'status' => 'required|string|in:pending,trial,active,suspended,cancelled',
            'installation_mode' => 'required|string|in:cloud,local_online,offline',
            'license_expires_at' => 'nullable|date|after_or_equal:2000-01-01|before_or_equal:9999-12-31',
            'plan_id' => 'nullable|exists:plans,id',
        ]);

        $tenant->update([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'nuit' => $validated['nuit'] ?? null,
            'business_type' => $validated['business_type'],
            'status' => $validated['status'],
            'installation_mode' => $validated['installation_mode'],
            'license_status' => $validated['status'] === 'suspended' ? 'suspended' : 'active',
            'license_expires_at' => $validated['license_expires_at'] ?? null,
            'subscription_ends_at' => $validated['license_expires_at'] ?? null,
        ]);

        if (!empty($validated['plan_id'])) {
            $expiresAt = !empty($validated['license_expires_at'])
                ? Carbon::parse($validated['license_expires_at'])
                : null;

            Subscription::updateOrCreate(
                ['tenant_id' => $tenant->id],
                [
                    'plan_id' => $validated['plan_id'],
                    'status' => $validated['status'] === 'trial' ? 'trialing' : ($validated['status'] === 'active' ? 'active' : ($validated['status'] === 'pending' ? 'pending' : 'suspended')),
                    'trial_starts_at' => $validated['status'] === 'trial' ? now() : null,
                    'trial_ends_at' => $validated['status'] === 'trial' ? ($expiresAt ?? now()->addDays(30)) : null,
                    'current_period_starts_at' => $validated['status'] === 'active' ? now() : null,
                    'current_period_ends_at' => $expiresAt,
                    'payment_method' => 'manual',
                    'last_payment_reference' => 'OWNER-PANEL',
                ]
            );
        }

        return redirect()->route('owner.tenants.show', $tenant)->with('success', 'Tenant atualizado com sucesso.');
    }

    public function approveTrial(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorizeOwner();

        $validated = $request->validate([
            'trial_days'    => 'required|integer|min:1|max:365',
            'plan_id'       => 'required|exists:plans,id',
            'temp_password' => 'nullable|string|min:6',
        ], [
            'trial_days.required' => 'Defina o número de dias do período de teste.',
            'trial_days.min'      => 'O período de teste deve ser de pelo menos 1 dia.',
            'plan_id.required'    => 'Selecione o plano aprovado.',
        ]);

        $days = (int) $validated['trial_days'];
        $trialEndsAt = now()->addDays($days);
        $plan = Plan::findOrFail($validated['plan_id']);

        DB::transaction(function () use ($tenant, $plan, $trialEndsAt, $validated) {
            // 1. Atualizar Tenant
            $tenant->update([
                'status'               => 'trial',
                'license_status'       => 'active',
                'trial_ends_at'        => $trialEndsAt,
                'subscription_ends_at' => $trialEndsAt,
                'license_expires_at'   => $trialEndsAt,
            ]);

            // 2. Atualizar ou Criar Subscrição
            Subscription::updateOrCreate(
                ['tenant_id' => $tenant->id],
                [
                    'plan_id'                => $plan->id,
                    'status'                 => 'trialing',
                    'trial_starts_at'        => now(),
                    'trial_ends_at'          => $trialEndsAt,
                    'payment_method'         => 'manual',
                    'last_payment_reference' => 'TRIAL-APPROVAL-' . auth()->id(),
                ]
            );

            // 3. Ativar o primeiro utilizador administrador do Tenant
            $adminUser = $tenant->users()->first();
            if ($adminUser) {
                $userData = ['is_active' => true];
                if (!empty($validated['temp_password'])) {
                    $userData['password'] = Hash::make($validated['temp_password']);
                }
                $adminUser->update($userData);
            }
        });

        // 4. Disparar SMS com link oficial e credenciais para o telemóvel do cliente
        $adminUser = $tenant->users()->first();
        $targetPhone = $adminUser?->phone ?? $tenant->phone;

        if ($targetPhone) {
            SmsService::sendApprovalSms(
                $targetPhone,
                $adminUser?->name ?? 'Gestor',
                $tenant->name,
                $plan->name,
                $days,
                $adminUser?->email ?? $tenant->email ?? '',
                $validated['temp_password'] ?? null
            );
        }

        return redirect()->back()->with(
            'success',
            "Empresa '{$tenant->name}' aprovada com {$days} dias de teste! SMS enviado para {$targetPhone}."
        );
    }

    public function issueLicense(Request $request, Tenant $tenant, LicenseService $licenses): RedirectResponse
    {
        $this->authorizeOwner();

        $validated = $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'mode' => 'required|string|in:cloud,local_online,offline',
            'starts_at' => 'required|date|after_or_equal:2000-01-01|before_or_equal:9999-12-31',
            'expires_at' => 'required|date|after:starts_at|before_or_equal:9999-12-31',
            'issued_to' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:1000',
        ]);

        $plan = Plan::findOrFail($validated['plan_id']);
        $issued = $licenses->issue(
            $tenant,
            $plan,
            $validated['starts_at'],
            $validated['expires_at'],
            $validated['mode'],
            $request->user(),
            $validated['issued_to'] ?? $tenant->name,
            $validated['notes'] ?? null
        );

        // Atualizar status da empresa para ativo após emissão da licença
        $tenant->update([
            'status' => 'active',
            'license_status' => 'active',
            'license_expires_at' => $validated['expires_at'],
            'subscription_ends_at' => $validated['expires_at'],
        ]);

        // Enviar SMS com código de ativação da licença após pagamento
        $adminUser = $tenant->users()->first();
        $targetPhone = $adminUser?->phone ?? $tenant->phone;
        if ($targetPhone) {
            SmsService::sendLicenseSms(
                $targetPhone,
                $adminUser?->name ?? 'Cliente',
                $tenant->name,
                $plan->name,
                $issued['key_code'],
                Carbon::parse($validated['expires_at'])->format('d/m/Y')
            );
        }

        return redirect()
            ->route('owner.tenants.show', $tenant)
            ->with('success', 'Licença emitida com sucesso.')
            ->with('issued_license_key_code', $issued['key_code'])
            ->with('issued_license_token', $issued['token']);
    }

    public function revokeLicense(Tenant $tenant, LicenseKey $license, LicenseService $licenses): RedirectResponse
    {
        $this->authorizeOwner();

        abort_unless($license->tenant_id === $tenant->id, 404);

        $licenses->revoke($license);

        return redirect()->route('owner.tenants.show', $tenant)->with('success', "Licença '{$license->key_code}' revogada com sucesso.");
    }

    public function reactivateLicense(Tenant $tenant, LicenseKey $license, LicenseService $licenses): RedirectResponse
    {
        $this->authorizeOwner();

        abort_unless($license->tenant_id === $tenant->id, 404);

        $licenses->reactivate($license);

        return redirect()->route('owner.tenants.show', $tenant)->with('success', "Licença '{$license->key_code}' reativada com sucesso.");
    }

    public function archiveLicense(Tenant $tenant, LicenseKey $license): RedirectResponse
    {
        $this->authorizeOwner();

        abort_unless($license->tenant_id === $tenant->id, 404);

        $keyCode = $license->key_code;
        $license->delete();

        \App\Models\LicenseAuditLog::log('archived', $tenant, $license, $keyCode, [
            'action_by' => auth()->user()?->email,
        ]);

        return redirect()->route('owner.tenants.show', $tenant)->with('success', "Licença '{$keyCode}' arquivada com sucesso. Foi ocultada da lista ativa mantendo a integridade dos certificados.");
    }

    public function restoreLicense(Tenant $tenant, int $licenseId): RedirectResponse
    {
        $this->authorizeOwner();

        $license = \App\Models\LicenseKey::onlyTrashed()->where('tenant_id', $tenant->id)->findOrFail($licenseId);
        $license->restore();

        \App\Models\LicenseAuditLog::log('restored', $tenant, $license, $license->key_code, [
            'action_by' => auth()->user()?->email,
        ]);

        return redirect()->route('owner.tenants.show', [$tenant, 'show_archived' => 1])->with('success', "Licença '{$license->key_code}' restaurada com sucesso.");
    }

    private function authorizeOwner(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }
}
