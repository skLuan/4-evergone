@props(['page' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page?->documentTitle() ?? config('site.name') }}</title>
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

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    @include('partials.header')

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    @include('partials.footer')
</body>
</html>
