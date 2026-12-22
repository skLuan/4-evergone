{{--
    Imagen de la biblioteca de medios (ADR-0012).
    <x-media :id="$data['media_id']" />  ·  :eager="true" para la imagen principal (LCP).
--}}
@props(['id' => null, 'eager' => false, 'sizes' => '(min-width: 768px) 50vw, 100vw', 'width' => 1024])
@php
    $media = filled($id) ? \App\Models\Media::find($id) : null;
@endphp
@if ($media)
    <img
        src="{{ $media->src($width) }}"
        @if ($media->srcset()) srcset="{{ $media->srcset() }}" sizes="{{ $sizes }}" @endif
        alt="{{ $media->alt }}"
        @if ($media->width) width="{{ $media->width }}" height="{{ $media->height }}" @endif
        @if ($eager) loading="eager" fetchpriority="high" @else loading="lazy" @endif
        decoding="async"
        {{ $attributes->merge(['class' => 'fe-media']) }}
    >
@endif
