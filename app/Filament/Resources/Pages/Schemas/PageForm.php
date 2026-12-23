<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Blocks\BlockRegistry;
use App\Filament\Components\PageEditor;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
                PageEditor::make()
                    ->identity([
                        TextInput::make('title')
                            ->hiddenLabel()
                            ->placeholder('Page title')
                            ->required()
                            ->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->hiddenLabel()
                            ->placeholder('page-address')
                            ->required()
                            ->maxLength(160)
                            ->unique(ignoreRecord: true)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->prefix('/')
                            ->extraInputAttributes(['title' => 'Page address. Use "'.Page::HOME_SLUG.'" for the homepage (served at /).']),
                    ])
                    ->body([
                        Builder::make('blocks')
                            ->label('Sections')
                            ->blocks(BlockRegistry::make())
                            ->addActionLabel('Add section')
                            // Van juntas arriba, con las de preview.
                            ->collapseAllAction(fn (Action $action): Action => $action->hidden())
                            ->expandAllAction(fn (Action $action): Action => $action->hidden())
                            ->hintActions([
                                Action::make('collapseSections')
                                    ->label('Collapse all')
                                    ->color('gray')
                                    ->alpineClickHandler("\$dispatch('builder-collapse', 'data.blocks')"),
                                Action::make('expandSections')
                                    ->label('Expand all')
                                    ->color('gray')
                                    ->alpineClickHandler("\$dispatch('builder-expand', 'data.blocks')"),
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
                    ])
                    ->seo([
                        TextInput::make('meta_title')
                            ->maxLength(120)
                            ->helperText('Leave empty to use "{Title} | 4-Evergone". Never repeat the brand. Google shows about the first 60 characters.'),
                        Textarea::make('meta_description')
                            ->rows(3)
                            ->maxLength(320)
                            ->helperText('Shown in Google results; about 160 characters fit. Leave empty to use the hero subheading. An HTML hero has none: write it here.'),
                        TextInput::make('canonical_url')->url()->helperText('Only if this page repeats another one: the address Google should index instead.'),
                        TextInput::make('og_image')
                            ->label('Social sharing image URL')
                            ->maxLength(255)
                            ->regex('~^(/(?!/)|https?://)\S*$~i')
                            ->validationMessages(['regex' => 'Use a Media library path like /storage/media/photo.jpg or a full https:// address.'])
                            ->helperText('Leave empty to use the hero image. With an HTML hero, set it here. Best size: 1200×630.'),
                        Select::make('schema_type')
                            ->options([
                                'WebPage' => 'WebPage',
                                'Service' => 'Service',
                                'AboutPage' => 'AboutPage',
                                'ContactPage' => 'ContactPage',
                            ]),
                        Toggle::make('noindex')->label('Hide from search engines (noindex)'),
                    ]),
            ]);
    }
}
