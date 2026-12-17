<section class="fe-section fe-section--brand">
    <div class="fe-container text-center">
        <h2 class="fe-heading">{{ $data['heading'] ?? '' }}</h2>
        @if (filled($data['body'] ?? null))
            <p class="fe-lead mx-auto">{{ $data['body'] }}</p>
        @endif
        <div class="fe-actions justify-center">
            @if (filled($data['button_label'] ?? null))
                <a href="{{ ($data['button_url'] ?? null) ?: '/contact' }}" class="fe-btn fe-btn--primary">{{ $data['button_label'] }}</a>
            @endif
            @if ($data['show_phone'] ?? true)
                <a href="{{ config('site.phone.href') }}" class="fe-btn fe-btn--ghost">Call {{ config('site.phone.display') }}</a>
            @endif
        </div>
    </div>
</section>
