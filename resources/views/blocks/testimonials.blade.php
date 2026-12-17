<section class="{{ \App\Filament\Blocks\BlockFields::sectionClass($data) }}">
    <div class="fe-container">
        @include('blocks.partials.heading')
        <div class="fe-grid-{{ count($data['items'] ?? []) >= 3 ? 3 : 2 }} gap-10">
            @foreach ($data['items'] ?? [] as $item)
                <figure class="fe-quote">
                    <blockquote>{{ $item['quote'] ?? '' }}</blockquote>
                    <figcaption class="fe-quote__author">
                        <strong>{{ $item['name'] ?? '' }}</strong>{{ $item['role'] ?? '' }}
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
