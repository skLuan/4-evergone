{{-- HTML de diseñadores (ADR-0003). Ya se saneó al guardar; se vuelve a sanear aquí por si entró por otra vía (ADR-0011). --}}
{!! app(\App\Support\HtmlSanitizer::class)->sanitize($data['html'] ?? '') !!}
