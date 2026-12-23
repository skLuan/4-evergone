<?php

namespace Tests\Feature;

use App\Support\SectionCode;
use App\Support\SectionCss;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Separar y limpiar el código de una sección (ADR-0015). */
class SectionCodeTest extends TestCase
{
    private const SCOPE = '[data-section="s1"]';

    public function test_one_paste_is_split_into_css_html_and_js(): void
    {
        $code = SectionCode::parse("<style>.card { color: red }</style>\r\n<!-- note --><section class=\"fe-section\">Hi</section>\n<script>\nsection.classList.add('on');\n</script>");

        $this->assertSame('[data-section="s1"] .card{color: red}', $code->css);
        $this->assertSame('<section class="fe-section">Hi</section>', $code->html);
        $this->assertSame("section.classList.add('on');", $code->js);
        $this->assertSame([], $code->libraries);
        $this->assertSame([], $code->warnings);
    }

    public function test_a_full_html_document_from_an_ai_keeps_only_the_section(): void
    {
        $code = SectionCode::parse('<!DOCTYPE html><html><head><title>Demo</title><meta charset="utf-8"><style>p{margin:0}</style></head><body><p>Hi</p></body></html>');

        $this->assertSame('<p>Hi</p>', $code->html);
        $this->assertStringContainsString('p{margin:0}', $code->css);
    }

    /** @return array<string, array{string, string}> */
    public static function selectors(): array
    {
        $s = self::SCOPE;

        return [
            'class' => ['.card{a:b}', "{$s} .card{a:b}"],
            'list' => ['h2, .a:is(.b, .c){a:b}', "{$s} h2, {$s} .a:is(.b, .c){a:b}"],
            'elementor selector' => ['selector{a:b} selector:hover .x{a:b}', "{$s}{a:b}\n{$s}:hover .x{a:b}"],
            'selector inside a name is not the section' => ['.selector-box{a:b}', "{$s} .selector-box{a:b}"],
            'root, html and body' => [':root{--x:1} html body{a:b} body .x{a:b}', "{$s}{--x:1}\n{$s}{a:b}\n{$s} .x{a:b}"],
            'js class on html' => ['.js .card{opacity:0}', ".js {$s} .card{opacity:0}"],
            'media' => ['@media (min-width:1px){h2{a:b}}', "@media (min-width:1px){{$s} h2{a:b}}"],
            'keyframes stay global' => ['@keyframes up{from{a:b}to{a:c}}', '@keyframes up{from{a:b}to{a:c}}'],
            'nested rules' => ['.a{.b{c:d}&:hover{c:e}}', "{$s} .a{.b{c:d}&:hover{c:e}}"],
            'braces in strings' => ['.a::after{content:"}{"} .b{a:b}', "{$s} .a::after{content:\"}{\"}\n{$s} .b{a:b}"],
            'comments' => ['/* h1{ */.a{b:c}/* } */', "{$s} .a{b:c}"],
            'stray brace' => ['} .a{b:c}', "{$s} .a{b:c}"],
            'attribute with comma' => ['[data-x="a,b"]{c:d}', "{$s} [data-x=\"a,b\"]{c:d}"],
            'data image' => ['.a{background:url(data:image/png;base64,AA==)}', "{$s} .a{background:url(data:image/png;base64,AA==)}"],
            'library image' => ['.a{background:url("/storage/x.webp")}', "{$s} .a{background:url(\"/storage/x.webp\")}"],
        ];
    }

    #[DataProvider('selectors')]
    public function test_css_only_reaches_its_section(string $css, string $expected): void
    {
        $this->assertSame($expected, SectionCss::scope($css, self::SCOPE)['css']);
    }

    public function test_css_drops_imports_and_external_files_with_a_warning(): void
    {
        $result = SectionCss::scope('@import url("https://fonts.googleapis.com/css2?family=X;y"); .a{background:url(https://evil.example/a.png)}', self::SCOPE);

        $this->assertStringNotContainsString('googleapis', $result['css']);
        $this->assertStringNotContainsString('evil.example', $result['css']);
        $this->assertStringContainsString('@import', implode(' ', $result['warnings']));
        $this->assertStringContainsString('https://evil.example/a.png', implode(' ', $result['warnings']));
    }

