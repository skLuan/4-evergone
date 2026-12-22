@php($embed = \App\Filament\Blocks\VideoBlock::embedUrl($data['url'] ?? null))
@if ($embed)
    <section class="{{ \App\Filament\Blocks\BlockFields::sectionClass($data) }}">
        <div class="fe-container">
            @include('blocks.partials.heading')
            <div class="aspect-video overflow-hidden rounded-(--radius-card) bg-brand-950">
                <iframe src="{{ $embed }}" title="{{ $data['title'] ?? 'Video' }}" class="h-full w-full" loading="lazy"
                        allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen
                        referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </div>
        </div>
    </section>
@endif
