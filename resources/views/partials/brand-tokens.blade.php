{{--
    Brand design tokens for the current tenant (see docs/08-TENANT-BRANDING-AND-THEMES.md).
    Single source for every page shell (app layout, POS). Values are derived server-side from the
    tenant primary colour by brand_color_tokens(); never hard-code brand colours in views.
--}}
@php
    $__brandTheme = $theme ?? tenant_theme();
    $__brand = brand_color_tokens($__brandTheme['hex'] ?? null);
@endphp
<style id="zbiz-brand-tokens">
    :root {
        /* Brand (tenant-defined) */
        --brand-primary-rgb: {{ $__brand['primary'] }};
        --brand-primary-hover-rgb: {{ $__brand['primary_hover'] }};
        --brand-on-primary-rgb: {{ $__brand['on_primary'] }};
        --brand-ink-rgb: {{ $__brand['ink_light'] }};

        /* Legacy aliases kept for .tenant-* classes in legacy-app.css */
        --tenant-primary: {{ $__brand['hex'] }};
        --tenant-primary-glow: {{ hex_to_rgba($__brand['hex'], 0.18) }};
        --tenant-primary-soft: {{ hex_to_rgba($__brand['hex'], 0.10) }};
        --tenant-primary-border: {{ hex_to_rgba($__brand['hex'], 0.35) }};
    }
    html.dark {
        --brand-ink-rgb: {{ $__brand['ink_dark'] }};
    }
</style>
