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
     * @throws ValidationException quando o preço difere sem `override_price`.
     */
    public function resolveUnitPrice(Product $product, mixed $requested, ?User $user, string $field): array
    {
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
