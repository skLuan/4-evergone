<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    use SendsInvitations;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('invite')
                ->label('Send invitation link')
                ->icon('heroicon-o-envelope')
                ->color('gray')
                ->action(fn () => $this->invite($this->getRecord())),
            DeleteAction::make(),
        ];
    }
}
