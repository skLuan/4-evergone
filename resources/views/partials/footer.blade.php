{{-- Footer del tema (no editable desde el admin). Datos en config/site.php. --}}
<footer class="bg-brand-900 text-brand-100">
    {{-- El teléfono es la conversión principal: va como tipografía display, no como un enlace más. --}}
    <div class="border-b border-brand-800">
        <div class="fe-container flex flex-col gap-6 py-14 sm:py-20 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-md">
                <p class="font-serif text-2xl text-white sm:text-3xl">Request a property assessment.</p>
                <p class="mt-3 text-brand-200">Call us or <a href="/contact" class="text-white underline decoration-brand-500 underline-offset-4 hover:decoration-white focus-visible:outline-flag">send the form</a> and we'll schedule a walk of your community or commercial property.</p>
            </div>
            <a href="{{ config('site.phone.href') }}"
               class="font-serif text-[clamp(2.4rem,9.5vw,6rem)] leading-none whitespace-nowrap text-white underline decoration-brand-500 decoration-2 underline-offset-[0.18em] hover:decoration-flag focus-visible:outline-flag">
                {{ config('site.phone.display') }}
            </a>
        </div>
    </div>

    <div class="fe-container grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div class="space-y-4 text-base">
            <p class="font-serif text-2xl text-white">{{ config('site.name') }}</p>
            <p>{{ config('site.tagline') }} serving {{ config('site.service_area') }}.</p>
            <address class="not-italic">
                {{ config('site.address.street') }}<br>
                {{ config('site.address.city') }}, {{ config('site.address.region') }} {{ config('site.address.postal_code') }}
            </address>
            <p><a href="mailto:{{ config('site.email') }}" class="text-white underline decoration-brand-500 underline-offset-4 hover:decoration-white focus-visible:outline-flag">{{ config('site.email') }}</a></p>
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                @foreach (config('site.hours') as $hours)
                    <dt class="text-brand-200">{{ $hours['days'] }}</dt>
                    <dd>{{ $hours['label'] }}</dd>
                @endforeach
            </dl>
        </div>

        @foreach (config('site.footer') as $heading => $links)
            <nav aria-label="{{ $heading }}">
                <p class="mb-4 font-medium text-white">{{ $heading }}</p>
                <ul class="space-y-2.5">
                    @foreach ($links as $link)
                        <li><a href="{{ $link['url'] }}" class="hover:text-white hover:underline underline-offset-4 focus-visible:outline-flag">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endforeach
    </div>

    <div class="border-t border-brand-800">
        <div class="fe-container space-y-5 py-8 text-sm text-brand-200">
            <p class="max-w-3xl">{{ config('site.sms_notice') }}</p>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <p>© {{ now()->year }} {{ config('site.name') }} LLC. License #{{ config('site.license') }}.</p>
                <ul class="flex gap-5">
                    @foreach (config('site.social') as $network => $url)
                        <li><a href="{{ $url }}" rel="noopener" target="_blank" class="capitalize hover:text-white focus-visible:outline-flag">{{ $network }}<span class="sr-only"> (opens in a new tab)</span></a></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</footer>
