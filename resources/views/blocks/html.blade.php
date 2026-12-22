{{--
    Sección HTML de diseñadores (ADR-0015). La base guarda el código sin limpiar: nunca imprimir
    $data['html'] directamente, siempre pasar por SectionCode.
--}}
@php
    $sectionId ??= 's1';
    $code = \App\Support\SectionCode::parse($data['html'] ?? null, $sectionId);
    $runsJs = $code->js !== '' && config('sections.js_enabled') && ! ($data['js_off'] ?? false);
@endphp
<div data-section="{{ $sectionId }}">
@if ($code->css !== '')
<style>{!! $code->css !!}</style>
@endif
{!! $code->html !!}
@if ($runsJs)
@foreach ($code->libraryUrls() as $url)
@if (! $__env->hasRenderedOnce($url))
@php($__env->markAsRenderedOnce($url))
<script src="{{ $url }}"></script>
@endif
@endforeach
<script>{!! $code->runnableJs() !!}</script>
@endif
</div>
