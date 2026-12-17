{{--
    Header del tema (no editable desde el admin). Navegación en config/site.php.
    Sin JS: el dropdown funciona con <details> y el botón del menú móvil se oculta (.no-js);
    la navegación completa sigue en el footer. Con JS: resources/js/app.js (ADR-0009).
    TODO(cliente): logo en SVG; mientras tanto, la marca va como texto.
--}}
@php
    $current = '/'.ltrim(request()->path(), '/');
    $isCurrent = fn (string $url): bool => rtrim($url, '/') === rtrim($current, '/');
@endphp

<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-(--radius-control) focus:bg-white focus:px-4 focus:py-2 focus:shadow">
    Skip to content
</a>

<header class="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/85" data-site-header>
    <div class="fe-container flex h-18 items-center justify-between gap-4">
        <a href="/" class="flex flex-col leading-none text-brand-800" aria-label="{{ config('site.name') }} home">
            <span class="font-serif text-[1.65rem]">{{ config('site.name') }}</span>
            <span class="mt-1 hidden text-xs font-medium text-ink-muted sm:block">{{ config('site.tagline') }}</span>
        </a>

        <nav aria-label="Main" class="hidden items-center gap-1 lg:flex">
            @foreach (config('site.nav') as $item)
                @if (isset($item['children']))
                    <details class="relative" data-dropdown>
                        <summary @class([
                            'site-nav-link flex cursor-pointer list-none items-center gap-1 [&::-webkit-details-marker]:hidden',
                            'text-brand-700' => collect($item['children'])->contains(fn ($child) => $isCurrent($child['url'])),
                        ])>
                            {{ $item['label'] }}
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.2a.75.75 0 0 1 1.06.02L10 11.2l3.74-3.98a.75.75 0 1 1 1.1 1.02l-4.3 4.57a.75.75 0 0 1-1.1 0L5.18 8.24a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/></svg>
                        </summary>
                        <ul class="absolute top-full left-0 mt-2 w-56 rounded-(--radius-card) border border-line bg-white p-2 shadow-lg shadow-brand-950/5">
                            @foreach ($item['children'] as $child)
                                <li>
                                    <a href="{{ $child['url'] }}"
                                       @if ($isCurrent($child['url'])) aria-current="page" @endif
                                       class="block rounded-(--radius-control) px-3 py-2.5 hover:bg-brand-50 aria-[current=page]:font-medium aria-[current=page]:text-brand-700">
                                        {{ $child['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @else
                    <a href="{{ $item['url'] }}" class="site-nav-link" @if ($isCurrent($item['url'])) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endif
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            <a href="{{ config('site.phone.href') }}" class="fe-btn fe-btn--primary min-h-11 px-4 sm:px-5">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3.5 2A1.5 1.5 0 0 0 2 3.5V5c0 7.18 5.82 13 13 13h1.5a1.5 1.5 0 0 0 1.5-1.5v-1.85a1.5 1.5 0 0 0-1.11-1.45l-3.07-.82a1.5 1.5 0 0 0-1.53.47l-.86 1.03a11.05 11.05 0 0 1-5.31-5.31l1.03-.86a1.5 1.5 0 0 0 .47-1.53l-.82-3.07A1.5 1.5 0 0 0 6.35 2H3.5Z"/></svg>
                <span class="sm:hidden">Call</span>
                <span class="hidden sm:inline">{{ config('site.phone.display') }}</span>
            </a>

            <button type="button"
                    class="site-menu-toggle inline-flex min-h-11 items-center gap-2 rounded-(--radius-control) border border-line px-3 text-base font-medium text-ink lg:hidden"
                    aria-expanded="false"
                    aria-controls="mobile-menu"
                    data-menu-toggle>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path data-icon-open d="M3 6h14M3 10h14M3 14h14" stroke-linecap="round"/>
                    <path data-icon-close class="hidden" d="M5 5l10 10M15 5 5 15" stroke-linecap="round"/>
                </svg>
                <span>Menu</span>
            </button>
        </div>
    </div>

    <nav id="mobile-menu" aria-label="Mobile" class="max-h-[calc(100dvh-4.5rem)] overflow-y-auto border-t border-line bg-white lg:hidden" hidden data-menu-panel>
        <ul class="fe-container py-4">
            @foreach (config('site.nav') as $item)
                @if (isset($item['children']))
                    <li class="border-b border-line py-3">
                        <p class="pb-1 text-sm text-ink-muted">{{ $item['label'] }}</p>
                        <ul>
                            @foreach ($item['children'] as $child)
                                <li>
                                    <a href="{{ $child['url'] }}"
                                       @if ($isCurrent($child['url'])) aria-current="page" @endif
                                       class="block py-2 font-serif text-2xl text-ink aria-[current=page]:text-brand-700">{{ $child['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li class="border-b border-line">
                        <a href="{{ $item['url'] }}"
                           @if ($isCurrent($item['url'])) aria-current="page" @endif
                           class="block py-4 font-serif text-2xl text-ink aria-[current=page]:text-brand-700">{{ $item['label'] }}</a>
                    </li>
                @endif
            @endforeach
            <li class="pt-5">
                <a href="{{ config('site.phone.href') }}" class="fe-btn fe-btn--primary w-full">Call {{ config('site.phone.display') }}</a>
            </li>
        </ul>
    </nav>
</header>
