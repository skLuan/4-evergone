<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * El brief de diseñadores es el contrato de la librería fe-* (ADR-0003, AGENTS.md regla 8):
 * toda clase fe-* del CSS debe estar en el brief, toda clase del brief debe existir en el CSS
 * y la guía de estilos debe mostrarlas todas.
 */
class DesignerBriefTest extends TestCase
{
    /** @return list<string> */
    private function classesIn(string $path, string $pattern): array
    {
        preg_match_all($pattern, file_get_contents(dirname(__DIR__, 2).'/'.$path), $matches);

        $classes = array_values(array_unique($matches[1]));
        sort($classes);

        return $classes;
    }

    public function test_brief_and_css_define_the_same_fe_classes(): void
    {
        $css = $this->classesIn('resources/css/app.css', '/\.(fe-[a-z0-9_-]+)/');
        $brief = $this->classesIn('docs/designers/brief.md', '/`(fe-[a-z0-9_-]+)`/');

        $this->assertSame([], array_values(array_diff($css, $brief)), 'Classes in app.css missing from the brief.');
        $this->assertSame([], array_values(array_diff($brief, $css)), 'Classes in the brief missing from app.css.');
    }

    public function test_styleguide_shows_every_fe_class(): void
    {
        $css = $this->classesIn('resources/css/app.css', '/\.(fe-[a-z0-9_-]+)/');
        $styleguide = file_get_contents(dirname(__DIR__, 2).'/resources/views/styleguide.blade.php');

        foreach ($css as $class) {
            $this->assertMatchesRegularExpression('/class="[^"]*\b'.preg_quote($class, '/').'(?![\w-])/', $styleguide, "{$class} is not shown in /_styleguide.");
        }
    }
}
