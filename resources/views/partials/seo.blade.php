{{-- SEO de una página del CMS (ADR-0006). Los textos salen de Page; el JSON-LD, de StructuredData. --}}
@php
    $description = $page->metaDescription();
    $image = $page->socialImageUrl();
@endphp
@if ($description)
    <meta name="description" content="{{ $description }}">
@endif
<link rel="canonical" href="{{ $page->canonicalUrl() }}">

<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('site.name') }}">
<meta property="og:locale" content="en_US">
<meta property="og:title" content="{{ $page->documentTitle() }}">
<meta property="og:url" content="{{ $page->canonicalUrl() }}">
@if ($description)
    <meta property="og:description" content="{{ $description }}">
@endif
@if ($image)
    <meta property="og:image" content="{{ $image }}">
@endif
{{-- X usa las etiquetas og:* para título, texto e imagen. --}}
<meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">

<script type="application/ld+json">{!! \App\Support\StructuredData::toJson($page) !!}</script>
