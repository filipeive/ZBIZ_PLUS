@php
    $schemaData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => ['Organization', 'LocalBusiness'],
                '@id' => 'https://zbizplus.online/#organization',
                'name' => 'FDS MULTISERVICES - Soluções de Negócios, Lda',
                'alternateName' => 'FDS Multiservices',
                'legalName' => 'FDS MULTISERVICES - Soluções de Negócios, Lda',
                'url' => 'https://zbizplus.online',
                'logo' => asset('favicon.png'),
                'image' => asset('favicon.png'),
                'description' => 'Prestação de Serviços de Informática (desenvolvimento de sistemas web e software de gestão comercial), Gráfica e Reprografia em Moçambique. Desenvolvedora oficial do sistema ZBizPlus.',
                'telephone' => '+258 86 21 34 230',
                'email' => 'support@zbizplus.online',
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => 'Av. Eduardo Mondlane, ao lado da Bana Shop',
                    'addressLocality' => 'Quelimane',
                    'addressRegion' => 'Zambézia',
                    'addressCountry' => 'MZ',
                ],
                'areaServed' => [
                    '@type' => 'Country',
                    'name' => 'Moçambique',
                ],
                'contactPoint' => [
                    [
                        '@type' => 'ContactPoint',
                        'telephone' => '+258 86 21 34 230',
                        'email' => 'support@zbizplus.online',
                        'contactType' => 'customer support',
                        'areaServed' => 'MZ',
                        'availableLanguage' => ['Portuguese'],
                    ],
                    [
                        '@type' => 'ContactPoint',
                        'telephone' => '+258 86 21 34 230',
                        'email' => 'fdsmultiservices@gmail.com',
                        'contactType' => 'sales',
                        'areaServed' => 'MZ',
                        'availableLanguage' => ['Portuguese'],
                    ],
                ],
                'openingHoursSpecification' => [
                    [
                        '@type' => 'OpeningHoursSpecification',
                        'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                        'opens' => '07:30',
                        'closes' => '17:30',
                    ],
                    [
                        '@type' => 'OpeningHoursSpecification',
                        'dayOfWeek' => ['Saturday'],
                        'opens' => '08:00',
                        'closes' => '13:00',
                    ],
                ],
                'sameAs' => [
                    'https://zbizplus.online',
                ],
            ],
            [
                '@type' => 'SoftwareApplication',
                '@id' => 'https://zbizplus.online/#software',
                'name' => 'ZBizPlus (ZBIZ+)',
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'Web, Windows, Linux, Android, iOS',
                'url' => 'https://zbizplus.online',
                'inLanguage' => 'pt-MZ',
                'publisher' => [
                    '@id' => 'https://zbizplus.online/#organization',
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($schemaData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
