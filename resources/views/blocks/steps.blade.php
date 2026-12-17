<section class="{{ \App\Filament\Blocks\BlockFields::sectionClass($data) }}">
    <div class="fe-container">
        @include('blocks.partials.heading')
        <ol @class(['fe-steps', 'lg:grid-cols-4' => count($data['items'] ?? []) === 4])>
            @foreach ($data['items'] ?? [] as $item)
                <li>
                    <h3 class="fe-subheading">{{ $item['title'] ?? '' }}</h3>
                    @if (filled($item['body'] ?? null))
                        <p class="fe-muted">{{ $item['body'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</section>
