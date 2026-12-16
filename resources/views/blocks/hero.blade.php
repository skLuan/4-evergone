<section class="fe-section fe-section--brand">
    <div class="fe-container">
        @if (filled($data['eyebrow'] ?? null))
            <p class="fe-eyebrow">{{ $data['eyebrow'] }}</p>
        @endif

        <h1 class="max-w-4xl text-4xl leading-tight text-white sm:text-5xl lg:text-6xl">{{ $data['heading'] ?? '' }}</h1>

        @if (filled($data['subheading'] ?? null))
            <p class="fe-lead mt-6">{{ $data['subheading'] }}</p>
        @endif

        @if (filled($data['cta_label'] ?? null) || filled($data['secondary_cta_label'] ?? null))
            <div class="fe-actions">
                @if (filled($data['cta_label'] ?? null))
                    <a href="{{ $data['cta_url'] ?: '/contact' }}" class="fe-btn fe-btn--primary">{{ $data['cta_label'] }}</a>
                @endif
                @if (filled($data['secondary_cta_label'] ?? null))
                    <a href="{{ $data['secondary_cta_url'] ?: config('site.phone.href') }}" class="fe-btn fe-btn--ghost">{{ $data['secondary_cta_label'] }}</a>
                @endif
            </div>
        @endif
    </div>
</section>
