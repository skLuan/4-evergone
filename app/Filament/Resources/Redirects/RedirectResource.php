<?php

namespace App\Filament\Resources\Redirects;

use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Models\Page;
use App\Models\Redirect;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Redirecciones del sitio (ADR-0006). Solo admin (RedirectPolicy). */
class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static ?string $recordTitleAttribute = 'from_path';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('from_path')
                    ->label('Old address')
                    ->placeholder('/old-page')
                    ->helperText('Paste the path or the full old URL. Anything after "?" is ignored.')
                    ->required()
                    ->maxLength(255)
                    ->rule(fn (?Redirect $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        $path = Redirect::pathFromInput((string) $value);

                        if (Redirect::isReserved($path)) {
                            $fail('This address is used by the site and can’t be redirected.');
                        } elseif (Redirect::query()->whereKeyNot($record?->getKey())->where('from_path', $path)->exists()) {
                            $fail('This address already has a redirect.');
                        } elseif (self::isLivePage($path)) {
                            $fail('A published page lives at this address. Unpublish it or change its slug first.');
                        }
                    }),
                TextInput::make('to_path')
                    ->label('New address')
                    ->placeholder('/new-page')
                    ->helperText('A page path like /contact, or a full https:// address.')
                    ->required()
                    ->maxLength(500)
                    ->regex('~^(/(?!/)|https?://)\S*$~i')
                    ->validationMessages(['regex' => 'Use a page path like /contact or a full https:// address.'])
                    ->rule(fn (Get $get, ?Redirect $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        if (filled($get('from_path')) && Redirect::wouldLoop((string) $get('from_path'), (string) $value, $record?->getKey())) {
                            $fail('This would send visitors in a loop.');
                        }
                    }),
                Select::make('status_code')
                    ->label('Type')
                    ->options([301 => 'Permanent (301)', 302 => 'Temporary (302)'])
                    ->default(301)
                    ->required()
                    ->selectablePlaceholder(false)
                    ->helperText('Use permanent when the page moved for good: search engines pass its ranking to the new address.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('from_path')
            ->columns([
                TextColumn::make('from_path')->label('Old address')->searchable()->sortable()->wrap(),
                TextColumn::make('to_path')->label('New address')->searchable()->wrap(),
                TextColumn::make('status_code')->label('Type')->badge()->color('gray'),
                TextColumn::make('hits')->label('Visits')->numeric()->sortable(),
                TextColumn::make('updated_at')->since()->sortable()->label('Updated'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRedirects::route('/'),
        ];
    }

    /** "/home" no cuenta: la home vive en "/". */
    private static function isLivePage(string $path): bool
    {
        return $path !== '/'.Page::HOME_SLUG
            && Page::query()->published()->where('slug', ltrim($path, '/'))->exists();
    }
}
