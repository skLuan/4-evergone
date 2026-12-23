<?php

/*
| Código propio de las secciones HTML (ADR-0015).
*/

return [

    // Apagado de emergencia: en false, ninguna sección imprime su JS. Cómo usarlo: docs/deploy.md.
    'js_enabled' => (bool) env('SECTION_JS_ENABLED', true),

    /*
    | Librerías que una sección puede usar. Se sirven desde nuestro dominio (vite.config.js las copia
    | al build) y solo en las páginas que las usan. `match` reconoce el <script src> que pega la IA;
    | `global` la detecta por uso. El orden importa: los plugins van después de gsap.
    */
    'libraries' => [
        'gsap' => [
            'file' => 'build/vendor/gsap.min.js',
            'match' => '~/gsap(@[\d.]+)?(/dist)?(\.min)?(\.js)?$|/gsap(\.min)?\.js$~i',
            'global' => '~\bgsap\s*\.~',
        ],
        'ScrollTrigger' => [
            'file' => 'build/vendor/ScrollTrigger.min.js',
            'match' => '~/ScrollTrigger(\.min)?\.js$~i',
            'global' => '~\bScrollTrigger\b|\bscrollTrigger\s*:~',
            'requires' => 'gsap',
        ],
    ],

];
