<?php

namespace App\Services\Sales;

use App\Models\Product;
use App\Models\SaleAdjustmentAudit;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Autoridade de preços e descontos em vendas (Workstream C1/C2).
 *
 * - O preço autorizado é o preço efectivo do produto (com promoção válida).
 * - Um preço diferente só é aceite com a permissão `override_price`.
 * - Descontos exigem a permissão `apply_discount` e, nos canais POS, que o tenant
 *   não tenha desactivado descontos (`settings.allow_discount = '0'`).
 * - Nenhum desconto pode exceder o valor da linha ou o subtotal aplicável.
 *
 * Aritmética monetária em bcmath com 2 casas decimais (arredondamento half-up),
 * igual à precisão das colunas decimal(…, 2).
 */
class SalePricingService
{
    public const SCALE = 2;

    // ---------------------------------------------------------------
    // Aritmética decimal
    // ---------------------------------------------------------------

    /** Normaliza um valor monetário para string com 2 casas (half-up). */
    public static function money(mixed $value): string
    {
        return self::round(self::toDecimalString($value), self::SCALE);
    }

    /** Normaliza uma quantidade para string com 3 casas (half-up). */
    public static function quantity(mixed $value): string
    {
        return self::round(self::toDecimalString($value), 3);
    }

    public static function add(string $a, string $b): string
    {
        return bcadd($a, $b, self::SCALE);
    }

    public static function sub(string $a, string $b): string
    {
        return bcsub($a, $b, self::SCALE);
    }

    /** Valor bruto de uma linha: preço × quantidade, arredondado a 2 casas. */
    public static function lineGross(string $unitPrice, string $quantity): string
    {
        return self::round(bcmul($unitPrice, $quantity, 6), self::SCALE);
    }

    public static function compare(string $a, string $b): int
    {
        return bccomp($a, $b, self::SCALE);
    }

    /** Percentagem de uma base: base × percentagem / 100, arredondado a 2 casas. */
    public static function percentage(string $base, mixed $percent): string
    {
        return self::round(bcdiv(bcmul($base, self::toDecimalString($percent), 10), '100', 10), self::SCALE);
    }

    /** Que percentagem `part` representa de `base` (2 casas); null se a base for zero. */
    public static function ratioPercent(string $part, string $base): ?string
    {
        if (bccomp($base, '0', self::SCALE) === 0) {
            return null;
        }

        return self::round(bcdiv(bcmul($part, '100', 10), $base, 10), self::SCALE);
    }

    /** Divide um valor por uma quantidade (ex.: preço unitário a partir do total), 2 casas. */
    public static function divide(string $amount, string $divisor): string
    {
        if (bccomp($divisor, '0', 6) === 0) {
            return self::money($amount);
        }

        return self::round(bcdiv($amount, $divisor, 10), self::SCALE);
    }

    /**
     * Distribui `amount` pelas linhas na proporção de `weights`, em cêntimos inteiros
     * (método do maior resto). A soma das partes é exactamente `amount` e nenhuma parte
     * excede o respectivo peso quando `amount` ≤ soma dos pesos.
     *
     * @param  array<int|string, string>  $weights  valores monetários ≥ 0
     * @return array<int|string, string>
     */
    public static function allocate(string $amount, array $weights): array
    {
        $amount = self::money($amount);
        $total = '0.00';
        foreach ($weights as $weight) {
            $total = self::add($total, self::money($weight));
        }

        $shares = array_map(fn () => '0.00', $weights);

        if (bccomp($amount, '0', 2) <= 0 || bccomp($total, '0', 2) <= 0) {
            return $shares;
        }

        if (bccomp($amount, $total, 2) > 0) {
            throw new \DomainException("Não é possível distribuir {$amount} por linhas que somam {$total}.");
        }

        $amountCents = bcmul($amount, '100', 0);
        $totalCents = bcmul($total, '100', 0);
        $allocated = '0';
        $remainders = [];

        foreach ($weights as $key => $weight) {
            $weightCents = bcmul(self::money($weight), '100', 0);
            $exact = bcdiv(bcmul($amountCents, $weightCents, 0), $totalCents, 10);
            $floor = bcadd($exact, '0', 0); // truncar (valores positivos)
            $shares[$key] = $floor;
            $allocated = bcadd($allocated, $floor, 0);
            $remainders[$key] = bcsub($exact, $floor, 10);
        }

        // Cêntimos residuais para os maiores restos (empate: ordem original).
        $left = (int) bcsub($amountCents, $allocated, 0);
        $order = array_keys($remainders);
        usort($order, function ($a, $b) use ($remainders, $order) {
            $cmp = bccomp($remainders[$b], $remainders[$a], 10);

            return $cmp !== 0 ? $cmp : array_search($a, $order, true) <=> array_search($b, $order, true);
        });

        foreach ($order as $key) {
            if ($left <= 0) {
                break;
            }
            if (bccomp($remainders[$key], '0', 10) > 0) {
                $shares[$key] = bcadd($shares[$key], '1', 0);
                $left--;
            }
        }

        return array_map(fn ($cents) => bcdiv($cents, '100', 2), $shares);
    }

    protected static function toDecimalString(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return sprintf('%.8F', $value);
        }

        $string = trim((string) $value);

