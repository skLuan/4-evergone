<?php

namespace Tests\Feature;

use App\Support\SectionCode;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Las secciones de ejemplo de docs/designers/sections/ se pegan tal cual en un bloque HTML:
 * no deben generar avisos en el editor ni usar clases fe-* que no existen.
 */
class DesignerSectionsTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function sections(): array
    {
        $files = glob(dirname(__DIR__, 2).'/docs/designers/sections/*.html') ?: [];

        return array_combine(array_map(basename(...), $files), array_map(fn (string $file): array => [$file], $files));
    }

    #[DataProvider('sections')]
    public function test_section_parses_without_warnings(string $file): void
    {
        $code = SectionCode::parse(file_get_contents($file));

        $this->assertSame([], $code->warnings);
        $this->assertNotSame('', $code->html);
        $this->assertStringNotContainsString('<h1', $code->html);
    }

    #[DataProvider('sections')]
    public function test_section_only_uses_fe_classes_from_the_brief(string $file): void
    {
        preg_match_all('/`(fe-[a-z0-9_-]+)`/', file_get_contents(dirname(__DIR__, 2).'/docs/designers/brief.md'), $brief);
        preg_match_all('/\b(fe-[a-z0-9_-]+)/', file_get_contents($file), $used);

        $this->assertSame([], array_values(array_diff(array_unique($used[1]), $brief[1])));
    }

    public function test_there_is_at_least_one_section(): void
    {
        $this->assertNotEmpty(self::sections());
    }
}
