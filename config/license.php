<?php

return [
    'issuer' => env('LICENSE_ISSUER', 'zbiz-plus-owner'),
    'signing_key' => env('LICENSE_SIGNING_KEY', env('APP_KEY')),
    'clock_skew_minutes' => (int) env('LICENSE_CLOCK_SKEW_MINUTES', 10),

    // C11 §7: assinatura ECDSA P-256 dos metadados de licença do ingest (ver LicenseMetaSignature).
    'meta_signing' => [
        'kid' => env('LICENSE_META_KID'),                     // só na nuvem
        'private_key' => env('LICENSE_META_PRIVATE_KEY'),     // só na nuvem (PEM em base64)
        'public_keys' => env('LICENSE_META_PUBLIC_KEYS', ''), // instalações: "kid:pem_base64,kid2:..."
        'max_age_hours' => (int) env('LICENSE_META_MAX_AGE_HOURS', 72),
    ],
];
