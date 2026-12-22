<section class="{{ \App\Filament\Blocks\BlockFields::sectionClass($data) }}">
    <div class="fe-container">
        <div @class(['fe-split mb-12' => filled($data['media_id'] ?? null), 'mb-4' => blank($data['media_id'] ?? null)])>
            <div>
                @include('blocks.partials.heading')
                @if (filled($data['property'] ?? null))
                    <p><span class="fe-badge">{{ $data['property'] }}</span></p>
                @endif
            </div>
            @if (filled($data['media_id'] ?? null))
                <x-media :id="$data['media_id']" class="fe-media aspect-[4/3]" />
            @endif
        </div>
        <ol class="fe-steps @if (count($data['milestones'] ?? []) >= 4) lg:grid-cols-4 @endif">
            @foreach ($data['milestones'] ?? [] as $milestone)
                <li>
                    <p class="fe-muted text-sm font-medium">{{ $milestone['label'] ?? '' }}</p>
                    <h3 class="fe-subheading">{{ $milestone['title'] ?? '' }}</h3>
                    @if (filled($milestone['body'] ?? null))
                        <p class="fe-muted">{{ $milestone['body'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</section>
