{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($pages as $page)
    <url>
        <loc>{{ $page->url() }}</loc>
@if ($modified = $page->last_published_at ?? $page->published_at)
        <lastmod>{{ \Illuminate\Support\Carbon::parse($modified)->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
</urlset>
