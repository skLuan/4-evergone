<x-layouts.site :page="$page" :is-preview="$isPreview ?? false">
    {{-- Toda página tiene un solo <h1>: el del bloque hero o, si no hay hero, el título (ADR-0006). --}}
    @unless (collect($page->blocks ?? [])->contains('type', 'hero'))
        <header class="fe-section fe-section--muted">
            <div class="fe-container">
                <h1 class="fe-display">{{ $page->title }}</h1>
            </div>
        </header>
    @endunless

    @foreach ($page->blocks ?? [] as $block)
        @if (view()->exists('blocks.'.$block['type']))
            @include('blocks.'.$block['type'], ['data' => $block['data'] ?? [], 'sectionId' => 's'.$loop->iteration])
        @endif
    @endforeach
</x-layouts.site>
