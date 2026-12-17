<section class="{{ \App\Filament\Blocks\BlockFields::sectionClass($data) }}">
    <div class="fe-container grid gap-10 lg:grid-cols-[1fr_2fr]">
        <div>
            @include('blocks.partials.heading')
        </div>
        <div class="fe-faq">
            @foreach ($data['items'] ?? [] as $item)
                <details>
                    <summary>{{ $item['question'] ?? '' }}</summary>
                    {!! nl2br(e($item['answer'] ?? '')) !!}
                </details>
            @endforeach
        </div>
    </div>
</section>
