<section class="{{ \App\Filament\Blocks\BlockFields::sectionClass($data) }}">
    <div class="fe-container">
        @include('blocks.partials.heading')
        <div class="space-y-12">
            @foreach ($data['items'] ?? [] as $item)
                <figure class="fe-figure">
                    <div class="fe-grid-2 gap-4">
                        <div class="relative">
                            <x-media :id="$item['before_media_id'] ?? null" class="fe-media aspect-[4/3]" />
                            <span class="fe-badge absolute top-3 left-3">Before</span>
                        </div>
                        <div class="relative">
                            <x-media :id="$item['after_media_id'] ?? null" class="fe-media aspect-[4/3]" />
                            <span class="fe-badge absolute top-3 left-3">After</span>
                        </div>
                    </div>
                    @if (filled($item['caption'] ?? null))
                        <figcaption>{{ $item['caption'] }}</figcaption>
                    @endif
                </figure>
            @endforeach
        </div>
    </div>
</section>
