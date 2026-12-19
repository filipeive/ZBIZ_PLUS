<?php

use App\Models\Branch;
use App\Models\Tenant;
use App\Services\Billing\SubscriptionService;
use App\Services\TenantContext;

if (!function_exists('tenant_context')) {
    function tenant_context(): TenantContext
    {
        return app(TenantContext::class);
    }
}

if (!function_exists('current_tenant')) {
    function current_tenant(): ?Tenant
    {
        return tenant_context()->getTenant();
    }
}

if (!function_exists('current_tenant_id')) {
    function current_tenant_id(): ?int
    {
        return tenant_context()->getTenantId();
    }
}

if (!function_exists('current_branch')) {
    function current_branch(): ?Branch
    {
        return tenant_context()->getBranch();
    }
}

if (!function_exists('current_branch_id')) {
    function current_branch_id(): ?int
    {
        return tenant_context()->getBranchId();
    }
}

if (!function_exists('tenant_has_feature')) {
    function tenant_has_feature(string $featureKey, ?Tenant $tenant = null): bool
    {
        if (auth()->user()?->isSuperAdmin()) {
            return true;
        }

        $tenant ??= current_tenant();

        if (!$tenant) {
            return false;
        }

        return app(SubscriptionService::class)->isFeatureAccessible($tenant, $featureKey);
    }
}


if (!function_exists('hex_to_rgba')) {
    function hex_to_rgba(string $hex, float $alpha = 0.15): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (strlen($hex) !== 6) {
            return "rgba(16, 185, 129, {$alpha})";
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        return "rgba({$r}, {$g}, {$b}, {$alpha})";
    }
}

if (!function_exists('tenant_theme')) {
    function tenant_theme(?Tenant $tenant = null): array
    {
        $tenant ??= current_tenant();
        $type = $tenant?->business_type ?? 'retail';
        $settings = $tenant?->settings ?? [];
        $customColor = !empty($settings['primary_color']) ? $settings['primary_color'] : null;
        $logoPath = $settings['logo_path'] ?? null;
        $logoUrl = $logoPath ? asset('storage/' . $logoPath) : null;

        $theme = match ($type) {
            'pharmacy' => [
                'sector_name'   => 'Farmácia & Saúde',
                'catalog_title' => 'Medicamentos & Farmácia',
                'has_services'  => false,
                'has_expiry'    => true,
                'icon'          => 'fa-prescription-bottle-medical',
                'color'         => 'emerald',
                'hex'           => '#10b981',
                'gradient'      => 'from-emerald-600 to-teal-700',
                'glow'          => 'rgba(16, 185, 129, 0.15)',
                'badge'         => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/30',
                'btn'           => 'bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-md shadow-emerald-600/20',
                'text_accent'   => 'text-emerald-600 dark:text-emerald-400',
                'border'        => 'border-emerald-500/40',
                'ring'          => 'focus:ring-emerald-500 focus:border-emerald-500',
            ],
            'restaurant' => [
                'sector_name'   => 'Restaurante & Bar',
                'catalog_title' => 'Cardápio & Refeições',
                'has_services'  => false,
                'has_expiry'    => false,
                'icon'          => 'fa-utensils',
                'color'         => 'orange',
                'hex'           => '#f97316',
                'gradient'      => 'from-orange-600 to-rose-700',
                'glow'          => 'rgba(249, 115, 22, 0.15)',
                'badge'         => 'bg-orange-500/10 text-orange-600 dark:text-orange-400 border-orange-500/30',
                'btn'           => 'bg-orange-600 hover:bg-orange-700 text-white font-bold shadow-md shadow-orange-600/20',
                'text_accent'   => 'text-orange-600 dark:text-orange-400',
                'border'        => 'border-orange-500/40',
                'ring'          => 'focus:ring-orange-500 focus:border-orange-500',
            ],
            'reprography' => [
                'sector_name'   => 'Gráfica & Reprografia',
                'catalog_title' => 'Artigos & Serviços',
                'has_services'  => true,
                'has_expiry'    => false,
                'icon'          => 'fa-print',
                'color'         => 'violet',
                'hex'           => '#8b5cf6',
                'gradient'      => 'from-violet-600 to-purple-700',
                'glow'          => 'rgba(139, 92, 246, 0.15)',
                'badge'         => 'bg-violet-500/10 text-violet-600 dark:text-violet-400 border-violet-500/30',
                'btn'           => 'bg-violet-600 hover:bg-violet-700 text-white font-bold shadow-md shadow-violet-600/20',
                'text_accent'   => 'text-violet-600 dark:text-violet-400',
                'border'        => 'border-violet-500/40',
                'ring'          => 'focus:ring-violet-500 focus:border-violet-500',
            ],
            'services' => [
                'sector_name'   => 'Prestação de Serviços',
                'catalog_title' => 'Catálogo de Serviços',
                'has_services'  => true,
                'has_expiry'    => false,
                'icon'          => 'fa-briefcase',
                'color'         => 'teal',
                'hex'           => '#14b8a6',
                'gradient'      => 'from-teal-600 to-cyan-700',
                'glow'          => 'rgba(20, 184, 166, 0.15)',
                'badge'         => 'bg-teal-500/10 text-teal-600 dark:text-teal-400 border-teal-500/30',
                'btn'           => 'bg-teal-600 hover:bg-teal-700 text-white font-bold shadow-md shadow-teal-600/20',
                'text_accent'   => 'text-teal-600 dark:text-teal-400',
                'border'        => 'border-teal-500/40',
                'ring'          => 'focus:ring-teal-500 focus:border-teal-500',
            ],
            default => [ // retail
                'sector_name'   => 'Retalho & Loja',
                'catalog_title' => 'Artigos & Produtos',
                'has_services'  => false,
                'has_expiry'    => false,
                'icon'          => 'fa-cart-shopping',
                'color'         => 'sky',
                'hex'           => '#0ea5e9',
                'gradient'      => 'from-sky-600 to-indigo-700',
                'glow'          => 'rgba(14, 165, 233, 0.15)',
                'badge'         => 'bg-sky-500/10 text-sky-600 dark:text-sky-400 border-sky-500/30',
                'btn'           => 'bg-sky-600 hover:bg-sky-700 text-white font-bold shadow-md shadow-sky-600/20',
                'text_accent'   => 'text-sky-600 dark:text-sky-400',
                'border'        => 'border-sky-500/40',
                'ring'          => 'focus:ring-sky-500 focus:border-sky-500',
            ],
        };

        if ($customColor) {
            $theme['hex'] = $customColor;
            $theme['glow'] = hex_to_rgba($customColor, 0.18);
            $theme['gradient'] = 'tenant-gradient';
            $theme['badge'] = 'tenant-badge';
            $theme['btn'] = 'tenant-button';
            $theme['text_accent'] = 'tenant-text';
            $theme['border'] = 'tenant-border';
            $theme['ring'] = 'tenant-ring';
        }

        $theme['logo_url'] = $logoUrl;
        $theme['custom_hex'] = $customColor;

        return $theme;
    }
}

