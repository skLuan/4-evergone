<?php

/*
|--------------------------------------------------------------------------
| Datos globales del sitio (tema)
|--------------------------------------------------------------------------
| Header, footer y schema leen de aquí. No son editables desde el admin a
| propósito (ADR-0002). Fuente: docs/migration/production-inventory.md
*/

return [

    'name' => '4-Evergone',
    'tagline' => 'HOA Lawn & Pest Experts',

    // Teléfono oficial: debe ser el mismo en todo el sitio.
    'phone' => [
        'display' => '(954) 514-7295',
        'href' => 'tel:+19545147295',
        'e164' => '+19545147295',
    ],

    'email' => 'info@4-evergone.com',

    'address' => [
        'street' => '2255 Glades Rd Ste 324A',
        'city' => 'Boca Raton',
        'region' => 'FL',
        'postal_code' => '33431',
        'country' => 'US',
    ],

    // TODO(cliente): confirmar el horario del sábado (producción muestra versiones distintas).
    'hours' => [
        ['days' => 'Monday – Friday', 'schema_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'open' => '08:00', 'close' => '18:00', 'label' => '8am – 6pm'],
        ['days' => 'Saturday', 'schema_days' => ['Saturday'], 'open' => '08:00', 'close' => '14:00', 'label' => '8am – 2pm'],
    ],

    'license' => 'JB358897',

    'service_area' => 'West Palm Beach & Palm Beach County',

    'social' => [
        'facebook' => 'https://www.facebook.com/profile.php?id=100089689880858',
        'instagram' => 'https://www.instagram.com/4evergonellc',
        'linkedin' => 'https://www.linkedin.com/company/4-evergone-llc',
    ],

    'nav' => [
        ['label' => 'HOA', 'url' => '/hoas-and-community'],
        ['label' => 'Services', 'children' => [
            ['label' => 'Lawn Service', 'url' => '/lawn-service'],
            ['label' => 'Fertilization', 'url' => '/fertilization'],
            ['label' => 'Pest Control', 'url' => '/pest-control'],
        ]],
        ['label' => 'Join the team', 'url' => '/join-team'],
        ['label' => 'Contact Us', 'url' => '/contact'],
    ],

    'footer' => [
        'Services' => [
            ['label' => 'HOAs', 'url' => '/hoas-and-community'],
            ['label' => 'Lawn Service', 'url' => '/lawn-service'],
            ['label' => 'Fertilization', 'url' => '/fertilization'],
            ['label' => 'Pest Control', 'url' => '/pest-control'],
        ],
        'Company' => [
            ['label' => 'About', 'url' => '/about'],
            ['label' => 'Join the team', 'url' => '/join-team'],
            ['label' => 'Contact Us', 'url' => '/contact'],
        ],
        'Legal' => [
            ['label' => 'Privacy Policy', 'url' => '/privacy-policy'],
            ['label' => 'Terms & Conditions', 'url' => '/terms-conditions'],
        ],
    ],

    // Solo se cargan en producción. Si hay GTM, GA4 se configura dentro de GTM.
    'analytics' => [
        'ga4' => env('GA4_MEASUREMENT_ID'),
        'gtm' => env('GTM_CONTAINER_ID'),
    ],

    // Caché del HTML público (App\Support\PageCache). Apagada en local para ver los cambios de Blade.
    'page_cache' => env('PAGE_CACHE', env('APP_ENV', 'production') !== 'local'),

    // Usuario admin inicial que crea DatabaseSeeder (cámbialo en cada entorno).
    'bootstrap_admin' => [
        'name' => env('ADMIN_NAME', 'The Lamb'),
        'email' => env('ADMIN_EMAIL', 'admin@thelamb.test'),
        'password' => env('ADMIN_PASSWORD', 'change-me'),
    ],

    // TODO(WP-09): reemplazar por el texto exacto de producción (export de Squarespace).
    'sms_notice' => 'By providing your phone number you agree to receive messages from 4-Evergone. Message and data rates may apply. Reply STOP to opt out or HELP for help.',

];