    public function test_libraries_come_from_our_domain_in_loading_order(): void
    {
        $code = SectionCode::parse(<<<'HTML'
            <div class="box">x</div>
            <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
            <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
            <script src="https://evil.example/x.js"></script>
            <script>gsap.to('.box', { x: 10 });</script>
            HTML);

        $this->assertSame(['gsap', 'ScrollTrigger'], $code->libraries);
        $this->assertStringContainsString('/build/vendor/gsap.min.js', $code->libraryUrls()[0]);
        $this->assertStringNotContainsString('cdn', implode(' ', $code->libraryUrls()));
        $this->assertCount(1, $code->warnings);
        $this->assertStringContainsString('evil.example', $code->warnings[0]);

        // Sin la etiqueta del CDN también se reconoce por el uso.
        $this->assertSame(['gsap', 'ScrollTrigger'], SectionCode::parse('<script>gsap.to(section, { scrollTrigger: section });</script>')->libraries);
        $this->assertSame([], SectionCode::parse('<p>No script</p>')->libraries);
    }

    public function test_script_cannot_close_its_tag(): void
    {
        $code = SectionCode::parse("<script>const a = '<!-- <script>';</script><p>after</p>");

        $this->assertStringNotContainsString('<!--', $code->runnableJs());
        $this->assertStringContainsString('<p>after</p>', $code->html);
        $this->assertSame(0, substr_count(strtolower($code->runnableJs()), '</script'));
    }

    public function test_markup_for_animations_is_kept(): void
    {
        $html = SectionCode::parse('<div data-delay="2" aria-expanded="false" style="--i:1"><button type="button">Go</button><canvas></canvas><svg viewBox="0 0 10 10"><path d="M0 0h1" stroke-width="2"></path></svg><video src="/storage/a.mp4" autoplay muted loop playsinline></video></div>')->html;

        foreach (['data-delay="2"', 'aria-expanded="false"', 'style="--i:1"', '<button type="button">', '<canvas>', 'viewbox="0 0 10 10"', 'stroke-width="2"', 'src="/storage/a.mp4"', 'autoplay', 'playsinline'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
    }

    /** @return array<string, array{string, string, string}> código, lo que no debe quedar, aviso */
    public static function removed(): array
    {
        return [
            'onclick' => ['<a href="/x" onclick="steal()">Go</a>', 'steal', 'onclick'],
            'javascript url' => ['<a href="javascript:steal()">Go</a>', 'steal', 'javascript:'],
            'form' => ['<form action="https://evil.example"><input name="card"></form>', '<form', 'Forms'],
            'h1' => ['<h1>Title</h1>', '<h1', '<h1>'],
            'font link' => ['<link href="https://fonts.googleapis.com/css2" rel="stylesheet">', 'googleapis', '<link>'],
            'foreign image' => ['<img alt="x" src="https://images.squarespace-cdn.com/a.jpg">', 'squarespace', 'squarespace-cdn.com/a.jpg'],
            'foreign iframe' => ['<iframe src="https://evil.example/"></iframe>', 'evil', 'evil.example'],
            'svg handler' => ['<svg onload="steal()"><circle r="4"></circle></svg>', 'steal', 'onclick'],
            'unclosed script' => ['<p>Hi</p><script>steal()', 'steal', 'not closed'],
            'json script' => ['<script type="application/ld+json">{"steal":1}</script>', 'steal', 'only JavaScript'],
        ];
    }

    #[DataProvider('removed')]
    public function test_removed_code_is_explained(string $code, string $mustNotContain, string $warning): void
    {
        $result = SectionCode::parse($code);

        $this->assertStringNotContainsString($mustNotContain, $result->html.$result->js);
        $this->assertStringContainsString($warning, implode(' ', $result->warnings));
    }

    public function test_only_the_sanitized_code_reaches_a_view(): void
    {
        foreach (glob(resource_path('views/{,*/,*/*/}*.blade.php'), GLOB_BRACE) as $file) {
            $this->assertDoesNotMatchRegularExpression('~\{!!\s*\$data\[~', file_get_contents($file), "{$file} prints block data without SectionCode.");
        }
    }
}
