{{--
    Imprime el código de una sección (ADR-0015). Recibe $code (SectionCode), $sectionId y $data.
    La base guarda el código sin limpiar: nunca imprimir $data['html'] directamente.
--}}
@php($runsJs = $code->js !== '' && config('sections.js_enabled') && ! ($data['js_off'] ?? false))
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
