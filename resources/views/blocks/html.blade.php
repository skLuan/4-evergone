{{-- HTML de diseñadores (ADR-0003). TODO(WP-03): pasar por App\Support\HtmlSanitizer antes de imprimir. --}}
{!! $data['html'] ?? '' !!}
