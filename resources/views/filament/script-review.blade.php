<div class="script-review">
    @foreach ($scripts as $script)
        <section>
            <h3>{{ $script['label'] }}</h3>
            @if ($script['unusual'])
                <ul class="sw-notes">
                    @foreach ($script['unusual'] as $reason)
                        <li>Unusual for an animation: it {{ $reason }}.</li>
                    @endforeach
                </ul>
            @endif
            <pre tabindex="0">{{ $script['js'] }}</pre>
        </section>
    @endforeach
</div>
