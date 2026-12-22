<?php

namespace App\Filament\Components;

use App\Filament\Blocks\BlockRegistry;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Schemas\Components\Component;

/**
 * Editor de una página: barra fija con el título, la dirección y las acciones, las secciones, y los
 * paneles movibles de SEO y capas (ADR-0021). JS: resources/js/admin/page-editor.js.
 *
 * La barra va dentro del formulario, así que la página que lo use oculta la cabecera de Filament.
 */
class PageEditor extends Component
{
    protected string $view = 'filament.page-editor';

    public static function make(): static
    {
        $static = app(static::class);
        $static->configure();

        return $static;
    }

    /** @param  array<Component>  $components */
    public function identity(array $components): static
    {
        return $this->childComponents($components, 'identity');
    }

    /** @param  array<Component>  $components */
    public function body(array $components): static
    {
        return $this->childComponents($components, 'body');
    }

    /** @param  array<Component>  $components */
    public function seo(array $components): static
    {
        return $this->childComponents($components, 'seo');
    }

    /** Botones que abren los paneles, para la barra. @return list<Action> */
    public static function panelActions(): array
    {
        return [
            Action::make('layers')
                ->color('gray')
                ->icon('heroicon-o-square-3-stack-3d')
                ->alpineClickHandler("\$dispatch('page-panel', 'layers')"),
            Action::make('seo')
                ->label('SEO')
                ->color('gray')
                ->icon('heroicon-o-magnifying-glass')
                ->alpineClickHandler("\$dispatch('page-panel', 'seo')"),
        ];
    }

    public function getSectionsField(): Builder
    {
        return collect($this->getChildSchema('body')->getComponents())->firstOrFail(fn (mixed $component): bool => $component instanceof Builder);
    }

    /** Nombre e icono de cada tipo de sección. @return array<string, array{label: string, icon: string}> */
    public function getSectionTypes(): array
    {
        return BlockRegistry::catalog();
    }
}
