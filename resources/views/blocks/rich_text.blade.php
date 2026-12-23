<section class="fe-section">
    <div class="fe-container fe-prose">
        @if (filled($data['heading'] ?? null))
            <h2>{{ $data['heading'] }}</h2>
        @endif
        {{-- El saneador de Filament permite `style`; el nuestro no (ADR-0011). --}}
        @if (filled($data['body'] ?? null))
            {!! app(\App\Support\HtmlSanitizer::class)->sanitize(\Filament\Forms\Components\RichEditor\RichContentRenderer::make($data['body'])->toHtml()) !!}
        @endif
    </div>
</section>
