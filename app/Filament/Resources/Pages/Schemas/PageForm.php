<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Blocks\BlockRegistry;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/** Sin campo de estado: publicar es una acción de admin en EditPage (ADR-0014). */
class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make('Page')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Content')
                            ->icon('heroicon-o-squares-2x2')
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('title')
                                            ->required()
                                            ->maxLength(160)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (Set $set, ?string $state, string $operation): void {
                                                if ($operation === 'create') {
                                                    $set('slug', Str::slug((string) $state));
                                                }
                                            }),
                                        TextInput::make('slug')
                                            ->required()
                                            ->maxLength(160)
                                            ->unique(ignoreRecord: true)
                                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                            ->prefix('/')
                                            ->helperText('Use "'.Page::HOME_SLUG.'" for the homepage (served at /).'),
                                    ]),
                                Builder::make('blocks')
                                    ->label('Page body')
                                    ->blocks(BlockRegistry::make())
                                    ->addActionLabel('Add block')
                                    ->hintActions([
                                        Action::make('previewAll')
                                            ->label('Preview all')
                                            ->icon('heroicon-o-eye')
                                            ->alpineClickHandler("\$dispatch('builder-expand', 'data.blocks'); \$dispatch('section-mode-all', 'preview')"),
                                        Action::make('editAll')
                                            ->label('Edit all')
                                            ->icon('heroicon-o-pencil-square')
                                            ->alpineClickHandler("\$dispatch('section-mode-all', 'edit')"),
                                    ])
                                    ->extraItemActions([
                                        Action::make('togglePreview')
                                            ->label('Show or hide the preview')
                                            ->icon('heroicon-o-eye')
                                            ->color('gray')
                                            ->iconButton()
                                            ->alpineClickHandler('toggleSectionPreview($el)'),
                                    ])
                                    ->collapsible()
                                    ->cloneable()
                                    ->blockNumbers(false)
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('SEO')
                            ->icon('heroicon-o-magnifying-glass')
                            ->schema([
                                TextInput::make('meta_title')
                                    ->maxLength(120)
                                    ->helperText('Leave empty to use "{Title} | 4-Evergone". Never repeat the brand. Google shows about the first 60 characters.'),
                                Textarea::make('meta_description')
                                    ->rows(3)
                                    ->maxLength(320),
                                TextInput::make('canonical_url')->url(),
                                TextInput::make('og_image')->label('Open Graph image URL'),
                                Select::make('schema_type')
                                    ->options([
                                        'WebPage' => 'WebPage',
                                        'Service' => 'Service',
                                        'AboutPage' => 'AboutPage',
                                        'ContactPage' => 'ContactPage',
                                    ]),
                                Toggle::make('noindex')->label('Hide from search engines (noindex)'),
                            ]),
                    ]),
            ]);
    }
}
