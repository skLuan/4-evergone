<section class="fe-section fe-section--brand pt-20 sm:pt-28">
    <div class="fe-container">
        @if (filled($data['eyebrow'] ?? null))
            <p class="fe-eyebrow">{{ $data['eyebrow'] }}</p>
        @endif

        <h1 class="fe-display text-white">{{ $data['heading'] ?? '' }}</h1>

        @if (filled($data['subheading'] ?? null))
            <p class="fe-lead mt-6 mb-0">{{ $data['subheading'] }}</p>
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
