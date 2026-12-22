<?php

namespace App\Filament\Blocks;

use App\Filament\Components\SectionWorkspace;
use Filament\Forms\Components\Builder\Block;

use function Filament\Support\generate_icon_html;

/**
 * Lista de bloques disponibles en el editor de páginas (ADR-0002).
 *
 * Para agregar un bloque:
 *  1. Crea una clase en este directorio con `public static function make(): Block`
 *     y la constante TYPE (el nombre que se guarda en el JSON).
 *  2. Crea la vista resources/views/blocks/{TYPE}.blade.php (recibe $data).
 *  3. Agrégalo a self::BLOCKS.
 */
class BlockRegistry
{
    /** @var list<class-string> */
    public const BLOCKS = [
        HeroBlock::class,
        HtmlBlock::class,
        RichTextBlock::class,
        StatsBlock::class,
        FeatureGridBlock::class,
        StepsBlock::class,
        ComparisonBlock::class,
        CaseStudyBlock::class,
        BeforeAfterBlock::class,
        TestimonialsBlock::class,
        FaqBlock::class,
        ServiceAreaBlock::class,
        VideoBlock::class,
        CtaBlock::class,
        // TODO(WP-06): FormBlock (assessment / careers).
    ];

    /** @return list<Block> */
    public static function make(): array
    {
        return array_map(function (string $class): Block {
            $block = $class::make();

            // Todos los bloques tienen Edit / Split / Preview (ADR-0019).
            return $block->schema([
                SectionWorkspace::make($class::TYPE)->schema($block->getDefaultChildComponents()),
            ]);
        }, self::BLOCKS);
    }

    /** Nombre e icono (HTML) de cada tipo. @return array<string, array{label: string, icon: string}> */
    public static function catalog(): array
    {
        $catalog = [];

        foreach (self::BLOCKS as $class) {
            $block = $class::make();
            $catalog[$class::TYPE] = [
                'label' => (string) $block->getLabel(),
                'icon' => (string) generate_icon_html($block->getIcon())?->toHtml(),
            ];
        }

        return $catalog;
    }

    /** @return list<string> */
    public static function types(): array
    {
        return array_map(fn (string $block) => $block::TYPE, self::BLOCKS);
    }
}
