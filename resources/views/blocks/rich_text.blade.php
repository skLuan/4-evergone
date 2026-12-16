<section class="fe-section">
    <div class="fe-container fe-prose">
        @if (filled($data['heading'] ?? null))
            <h2>{{ $data['heading'] }}</h2>
        @endif
        {{-- RichEditor de Filament guarda HTML limitado a su barra de herramientas. --}}
        {!! \Filament\Forms\Components\RichEditor\RichContentRenderer::make($data['body'] ?? '')->toHtml() !!}
    </div>
</section>
