<section class="{{ \App\Filament\Blocks\BlockFields::sectionClass($data, 'fe-section--tight') }}">
    <div class="fe-container">
        @include('blocks.partials.heading')
        <dl class="fe-grid-{{ max(2, min(4, count($data['items'] ?? []))) }}">
            @foreach ($data['items'] ?? [] as $item)
                <div class="fe-stat">
                    {{-- dt antes de dd (HTML válido); visualmente la cifra va arriba. --}}
                    <dt class="fe-stat__label order-last">{{ $item['label'] ?? '' }}</dt>
                    <dd class="fe-stat__value">{{ $item['value'] ?? '' }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>
