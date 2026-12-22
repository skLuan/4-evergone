@props(['page' => null, 'title' => null, 'isPreview' => false])
<!DOCTYPE html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Antes del CSS para que el botón del menú móvil no aparezca y desaparezca (ADR-0010). --}}
    <script>document.documentElement.classList.replace('no-js', 'js')</script>
    <meta name="theme-color" content="#1a4a2e">
    <title>{{ $title ?? $page?->documentTitle() ?? config('site.name') }}</title>
    @if ($page?->meta_description)
        <meta name="description" content="{{ $page->meta_description }}">
    @endif
    @if ($page?->noindex || ! app()->isProduction())
        <meta name="robots" content="noindex, nofollow">
    @endif
    @if ($page)
        <link rel="canonical" href="{{ $page->canonical_url ?: url($page->path()) }}">
    @endif
    {{-- TODO(WP-05): Open Graph, JSON-LD LocalBusiness/PestControl, GA4/GTM --}}

    @if ($isPreview)
        @include('partials.preview-assets')
        <script defer src="{{ Vite::asset('resources/js/app.js') }}"></script>
    @else
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="flex min-h-screen flex-col">
    @include('partials.header')

    <main id="main" class="flex-1" tabindex="-1">
        {{ $slot }}
    </main>

    @include('partials.footer')
</body>
</html>
