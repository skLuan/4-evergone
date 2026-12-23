<section class="{{ \App\Filament\Blocks\BlockFields::sectionClass($data) }}">
    <div class="fe-container">
        @include('blocks.partials.heading')
        <div class="fe-grid-{{ in_array((int) ($data['columns'] ?? 3), [2, 3, 4], true) ? (int) ($data['columns'] ?? 3) : 3 }}">
            @foreach ($data['items'] ?? [] as $item)
                <article class="fe-card flex flex-col">
                    <h3>{{ $item['title'] ?? '' }}</h3>
                    @if (filled($item['body'] ?? null))
                        <p class="fe-muted">{{ $item['body'] }}</p>
                    @endif
                    @if (filled($item['bullets'] ?? null))
                        <ul class="fe-list-check mt-4">
                            @foreach ($item['bullets'] as $bullet)
                                <li>{{ $bullet }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @if (filled($item['link_label'] ?? null) && filled($item['link_url'] ?? null))
                        <p class="mt-auto pt-5"><a class="fe-link" href="{{ $item['link_url'] }}">{{ $item['link_label'] }}</a></p>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>
