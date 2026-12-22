<?php

namespace Tests\Feature;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Saneador del texto enriquecido. El de las secciones HTML se prueba en SectionCodeTest. */
class HtmlSanitizerTest extends TestCase
{
    private function clean(string $html): string
    {
        return app(HtmlSanitizer::class)->sanitize($html);
    }

    /** @return array<string, array{string, string}> */
    public static function dangerousInput(): array
    {
        return [
            'script tag' => ['<p>Hi</p><script>alert(1)</script>', 'alert(1)'],
            'style tag' => ['<style>body{display:none}</style><p>Hi</p>', 'display:none'],
            'inline style' => ['<p style="position:fixed">Hi</p>', 'style='],
            'onclick' => ['<a href="/contact" onclick="steal()">Go</a>', 'onclick'],
            'javascript url' => ['<a href="javascript:alert(1)">Go</a>', 'javascript:'],
            'data url image' => ['<img src="data:image/svg+xml;base64,PHN2Zz4=" alt="x">', 'data:'],
            'tailwind cdn' => ['<script src="https://cdn.tailwindcss.com"></script><p>Hi</p>', 'cdn.tailwindcss.com'],
            'font link' => ['<link rel="stylesheet" href="https://fonts.googleapis.com/css2"><p>Hi</p>', 'fonts.googleapis.com'],
            'foreign iframe' => ['<iframe src="https://evil.example/embed"></iframe>', 'evil.example'],
            'foreign image' => ['<img src="https://images.squarespace-cdn.com/a.jpg" alt="x">', 'squarespace-cdn'],
            'form' => ['<form action="https://evil.example"><input name="card"></form>', '<form'],
            'svg' => ['<svg onload="alert(1)"><circle r="4"/></svg>', '<svg'],
            'alpine' => ['<div x-data="{open:false}" @click="open=true">Hi</div>', 'x-data'],
        ];
    }

    #[DataProvider('dangerousInput')]
    public function test_dangerous_markup_is_removed(string $input, string $mustNotContain): void
    {
        $this->assertStringNotContainsString($mustNotContain, $this->clean($input));
    }

    public function test_designer_markup_is_kept(): void
    {
        $html = <<<'HTML'
            <section class="fe-section fe-section--muted" id="who-we-serve">
              <div class="fe-container">
                <h2 class="fe-heading">Built for HOA boards</h2>
                <ul class="fe-list-check"><li>Board-ready reports</li></ul>
                <img src="/storage/media/2026/12/lawn.webp" alt="Lawn" width="800" height="600" loading="lazy">
                <a class="fe-btn fe-btn--primary" href="tel:+19545147295">Call</a>
                <a href="/contact" aria-label="Contact us">Contact</a>
                <details><summary>Question?</summary><p>Answer.</p></details>
              </div>
            </section>
            HTML;

        // El saneador codifica algunos caracteres de las URLs (+ → &#43;); el navegador los lee igual.
        $clean = html_entity_decode($this->clean($html));

        foreach ([
            'class="fe-section fe-section--muted"', 'id="who-we-serve"', 'class="fe-heading"', 'fe-list-check',
            'src="/storage/media/2026/12/lawn.webp"', 'width="800"', 'loading="lazy"',
            'href="tel:+19545147295"', 'href="/contact"', 'aria-label="Contact us"', '<details>', '<summary>',
        ] as $expected) {
            $this->assertStringContainsString($expected, $clean);
        }
    }

    public function test_allowed_embeds_are_kept(): void
    {
        $clean = $this->clean('<iframe src="https://www.youtube-nocookie.com/embed/abc" width="560" height="315" allowfullscreen></iframe>');

        $this->assertStringContainsString('src="https://www.youtube-nocookie.com/embed/abc"', $clean);
    }

    public function test_h1_is_demoted_to_h2(): void
    {
        $clean = $this->clean('<h1 class="fe-heading">Title</h1>');

        $this->assertStringNotContainsString('<h1', $clean);
        $this->assertStringContainsString('<h2 class="fe-heading">Title</h2>', $clean);
    }
}
