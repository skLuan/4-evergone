<section class="{{ \App\Filament\Blocks\BlockFields::sectionClass($data) }}">
    <div class="fe-container">
        @include('blocks.partials.heading')
        <ul class="grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($data['cities'] ?? [] as $city)
                <li class="border-b border-line pb-3 font-serif text-xl">{{ $city }}</li>
            @endforeach
        </ul>
        @if (filled($data['note'] ?? null))
            <p class="fe-muted mt-8">{{ $data['note'] }} <a class="fe-link" href="{{ config('site.phone.href') }}">{{ config('site.phone.display') }}</a></p>
        @endif
    </div>
</section>
