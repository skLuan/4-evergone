{{-- Sección HTML de diseñadores (ADR-0015). --}}
@php($sectionId ??= 's1')
@include('partials.section-code', ['code' => \App\Support\SectionCode::fromBlock('html', $data, $sectionId)])
