{{--
    CSS y fuentes para páginas aisladas (sandbox sin allow-same-origin, ADR-0015). Un documento
    aislado no puede cargar fuentes ni módulos de nuestro dominio sin cabeceras CORS: las fuentes
    van dentro de un CSS y app.js como script clásico.
--}}
<link rel="stylesheet" href="{{ route('preview.fonts', ['v' => \App\Http\Controllers\PreviewFontsController::version()], absolute: false) }}">
@vite('resources/css/app.css')
