<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Páginas mínimas basadas en la captura de producción del 16-12-2026
 * (docs/migration/production-inventory.md).
 *
 * El texto es un BORRADOR parafraseado: en WP-09 se reemplaza por el texto
 * exacto del export de Squarespace. Ya incluye correcciones de la auditoría
 * (sin "xx-xx%", sin typos, enfoque B2B en West Palm Beach / Palm Beach County).
 *
 * Usa firstOrCreate: nunca pisa una página que ya exista.
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $page) {
            Page::query()->firstOrCreate(
                ['slug' => $page['slug']],
                $page + ['status' => PageStatus::Published, 'published_at' => now()],
            );
        }
    }

    /** @return list<array<string, mixed>> */
    private function pages(): array
    {
        return [
            $this->home(),
            $this->hoas(),
            $this->lawnService(),
            $this->fertilization(),
            $this->pestControl(),
            $this->about(),
            $this->contact(),
            $this->joinTeam(),
            $this->legal('privacy-policy', 'Privacy Policy', 'How 4-Evergone collects, uses and protects the personal information you share with us through this website, by phone or by text message.'),
            $this->legal('terms-conditions', 'Terms & Conditions', 'Terms that apply to the use of the 4-Evergone website, our text message program and our pest control and lawn care services.'),
        ];
    }

    private function home(): array
    {
        return [
            'slug' => Page::HOME_SLUG,
            'title' => 'Home',
            'meta_title' => 'HOA Pest Control & Lawn Care | West Palm Beach & Palm Beach County | 4-Evergone',
            'meta_description' => 'Licensed pest control and lawn care for HOAs, condos and commercial properties in West Palm Beach and Palm Beach County. 15+ years local. Request a free property assessment.',
            'schema_type' => 'WebPage',
            'blocks' => [
                $this->hero(
                    eyebrow: '17 communities · 200+ properties across Palm Beach County',
                    heading: 'Proof you can present to the board',
                    subheading: 'Every visit is documented with photos, findings and a branded Property Update Report with dated before/after comparisons and next steps, ready to forward to your board.',
                ),
                $this->html('Stats', <<<'HTML'
<section class="fe-section">
  <div class="fe-container fe-grid-4">
    <div class="fe-stat"><span class="fe-stat__value">15+</span><span class="fe-stat__label">Years in Palm Beach County</span></div>
    <div class="fe-stat"><span class="fe-stat__value">200+</span><span class="fe-stat__label">Properties served</span></div>
    <div class="fe-stat"><span class="fe-stat__value">4.7</span><span class="fe-stat__label">Verified Google rating</span></div>
    <div class="fe-stat"><span class="fe-stat__value">1</span><span class="fe-stat__label">Contract and vendor for pest, lawn and ornamental care</span></div>
  </div>
</section>
HTML),
                $this->html('A program repeats, a diagnosis responds', <<<'HTML'
<section class="fe-section fe-section--muted">
  <div class="fe-container">
    <p class="fe-eyebrow">How we work</p>
    <h2 class="fe-heading">A program repeats. A diagnosis responds.</h2>
    <div class="fe-grid-2">
      <article class="fe-card">
        <h3>A typical vendor</h3>
        <ul class="fe-list-check">
          <li>Assesses the property once, at signing</li>
          <li>Same application on a fixed calendar</li>
          <li>Fixed high-nitrogen schedule</li>
          <li>No documentation for the board</li>
          <li>A 1-800 number when something goes wrong</li>
        </ul>
      </article>
      <article class="fe-card">
        <h3>4-Evergone</h3>
        <ul class="fe-list-check">
          <li>Soil and visual inspection on every visit</li>
          <li>Protocol that adapts to what we find</li>
          <li>Seasonal nutrition</li>
          <li>Branded reports with dated photos</li>
          <li>Direct owner access and same-day decisions</li>
        </ul>
      </article>
    </div>
  </div>
</section>
HTML),
                $this->html('Who we serve', <<<'HTML'
<section class="fe-section">
  <div class="fe-container">
    <p class="fe-eyebrow">Who we serve</p>
    <h2 class="fe-heading">Built for HOA boards, CAMs and commercial property managers</h2>
    <div class="fe-grid-3">
      <article class="fe-card">
        <h3>HOA &amp; COA Boards</h3>
        <ul class="fe-list-check">
          <li>Board-ready inspection reports</li>
          <li>Before/after photos</li>
          <li>Compliance and licensing on file</li>
          <li>Transparent milestone tracking</li>
        </ul>
      </article>
      <article class="fe-card">
        <h3>Large-Scale Communities</h3>
        <ul class="fe-list-check">
          <li>200+ gallon spray trucks</li>
          <li>Multiple crews</li>
          <li>Ride-on sprayers and utility vehicles</li>
          <li>Same-day decisions</li>
        </ul>
      </article>
      <article class="fe-card">
        <h3>Property Managers &amp; CAMs</h3>
        <ul class="fe-list-check">
          <li>Direct owner access, no call center</li>
          <li>Proactive communication</li>
          <li>Reports you can forward</li>
          <li>A named contact with a written response window</li>
        </ul>
      </article>
    </div>
  </div>
</section>
HTML),
                $this->html('Services', <<<'HTML'
<section class="fe-section fe-section--muted">
  <div class="fe-container">
    <p class="fe-eyebrow">Services</p>
    <h2 class="fe-heading">Pest control, lawn and ornamental care in one integrated program</h2>
    <div class="fe-grid-4">
      <article class="fe-card"><h3>Fertilization &amp; soil health</h3><p>Seasonal nutrition, pH correction, biological inputs and micronutrients.</p></article>
      <article class="fe-card"><h3>Weed &amp; fungus control</h3><p>Pre- and post-emergent weed programs and fungicide protocols for Florida conditions.</p></article>
      <article class="fe-card"><h3>Pest management</h3><p>Mosquito, rodent and termite control on IPM-based programs.</p></article>
      <article class="fe-card"><h3>Palm &amp; ornamental care</h3><p>Deep root injections, lethal-yellowing prevention and ornamental insect management.</p></article>
    </div>
  </div>
</section>
HTML),
                $this->cta('Start with a real diagnosis', 'An on-site walk, a soil pH test and a sample of the board report format, for any property in Palm Beach County.'),
            ],
        ];
    }

    private function hoas(): array
    {
        return [
            'slug' => 'hoas-and-community',
            'title' => 'HOAs & Communities',
            'meta_title' => 'HOA Pest Control & Lawn Management | West Palm Beach & Palm Beach County',
            'meta_description' => 'Pest control and lawn care for HOAs, condos and commercial properties, with compliance documentation and board-ready reports across West Palm Beach and Palm Beach County.',
            'schema_type' => 'Service',
            'blocks' => [
                $this->hero(
                    eyebrow: 'HOAs · Condos · Commercial properties',
                    heading: 'Most vendors run a program. We run a diagnosis.',
                    subheading: 'Professional pest and lawn management for HOAs, commercial properties and multi-unit facilities: one partner, full documentation and results your board can see.',
                ),
                $this->html('Complete management', <<<'HTML'
<section class="fe-section">
  <div class="fe-container">
    <h2 class="fe-heading">Complete pest control &amp; lawn care management</h2>
    <div class="fe-grid-3">
      <article class="fe-card">
        <h3>Year-round pest prevention</h3>
        <ul class="fe-list-check">
          <li>Exterior perimeter treatments</li>
          <li>Interior inspection and spot treatment</li>
          <li>Mosquito control</li>
          <li>Rodent prevention and bait stations</li>
          <li>Termite inspections and preventive barriers</li>
          <li>Monthly or bi-monthly schedules with documentation</li>
        </ul>
      </article>
      <article class="fe-card">
        <h3>Reactive &amp; emergency treatment</h3>
        <ul class="fe-list-check">
          <li>Bed bug inspection and elimination</li>
          <li>Termite discovery response</li>
          <li>Rodent infestation control</li>
          <li>Bee and wasp removal</li>
          <li>Iguana removal and deterrents</li>
          <li>Follow-up inspections</li>
        </ul>
      </article>
      <article class="fe-card">
        <h3>Lawn &amp; landscape maintenance</h3>
        <ul class="fe-list-check">
          <li>Fertilization programs</li>
          <li>Fungal disease control</li>
          <li>Weed management</li>
          <li>Turf insect management</li>
          <li>Palm and ornamental health</li>
          <li>Seasonal adjustments for Florida's climate</li>
        </ul>
      </article>
    </div>
  </div>
</section>
HTML),
                $this->html('Reports', <<<'HTML'
<section class="fe-section fe-section--muted">
  <div class="fe-container">
    <p class="fe-eyebrow">Proof first, claims second</p>
    <h2 class="fe-heading">Our reports are our pitch</h2>
    <div class="fe-grid-4">
      <article class="fe-card"><h3>Community assessment</h3><p>Baseline soil pH, pest pressure mapping and zone-graded turf health.</p></article>
      <article class="fe-card"><h3>Treatment protocol</h3><p>A seasonal calendar with product categories and rationale.</p></article>
      <article class="fe-card"><h3>Before / after</h3><p>Dated photos with milestones and a recovery timeline.</p></article>
      <article class="fe-card"><h3>Board presentation</h3><p>A progress summary formatted for board meetings.</p></article>
    </div>
  </div>
</section>
HTML),
                $this->cta('Visit one of our communities', 'See the work and the reports in person before you decide.'),
            ],
        ];
    }

    private function lawnService(): array
    {
        return [
            'slug' => 'lawn-service',
            'title' => 'Lawn Service',
            'meta_title' => 'HOA Lawn Care & Fertilization | West Palm Beach, FL | 4-Evergone',
            'meta_description' => 'Lawn care for HOAs, communities and commercial properties in West Palm Beach and Palm Beach County: fertilization, weed and fungus control and palm care. Free assessment.',
            'schema_type' => 'Service',
            'blocks' => [
                $this->hero(
                    eyebrow: 'Lawn & ornamental care',
                    heading: 'Most vendors run a program. We run a diagnosis.',
                    subheading: 'Our technicians assess the soil and adjust the program to your property, then document every visit.',
                ),
                $this->html('Our process', <<<'HTML'
<section class="fe-section">
  <div class="fe-container">
    <p class="fe-eyebrow">Our process</p>
    <h2 class="fe-heading">Built around your community, not a template</h2>
    <div class="fe-grid-3">
      <article class="fe-card"><h3>1. Property assessment</h3><p>Site walkthrough, soil pH testing, pest mapping and photo documentation.</p></article>
      <article class="fe-card"><h3>2. Custom program design</h3><p>Products, frequency and a seasonal plan built for the property.</p></article>
      <article class="fe-card"><h3>3. Ongoing reporting</h3><p>Branded update reports and adjustments over time.</p></article>
    </div>
  </div>
</section>
HTML),
                $this->html('Soil first', <<<'HTML'
<section class="fe-section fe-section--muted">
  <div class="fe-container">
    <h2 class="fe-heading">We treat the soil as the foundation</h2>
    <p class="fe-lead">Healthy soil comes before treating symptoms, with seasonal adjustments instead of a fixed nitrogen schedule.</p>
    <div class="fe-grid-4">
      <article class="fe-card"><h3>pH correction</h3><p>Rebalancing soil chemistry so nutrients reach the roots.</p></article>
      <article class="fe-card"><h3>Biological fertilizers</h3><p>Living inputs that rebuild soil biology.</p></article>
      <article class="fe-card"><h3>Humic &amp; fulvic acids</h3><p>Carbon-rich amendments for structure and water retention in sandy soil.</p></article>
      <article class="fe-card"><h3>Micronutrients</h3><p>Packages that change with the season.</p></article>
    </div>
  </div>
</section>
HTML),
                $this->cta('Get a free lawn assessment', 'We walk the property, test the soil and come back with a program built for it.'),
            ],
        ];
    }

    private function fertilization(): array
    {
        return [
            'slug' => 'fertilization',
            'title' => 'Fertilization & Palm Care',
            'meta_title' => 'Lawn Fertilization & Palm Tree Care | West Palm Beach & Palm Beach County',
            'meta_description' => 'Seasonal fertilization and palm-specific nutrition for South Florida sandy soils, with soil testing, pH correction and micronutrient programs for HOAs and commercial properties.',
            'schema_type' => 'Service',
            'blocks' => [
                $this->hero(
                    eyebrow: 'West Palm Beach & Palm Beach County',
                    heading: 'Fertilization & palm tree care',
                    subheading: 'Keep your community\'s turf dense and its palms healthy all year with programs built for South Florida soil.',
                ),
                $this->html('Tailored fertilization', <<<'HTML'
<section class="fe-section">
  <div class="fe-container fe-grid-2">
    <div>
      <h2 class="fe-heading">Tailored fertilization for South Florida turf</h2>
      <p>Plans are built around the soil, grass type, palm species and microclimate of each property. Sandy soils leach nutrients fast, so timing and blend matter more than volume.</p>
      <ul class="fe-list-check">
        <li>Seasonal programs</li>
        <li>Balanced and slow-release blends</li>
        <li>Adjustments after every inspection</li>
      </ul>
    </div>
    <div>
      <h2 class="fe-heading">Specialized care for palm trees</h2>
      <p>Palm-specific nutrition for potassium, magnesium and manganese deficiencies.</p>
      <ul class="fe-list-check">
        <li>Palm-specific fertilization to prevent yellowing</li>
        <li>Deep-root or soil-applied nutrients</li>
        <li>Diagnosis of nutrient deficiencies and stress</li>
        <li>Irrigation and mulching recommendations</li>
      </ul>
    </div>
  </div>
</section>
HTML),
                $this->cta('Book a free evaluation', 'Pale turf, thin patches or frizzled fronds? We will diagnose the cause first.'),
            ],
        ];
    }

    private function pestControl(): array
    {
        return [
            'slug' => 'pest-control',
            'title' => 'Pest Control',
            'meta_title' => 'Commercial & HOA Pest Control | West Palm Beach & Palm Beach County',
            'meta_description' => 'Integrated pest management for HOAs, condos and commercial properties in Palm Beach County: inspection, exclusion and targeted treatment, documented on every visit.',
            'schema_type' => 'Service',
            'blocks' => [
                $this->hero(
                    eyebrow: 'Integrated Pest Management',
                    heading: 'Pest control for communities and commercial properties',
                    subheading: 'Inspection, exclusion and targeted treatment instead of blanket spraying, with documentation your board can review.',
                ),
                $this->html('How it works', <<<'HTML'
<section class="fe-section">
  <div class="fe-container">
    <h2 class="fe-heading">How our pest control service works</h2>
    <div class="fe-grid-4">
      <article class="fe-card"><h3>1. Inspect</h3><p>Walkthrough, species identification, entry-point mapping and nest location.</p></article>
      <article class="fe-card"><h3>2. Plan</h3><p>A plain-language plan with ranked options, one-time or recurring.</p></article>
      <article class="fe-card"><h3>3. Treat</h3><p>Species-specific products applied only where needed, with re-entry instructions.</p></article>
      <article class="fe-card"><h3>4. Prevent</h3><p>Prevention checklist, seasonal adjustments and technician follow-up.</p></article>
    </div>
  </div>
</section>
HTML),
                $this->html('Pests we see', <<<'HTML'
<section class="fe-section fe-section--muted">
  <div class="fe-container">
    <h2 class="fe-heading">Pest problems we see every day in Palm Beach County</h2>
    <ul class="fe-grid-4 fe-list-check">
      <li>Ants</li><li>Mosquitoes</li><li>Roaches</li><li>Termites</li>
      <li>Rodents</li><li>Wasps &amp; bees</li><li>Iguanas</li><li>Bed bugs</li>
    </ul>
  </div>
</section>
HTML),
                $this->cta('Get a free pest inspection'),
            ],
        ];
    }

    private function about(): array
    {
        return [
            'slug' => 'about',
            'title' => 'About Us',
            'meta_title' => 'About 4-Evergone | Owner-Operated Pest & Lawn Care, Palm Beach County',
            'meta_description' => 'Licensed, owner-operated pest control and lawn care team with 15+ years in Palm Beach County and 200+ properties managed. Florida license JB358897.',
            'schema_type' => 'AboutPage',
            'blocks' => [
                $this->hero(
                    eyebrow: 'About us',
                    heading: 'The people behind a pest-free, well-kept property',
                    subheading: 'For 15+ years, communities and property managers across Palm Beach County have trusted us with their grounds.',
                ),
                $this->html('Story', <<<'HTML'
<section class="fe-section">
  <div class="fe-container fe-grid-2">
    <div class="fe-prose">
      <h2>Built in South Florida, for South Florida</h2>
      <p>Heat, humidity and sandy soil create problems that generic programs miss. We grew from a local crew into a full pest and lawn team serving HOAs, condo associations and commercial properties.</p>
    </div>
    <div class="fe-grid-2">
      <div class="fe-stat"><span class="fe-stat__value">15+</span><span class="fe-stat__label">Years serving South Florida</span></div>
      <div class="fe-stat"><span class="fe-stat__value">17+</span><span class="fe-stat__label">Communities served</span></div>
      <div class="fe-stat"><span class="fe-stat__value">500+</span><span class="fe-stat__label">Homes protected</span></div>
      <div class="fe-stat"><span class="fe-stat__value">4.7</span><span class="fe-stat__label">Average Google rating</span></div>
    </div>
  </div>
</section>
HTML),
                $this->cta('Whether it is one building or an entire community', 'Start with a free property walkthrough and an honest assessment.'),
            ],
        ];
    }

    private function contact(): array
    {
        return [
            'slug' => 'contact',
            'title' => 'Contact',
            'meta_title' => 'Request a Property Assessment | 4-Evergone',
            'meta_description' => 'HOA, condo and commercial property managers in Palm Beach County: request a property assessment by phone or send us your property details.',
            'schema_type' => 'ContactPage',
            'blocks' => [
                $this->hero(
                    eyebrow: 'Contact',
                    heading: 'Request a property assessment',
                    subheading: 'We walk the grounds, test the soil, document what we find and come back with a program built for your property, not a rate card.',
                    ctaLabel: 'Call (954) 514-7295',
                    ctaUrl: 'tel:+19545147295',
                ),
                $this->html('Reach us', <<<'HTML'
<section class="fe-section">
  <div class="fe-container fe-grid-3">
    <article class="fe-card">
      <h3>Reach us directly</h3>
      <p>Call or text <a href="tel:+19545147295">(954) 514-7295</a><br>Email <a href="mailto:info@4-evergone.com">info@4-evergone.com</a></p>
    </article>
    <article class="fe-card">
      <h3>Office</h3>
      <p>2255 Glades Rd Ste 324A<br>Boca Raton, FL 33431<br>Serving all of Palm Beach County</p>
    </article>
    <article class="fe-card">
      <h3>Licensed &amp; insured</h3>
      <p>Florida license JB358897. General liability and workers' compensation coverage; certificate of insurance on request.</p>
    </article>
  </div>
</section>
HTML),
                // TODO(WP-06): bloque `form` con el formulario de assessment.
            ],
        ];
    }

    private function joinTeam(): array
    {
        return [
            'slug' => 'join-team',
            'title' => 'Join the team',
            'meta_title' => 'Careers | Join the 4-Evergone Team in Palm Beach County',
            'meta_description' => 'We are hiring licensed technicians, crew leads and office staff in Palm Beach County. Build a career outdoors with South Florida\'s pest control and lawn care team.',
            'schema_type' => 'WebPage',
            'blocks' => [
                $this->hero(
                    eyebrow: 'Careers',
                    heading: 'Build a career you are proud of, outdoors',
                    subheading: 'We are growing and looking for reliable, skilled people who care about doing great work.',
                    ctaLabel: null,
                ),
                $this->html('Roles', <<<'HTML'
<section class="fe-section">
  <div class="fe-container">
    <h2 class="fe-heading">Areas we hire for</h2>
    <ul class="fe-grid-3 fe-list-check">
      <li>Field Technician</li>
      <li>Field Supervisor</li>
      <li>Account Manager</li>
      <li>Sales</li>
      <li>Back-Office Operations</li>
    </ul>
  </div>
</section>
HTML),
                // TODO(WP-06): bloque `form` con el formulario de careers.
            ],
        ];
    }

    private function legal(string $slug, string $title, string $description): array
    {
        return [
            'slug' => $slug,
            'title' => $title,
            'meta_description' => $description,
            'noindex' => true,
            'blocks' => [
                [
                    'type' => 'rich_text',
                    'data' => [
                        'heading' => null,
                        'body' => '<p>Legal text pending: import the exact wording from the Squarespace export (WP-09).</p>',
                    ],
                ],
            ],
        ];
    }

    private function hero(string $eyebrow, string $heading, string $subheading, ?string $ctaLabel = 'Request a Property Assessment', string $ctaUrl = '/contact'): array
    {
        return [
            'type' => 'hero',
            'data' => [
                'eyebrow' => $eyebrow,
                'heading' => $heading,
                'subheading' => $subheading,
                'cta_label' => $ctaLabel,
                'cta_url' => $ctaUrl,
                'secondary_cta_label' => 'Call (954) 514-7295',
                'secondary_cta_url' => 'tel:+19545147295',
            ],
        ];
    }

    private function html(string $label, string $html): array
    {
        return ['type' => 'html', 'data' => ['label' => $label, 'html' => trim($html)]];
    }

    private function cta(string $heading, ?string $body = null): array
    {
        return [
            'type' => 'cta',
            'data' => [
                'heading' => $heading,
                'body' => $body,
                'button_label' => 'Request a Property Assessment',
                'button_url' => '/contact',
                'show_phone' => true,
            ],
        ];
    }
}
