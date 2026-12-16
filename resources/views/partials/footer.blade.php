{{-- Footer del tema (no editable desde el admin). Datos en config/site.php. --}}
<footer class="bg-brand-900 text-brand-100">
    <div class="fe-container grid gap-10 py-14 md:grid-cols-4">
        <div class="space-y-3 text-sm">
            <p class="font-serif text-2xl text-white">{{ config('site.name') }}</p>
            <p>{{ config('site.tagline') }} · {{ config('site.service_area') }}</p>
            <p><a href="{{ config('site.phone.href') }}" class="text-white underline">{{ config('site.phone.display') }}</a></p>
            <p><a href="mailto:{{ config('site.email') }}" class="underline">{{ config('site.email') }}</a></p>
            <address class="not-italic">
                {{ config('site.address.street') }}<br>
                {{ config('site.address.city') }}, {{ config('site.address.region') }} {{ config('site.address.postal_code') }}
            </address>
            <ul>
                @foreach (config('site.hours') as $hours)
                    <li>{{ $hours['days'] }}: {{ $hours['label'] }}</li>
                @endforeach
            </ul>
            <p>License #{{ config('site.license') }}</p>
        </div>

        @foreach (config('site.footer') as $heading => $links)
            <nav aria-label="{{ $heading }}" class="text-sm">
                <p class="mb-3 font-medium text-white">{{ $heading }}</p>
                <ul class="space-y-2">
                    @foreach ($links as $link)
                        <li><a href="{{ $link['url'] }}" class="hover:text-white">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endforeach
    </div>

    <div class="border-t border-brand-800">
        <div class="fe-container flex flex-col gap-3 py-6 text-xs sm:flex-row sm:justify-between">
            <p>© {{ now()->year }} {{ config('site.name') }} LLC. All rights reserved.</p>
            <ul class="flex gap-4">
                @foreach (config('site.social') as $network => $url)
                    <li><a href="{{ $url }}" rel="noopener" target="_blank" class="capitalize hover:text-white">{{ $network }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
</footer>
