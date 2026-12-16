{{-- Header del tema (no editable desde el admin). TODO(WP-02): logo real y menú móvil. --}}
<header class="border-b border-neutral-200 bg-white">
    <div class="fe-container flex items-center justify-between gap-6 py-4">
        <a href="/" class="font-serif text-2xl text-brand-800">{{ config('site.name') }}</a>

        <nav aria-label="Main" class="hidden items-center gap-6 text-sm font-medium md:flex">
            @foreach (config('site.nav') as $item)
                @if (isset($item['children']))
                    <details class="group relative">
                        <summary class="cursor-pointer list-none hover:text-brand-700">{{ $item['label'] }} ▾</summary>
                        <ul class="absolute left-0 z-10 mt-2 w-48 rounded-lg border border-neutral-200 bg-white p-2 shadow">
                            @foreach ($item['children'] as $child)
                                <li><a href="{{ $child['url'] }}" class="block rounded px-3 py-2 hover:bg-brand-50">{{ $child['label'] }}</a></li>
                            @endforeach
                        </ul>
                    </details>
                @else
                    <a href="{{ $item['url'] }}" class="hover:text-brand-700">{{ $item['label'] }}</a>
                @endif
            @endforeach
        </nav>

        <a href="{{ config('site.phone.href') }}" class="fe-btn fe-btn--primary">
            Call {{ config('site.phone.display') }}
        </a>
    </div>
</header>
