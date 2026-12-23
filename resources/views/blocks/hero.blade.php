{{-- Único bloque que emite <h1> (AGENTS.md regla 2). La imagen, si hay, es el LCP: se carga primero. --}}
@php
    $sectionId ??= 's1';
    $code = \App\Support\SectionCode::fromBlock('hero', $data, $sectionId);
@endphp
@if ($code)
{{-- Un hero sin <h1> no deja la página sin título para buscadores y lectores de pantalla. --}}
@unless ($code->hasH1())
<h1 class="sr-only">{{ $page->title ?? '' }}</h1>
@endunless
@include('partials.section-code')
@else
@php($hasImage = filled($data['media_id'] ?? null))
<section class="fe-section fe-section--brand pt-20 sm:pt-28">
    <div @class(['fe-container', 'fe-split' => $hasImage])>
        <div>
            @if (filled($data['eyebrow'] ?? null))
                <p class="fe-eyebrow">{{ $data['eyebrow'] }}</p>
            @endif

            <h1 @class(['fe-display text-white', 'lg:text-6xl' => $hasImage])>{{ $data['heading'] ?? '' }}</h1>

            @if (filled($data['subheading'] ?? null))
                <p class="fe-lead mt-6 mb-0">{{ $data['subheading'] }}</p>
            @endif

            @if (filled($data['cta_label'] ?? null) || filled($data['secondary_cta_label'] ?? null))
                <div class="fe-actions">
                    @if (filled($data['cta_label'] ?? null))
                        <a href="{{ ($data['cta_url'] ?? null) ?: '/contact' }}" class="fe-btn fe-btn--primary">{{ $data['cta_label'] }}</a>
                    @endif
                    @if (filled($data['secondary_cta_label'] ?? null))
                        <a href="{{ ($data['secondary_cta_url'] ?? null) ?: config('site.phone.href') }}" class="fe-btn fe-btn--ghost">{{ $data['secondary_cta_label'] }}</a>
                    @endif
                </div>
            @endif
        </div>

        @if ($hasImage)
            <x-media :id="$data['media_id']" :eager="true" class="fe-media aspect-[4/5] max-h-[34rem]" />
        @endif
    </div>
</section>
@endif