        if (!is_numeric($string)) {
            throw new \InvalidArgumentException('Valor numérico inválido.');
        }

        // Notação científica ou similar: normalizar via float com precisão suficiente.
        if (stripos($string, 'e') !== false) {
            return sprintf('%.8F', (float) $string);
        }

        return $string;
    }

    protected static function round(string $value, int $scale): string
    {
        $half = '0.'.str_repeat('0', $scale).'5';
        $adjusted = bccomp($value, '0', $scale + 6) < 0
            ? bcsub($value, $half, $scale + 6)
            : bcadd($value, $half, $scale + 6);

        $result = bcadd($adjusted, '0', $scale);

        // Evitar "-0.00".
        return bccomp($result, '0', $scale) === 0 ? bcadd('0', '0', $scale) : $result;
    }

    // ---------------------------------------------------------------
    // Preço autorizado
    // ---------------------------------------------------------------

    /** Preço unitário autorizado pelo servidor (promoção válida incluída). */
    public function authorizedUnitPrice(Product $product): string
    {
        return self::money($product->effective_price);
    }

    /**
     * Resolve o preço unitário de uma linha.
     *
     * @return array{price: string, authorized: string, overridden: bool}
     *
     * @throws ValidationException quando o preço difere sem `override_price`, ou sem motivo.
     */
    public function resolveUnitPrice(
        Product $product,
        mixed $requested,
        ?User $user,
        string $field,
        ?string $reason = null,
        ?string $reasonField = null
    ): array {
        $authorized = $this->authorizedUnitPrice($product);

        if ($requested === null || $requested === '') {
            return ['price' => $authorized, 'authorized' => $authorized, 'overridden' => false];
        }

        $price = self::money($requested);

        if (self::compare($price, '0') < 0) {
            throw ValidationException::withMessages([$field => 'O preço unitário não pode ser negativo.']);
        }

        if (self::compare($price, $authorized) === 0) {
            return ['price' => $authorized, 'authorized' => $authorized, 'overridden' => false];
        }

        if (!$this->canOverridePrice($user)) {
            throw ValidationException::withMessages([
                $field => "O preço de «{$product->name}» ({$price} MT) não corresponde ao preço autorizado "
                    ."({$authorized} MT). Actualize o carrinho ou peça a um utilizador autorizado para alterar o preço.",
            ]);
        }

        // Motivo obrigatório sempre que o preço autorizado é alterado (decisão 2026-12-19).
        if (trim((string) $reason) === '') {
            throw ValidationException::withMessages([
                ($reasonField ?? $field) => "Indique o motivo da alteração do preço de «{$product->name}» "
                    ."({$authorized} MT → {$price} MT).",
            ]);
        }

        return ['price' => $price, 'authorized' => $authorized, 'overridden' => true];
    }

    public function canOverridePrice(?User $user): bool
    {
        return $user !== null && $user->hasPermission('override_price');
    }

    // ---------------------------------------------------------------
    // Descontos
    // ---------------------------------------------------------------

    public function canApplyDiscount(?User $user): bool
    {
        return $user !== null && $user->hasPermission('apply_discount');
    }

    /** Descontos activos para o tenant (definição "Permitir Descontos e Abatimentos no POS"). */
    public function tenantAllowsDiscount(?Tenant $tenant): bool
    {
        return (string) ($tenant?->settings['allow_discount'] ?? '1') !== '0';
    }

    /**
     * @throws ValidationException
     */
    public function assertCanDiscount(?User $user, ?Tenant $tenant, bool $enforceTenantSwitch, string $field): void
    {
        if ($enforceTenantSwitch && !$this->tenantAllowsDiscount($tenant)) {
            throw ValidationException::withMessages([$field => 'Os descontos estão desactivados nas definições desta empresa.']);
        }

        if (!$this->canApplyDiscount($user)) {
            throw ValidationException::withMessages([$field => 'Não tem permissão para aplicar descontos (apply_discount).']);
        }
    }

    /**
     * @throws ValidationException quando o desconto é negativo ou excede o valor da linha.
     */
    public function assertLineDiscount(string $lineGross, string $discount, string $field): void
    {
        if (self::compare($discount, '0') < 0) {
            throw ValidationException::withMessages([$field => 'O desconto não pode ser negativo.']);
        }

        if (self::compare($discount, $lineGross) > 0) {
            throw ValidationException::withMessages([
                $field => "O desconto da linha ({$discount} MT) excede o valor da linha ({$lineGross} MT).",
            ]);
        }
    }

    /**
     * @throws ValidationException quando o desconto é negativo ou excede o subtotal.
     */
    public function assertSaleDiscount(string $subtotal, string $discount, string $field): void
    {
        if (self::compare($discount, '0') < 0) {
            throw ValidationException::withMessages([$field => 'O desconto não pode ser negativo.']);
        }

        if (self::compare($discount, $subtotal) > 0) {
            throw ValidationException::withMessages([
                $field => "O desconto ({$discount} MT) excede o subtotal da venda ({$subtotal} MT).",
            ]);
        }
    }

    // ---------------------------------------------------------------
    // Auditoria
    // ---------------------------------------------------------------

    public function audit(array $attributes): SaleAdjustmentAudit
    {
        return SaleAdjustmentAudit::withoutGlobalScopes()->create($attributes);
    }
}
