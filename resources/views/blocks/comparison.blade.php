<section class="{{ \App\Filament\Blocks\BlockFields::sectionClass($data) }}">
    <div class="fe-container">
        @include('blocks.partials.heading')
        <div class="fe-grid-2">
            <div class="fe-card">
                <h3 class="text-ink-muted">{{ $data['left_title'] ?? '' }}</h3>
                <ul class="fe-muted list-disc space-y-2 pl-5 marker:text-line">
                    @foreach ($data['left_items'] ?? [] as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="fe-card fe-card--accent">
                <h3>{{ $data['right_title'] ?? '' }}</h3>
                <ul class="fe-list-check">
                    @foreach ($data['right_items'] ?? [] as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>
