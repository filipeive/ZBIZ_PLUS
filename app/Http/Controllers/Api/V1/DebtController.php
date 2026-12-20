<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Debts\RegisterDebtPaymentAction;
use App\Http\Controllers\Api\V1\Concerns\BoundedPagination;
use App\Http\Controllers\Controller;
use App\Models\Debt;
use App\Models\DebtItem;
use App\Models\DebtPayment;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DebtController extends Controller
{
    use BoundedPagination;

    private function tenantId(Request $request): ?int
    {
        return $request->user()?->tenant_id;
    }

    public function index(Request $request): JsonResponse
    {
        $debts = Debt::where('tenant_id', $this->tenantId($request))
            ->with(['customer', 'items', 'payments'])
            ->orderBy('created_at', 'desc')
            ->paginate($this->perPage($request));

        return response()->json($debts);
    }

    public function show(Request $request, Debt $debt): JsonResponse
    {
        abort_unless((int) $debt->tenant_id === (int) $this->tenantId($request), 404);
        return response()->json(['data' => $debt->load(['customer', 'items', 'payments'])]);
    }

    public function overdueDebts(Request $request): JsonResponse
    {
        $debts = Debt::where('tenant_id', $this->tenantId($request))
            ->where('status', 'overdue')
            ->orWhere(function ($q) use ($request) {
                $q->where('tenant_id', $this->tenantId($request))
                  ->whereIn('status', ['pending', 'partial'])
                  ->where('due_date', '<', now());
            })
            ->with('customer')
            ->get();

        return response()->json(['data' => $debts, 'total' => $debts->count()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_name'   => 'required|string|max:255',
            'customer_id'     => 'nullable|exists:customers,id',
            'total_amount'    => 'required|numeric|min:0',
            'due_date'        => 'nullable|date',
            'notes'           => 'nullable|string',
        ]);

        $data['tenant_id']       = $this->tenantId($request);
        $data['branch_id']       = $request->user()?->branch_id;
        $data['user_id']         = $request->user()?->id;
        $data['remaining_amount']= $data['total_amount'];
        $data['status']          = 'pending';

        $debt = Debt::create($data);

        return response()->json(['message' => 'Dívida registada.', 'data' => $debt], 201);
    }

    public function storeFromSale(Request $request): JsonResponse
    {
        $request->validate(['sale_id' => 'required|exists:sales,id']);
        return response()->json(['message' => 'Dívida criada a partir da venda.'], 201);
    }

    public function update(Request $request, Debt $debt): JsonResponse
    {
        $data = $request->validate([
            'due_date' => 'nullable|date',
            'notes'    => 'nullable|string',
        ]);
        $debt->update($data);
        return response()->json(['message' => 'Dívida atualizada.', 'data' => $debt]);
    }

    /** Meios de pagamento aceites (iguais aos do formulário web). */
    private const PAYMENT_METHODS = 'in:cash,card,transfer,mpesa,emola';

    /**
     * C6.3: o pagamento passa pela mesma acção do web (lock, saldo, razão, idempotência).
     * Antes: sem lock, sem validação do saldo, sem lançamento no razão e com `tenant_id`
     * numa coluna inexistente (o pedido falhava com erro SQL).
     * Chave de idempotência: cabeçalho `Idempotency-Key` ou campo `idempotency_key`.
     */
    public function addPayment(Request $request, Debt $debt, RegisterDebtPaymentAction $action): JsonResponse
    {
        $data = $request->validate([
            'amount'          => 'required|numeric|min:0.01',
            'payment_method'  => 'required|string|' . self::PAYMENT_METHODS,
            'notes'           => 'nullable|string|max:500',
            'idempotency_key' => 'nullable|string|max:100',
        ]);

        $payment = $action->execute(
            debt: $debt,
            data: $data,
            userId: $request->user()?->id,
            idempotencyKey: $request->header('Idempotency-Key') ?? ($data['idempotency_key'] ?? null)
        );

        return response()->json([
            'message'  => $payment->wasReplayed ? 'Pagamento já registado (pedido repetido).' : 'Pagamento registado.',
            'replayed' => $payment->wasReplayed,
            'data'     => $payment,
        ], $payment->wasReplayed ? 200 : 201);
    }

    /**
     * C6.3: liquidar exige o meio de pagamento e regista o pagamento do saldo (com lançamento
     * no razão). Antes a dívida era dada como paga sem pagamento nem recebimento.
     */
    public function markAsPaid(Request $request, Debt $debt, RegisterDebtPaymentAction $action): JsonResponse
    {
        $data = $request->validate([
            'payment_method'  => 'required|string|' . self::PAYMENT_METHODS,
            'idempotency_key' => 'nullable|string|max:100',
        ]);

        $payment = $action->execute(
            debt: $debt,
            data: $data + ['notes' => 'Pagamento final - quitação completa'],
            userId: $request->user()?->id,
            idempotencyKey: $request->header('Idempotency-Key') ?? ($data['idempotency_key'] ?? null),
            settleRemaining: true
        );

        return response()->json([
            'message'  => $payment->wasReplayed ? 'Dívida já liquidada por este pedido.' : 'Dívida marcada como paga.',
            'replayed' => $payment->wasReplayed,
            'data'     => $payment,
        ]);
    }

    public function cancel(Request $request, Debt $debt): JsonResponse
    {
        // C6.4: as mesmas regras da web (só activas/parcialmente pagas; devolve o stock das
        // dívidas de produtos). Antes cancelava qualquer dívida, incluindo pagas.
        $status = app(\App\Actions\Debts\CancelDebtAction::class)->execute($debt, $request->user()?->id);

        return response()->json([
            'message'  => $status === 'cancelled' ? 'Dívida cancelada.' : 'A dívida já estava cancelada.',
            'replayed' => $status !== 'cancelled',
        ]);
    }

    public function destroy(Debt $debt): JsonResponse
    {
        // C6.4: as mesmas regras da web. Eliminar uma dívida com pagamentos deixava recebimentos
        // no razão sem documento; eliminar uma dívida activa apagava um valor a receber.
        if ($debt->payments()->exists()) {
            throw ValidationException::withMessages(['debt' => 'Não é possível eliminar uma dívida com pagamentos registados.']);
        }
        if ($debt->status !== 'cancelled') {
            throw ValidationException::withMessages(['debt' => 'Apenas dívidas canceladas podem ser eliminadas.']);
        }

        DB::transaction(function () use ($debt) {
            DebtItem::where('debt_id', $debt->id)->delete();
            $debt->delete();
        });

        return response()->json(['message' => 'Dívida eliminada.']);
    }

    public function searchCustomers(Request $request, string $term): JsonResponse
    {
        $customers = Customer::where('tenant_id', $this->tenantId($request))
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('phone', 'like', "%{$term}%");
            })
            ->limit(10)
            ->get();

        return response()->json(['data' => $customers]);
    }

    public function searchEmployees(Request $request, string $term): JsonResponse
    {
        $employees = User::where('tenant_id', $this->tenantId($request))
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('email', 'like', "%{$term}%");
            })
            ->limit(10)
            ->get(['id', 'name', 'email', 'role_id', 'job_title']);

        return response()->json(['data' => $employees]);
    }
}