if (!function_exists('brand_color_tokens')) {
    /**
     * Derive the brand design tokens from a single tenant primary colour.
     *
     * Returns RGB triplets ("r g b") for use with Tailwind's `<alpha-value>` syntax:
     *  - primary / primary_hover: fills (buttons, active states)
     *  - on_primary: text/icon colour placed on a primary fill (black or white, whichever passes WCAG AA)
     *  - ink_light / ink_dark: the brand colour adjusted to reach 4.5:1 as text on light / dark surfaces
     *
     * Semantic status colours (success, warning, danger, info) are deliberately NOT derived from
     * the brand, so a tenant colour can never change the meaning of an alert.
     */
    function brand_color_tokens(?string $hex): array
    {
        $hex = is_string($hex) && preg_match('/^#?[0-9a-fA-F]{6}$/', $hex) ? ltrim($hex, '#') : '10b981';
        $rgb = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];

        $luminance = static function (array $c): float {
            $lin = array_map(static function ($v) {
                $v /= 255;
                return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
            }, $c);

            return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
        };
        $contrast = static function (array $a, array $b) use ($luminance): float {
            [$l1, $l2] = [$luminance($a), $luminance($b)];

            return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
        };
        $mix = static fn (array $c, array $with, float $t): array => array_map(
            static fn ($v, $w) => (int) round($v + ($w - $v) * $t), $c, $with
        );
        $adjustUntil = static function (array $c, array $towards, array $surface) use ($mix, $contrast): array {
            for ($t = 0.0; $t <= 1.0; $t += 0.05) {
                $candidate = $mix($c, $towards, $t);
                if ($contrast($candidate, $surface) >= 4.5) {
                    return $candidate;
                }
            }

            return $towards;
        };
        $triplet = static fn (array $c): string => implode(' ', $c);

        $white = [255, 255, 255];
        $ink = [15, 23, 42];        // slate-900
        $darkSurface = [15, 23, 42]; // slate-900 card surface in dark mode

        $onPrimary = $contrast($white, $rgb) >= $contrast($ink, $rgb) ? $white : $ink;

        return [
            'hex'           => '#'.strtolower($hex),
            'primary'       => $triplet($rgb),
            'primary_hover' => $triplet($mix($rgb, [0, 0, 0], 0.12)),
            'on_primary'    => $triplet($onPrimary),
            'ink_light'     => $triplet($adjustUntil($rgb, [0, 0, 0], $white)),
            'ink_dark'      => $triplet($adjustUntil($rgb, $white, $darkSurface)),
        ];
    }
}
