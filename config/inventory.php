<?php

return [
    // S9 (P4): permitir que vendas e saídas deixem o stock negativo (por omissão, não).
    // Por empresa: tenants.settings.allow_negative_stock = true.
    'allow_negative_stock' => (bool) env('INVENTORY_ALLOW_NEGATIVE_STOCK', false),
];
