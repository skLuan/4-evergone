{{-- Encabezado común de sección: eyebrow, h2 e intro (BlockFields::heading). --}}
@if (filled($data['eyebrow'] ?? null))
    <p class="fe-eyebrow">{{ $data['eyebrow'] }}</p>
@endif
@if (filled($data['heading'] ?? null))
    <h2 class="fe-heading">{{ $data['heading'] }}</h2>
@endif
@if (filled($data['intro'] ?? null))
    <p class="fe-lead">{{ $data['intro'] }}</p>
@endif
