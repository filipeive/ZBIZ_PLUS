<?php

return [
    'issuer' => env('LICENSE_ISSUER', 'zbiz-plus-owner'),
    'signing_key' => env('LICENSE_SIGNING_KEY', env('APP_KEY')),
    'clock_skew_minutes' => (int) env('LICENSE_CLOCK_SKEW_MINUTES', 10),

    // C11 §7: assinatura ECDSA P-256 dos metadados de licença do ingest (ver LicenseMetaSignature).
    'meta_signing' => [
        'kid' => env('LICENSE_META_KID'),                     // só na nuvem
        'private_key' => env('LICENSE_META_PRIVATE_KEY'),     // só na nuvem (PEM em base64)
        // Instalações: "kid:pem_base64,kid2:...". Por omissão, a chave pública da nuvem zbizplus.online
        // (C11 §9, gerada no servidor; a privada nunca saiu de lá). Acrescentar novas chaves na rotação.
        'public_keys' => env('LICENSE_META_PUBLIC_KEYS', 'lm-20261220-138e15:LS0tLS1CRUdJTiBQVUJMSUMgS0VZLS0tLS0KTUZrd0V3WUhLb1pJemowQ0FRWUlLb1pJemowREFRY0RRZ0FFblhIbXVLT1Y0MmVlTXZPVUlQOGgzMEhHZmppWQpvTmVwcENjUHE1SE53dUk5NWtiTHRyTklINFJYd2JuNzU1NEpqc29ZRVZVSm9jK0QzbG1MMnpLRURBPT0KLS0tLS1FTkQgUFVCTElDIEtFWS0tLS0tCg=='),
        'max_age_hours' => (int) env('LICENSE_META_MAX_AGE_HOURS', 72),
    ],
];
