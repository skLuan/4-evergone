{{-- Documento de una sola sección para el iframe del editor (ADR-0019). --}}
<!DOCTYPE html>
<html lang="en" class="js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Section preview</title>
    @include('partials.preview-assets')
    <script>
        (function () {
            var send = function (message) { parent.postMessage(message, '*'); };
            addEventListener('error', function (event) {
                // La línea 1 del script impreso es la función que lo envuelve.
                if (event.message) send({ type: 'section-error', message: event.message });
            });
            addEventListener('unhandledrejection', function (event) {
                send({ type: 'section-error', message: String(event.reason) });
            });
            addEventListener('click', function (event) {
                var link = event.target.closest && event.target.closest('a[href]');
                if (link && link.getAttribute('href').charAt(0) !== '#') event.preventDefault();
            });
            addEventListener('DOMContentLoaded', function () {
                new ResizeObserver(function () {
                    send({ type: 'section-height', height: document.body.scrollHeight });
                }).observe(document.body);
            });
        })();
    </script>
</head>
<body>
    {!! $content !!}
</body>
</html>
