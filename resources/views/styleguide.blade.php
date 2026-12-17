{{--
    Guía de estilos (ADR-0009). Muestra cada clase fe-* de docs/designers/brief.md.
    Solo fuera de producción. Si agregas una clase fe-*, agrégala aquí y en el brief.
    Los textos son de muestra: no son copy del cliente.
--}}
<x-layouts.site title="Style guide | {{ config('site.name') }}">
    <section class="fe-section fe-section--brand">
        <div class="fe-container">
            <p class="fe-eyebrow">fe-display · fe-section--brand</p>
            <h1 class="fe-display text-white">Style guide for the 4-Evergone page builder</h1>
            <p class="fe-lead mt-6">Every class designers can use in an HTML block, rendered with the site's real tokens. Sample copy only.</p>
            <div class="fe-actions">
                <a class="fe-btn fe-btn--primary" href="/contact">fe-btn--primary</a>
                <a class="fe-btn fe-btn--ghost" href="{{ config('site.phone.href') }}">fe-btn--ghost</a>
            </div>
        </div>
    </section>

    <section class="fe-section">
        <div class="fe-container">
            <p class="fe-eyebrow">fe-eyebrow</p>
            <h2 class="fe-heading">fe-heading: a section title that can run to two lines</h2>
            <p class="fe-lead">fe-lead: an introductory paragraph, larger and in a muted tone, capped at a readable line length.</p>
            <p class="fe-muted">fe-muted: secondary text such as dates, notes or sources. <a class="fe-link" href="/about">fe-link</a> for an inline link outside fe-prose.</p>

            <div class="fe-split mt-12">
                <div class="fe-prose">
                    <h2>fe-prose</h2>
                    <p>Long-form text with comfortable measure. Links like <a href="/lawn-service">lawn service</a> are underlined.</p>
                    <h3>Subheading inside prose</h3>
                    <ul>
                        <li>Unordered list item</li>
                        <li>Another item</li>
                    </ul>
                    <ol>
                        <li>Ordered list item</li>
                        <li>Another item</li>
                    </ol>
                    <blockquote>A quotation inside prose.</blockquote>
                </div>
                <figure class="fe-figure">
                    <div class="fe-media aspect-[4/3]" role="img" aria-label="Image placeholder"></div>
                    <figcaption>fe-figure with figcaption; fe-media on the image. (fe-split: two columns.)</figcaption>
                </figure>
            </div>
        </div>
    </section>

    <section class="fe-section fe-section--muted">
        <div class="fe-container fe-stack">
            <h2 class="fe-heading">Grids and cards (fe-section--muted)</h2>
            <div class="fe-grid-3">
                <article class="fe-card">
                    <h3>fe-card</h3>
                    <p class="fe-muted">Bordered panel for grouped content.</p>
                </article>
                <article class="fe-card fe-card--accent">
                    <h3>fe-card--accent</h3>
                    <ul class="fe-list-check">
                        <li>fe-list-check item</li>
                        <li>Board-ready reports</li>
                    </ul>
                </article>
                <article class="fe-card">
                    <h3 class="fe-subheading">fe-subheading</h3>
                    <p><span class="fe-badge">fe-badge</span></p>
                </article>
            </div>
            <div class="fe-grid-2 mt-8">
                <div class="fe-card">fe-grid-2, column one</div>
                <div class="fe-card">fe-grid-2, column two</div>
            </div>
            <div class="fe-grid-4 mt-8">
                <div class="fe-stat"><span class="fe-stat__value">15+</span><span class="fe-stat__label">fe-stat__label</span></div>
                <div class="fe-stat"><span class="fe-stat__value">200+</span><span class="fe-stat__label">fe-grid-4 with fe-stat</span></div>
                <div class="fe-stat"><span class="fe-stat__value">4.7</span><span class="fe-stat__label">fe-stat__value</span></div>
                <div class="fe-stat"><span class="fe-stat__value">24h</span><span class="fe-stat__label">Sample figure</span></div>
            </div>
        </div>
    </section>

    <section class="fe-section">
        <div class="fe-container">
            <h2 class="fe-heading">fe-steps (only for real sequences)</h2>
            <ol class="fe-steps">
                <li><h3 class="fe-subheading">Walk the property</h3><p class="fe-muted">Step text.</p></li>
                <li><h3 class="fe-subheading">Written assessment</h3><p class="fe-muted">Step text.</p></li>
                <li><h3 class="fe-subheading">Scheduled service</h3><p class="fe-muted">Step text.</p></li>
            </ol>

            <div class="fe-callout mt-12">
                <p><strong>fe-callout:</strong> a highlighted note, such as a service guarantee or a seasonal notice.</p>
            </div>
        </div>
    </section>

    <section class="fe-section fe-section--brand">
        <div class="fe-container fe-split">
            <figure class="fe-quote">
                <blockquote>fe-quote: a testimonial set in the display face, readable on dark and light sections.</blockquote>
                <figcaption class="fe-quote__author"><strong>Name Surname</strong>fe-quote__author, Community Association Manager</figcaption>
            </figure>
            <ol class="fe-steps md:grid-cols-1">
                <li>fe-steps on fe-section--brand</li>
                <li>Marker switches to the flag accent</li>
            </ol>
        </div>
    </section>

    <section class="fe-section fe-section--tight">
        <div class="fe-container">
            <h2 class="fe-heading">fe-faq and fe-table (fe-section--tight)</h2>
            <div class="fe-faq">
                <details>
                    <summary>How often do you service an HOA's common areas?</summary>
                    <p>fe-faq answer text. Uses native details and summary, so it works without JavaScript.</p>
                </details>
                <details>
                    <summary>Do you send reports to the board?</summary>
                    <p>Second sample answer.</p>
                </details>
            </div>

            <div class="mt-12 overflow-x-auto">
                <table class="fe-table">
                    <thead><tr><th>Service</th><th>Frequency</th><th>Report</th></tr></thead>
                    <tbody>
                        <tr><td>Lawn service</td><td>Weekly</td><td>Monthly</td></tr>
                        <tr><td>Pest control</td><td>Quarterly</td><td>Each visit</td></tr>
                    </tbody>
                </table>
            </div>

            <p class="text-center text-balance mx-auto mt-12 mb-0 max-w-xl">Allowed utilities: text-center, text-balance, mx-auto, sr-only, mt-0…12, mb-0…12.</p>
        </div>
    </section>
</x-layouts.site>
