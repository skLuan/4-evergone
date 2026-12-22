<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\CreateRecord;

/** Toda página nace como borrador; se publica desde EditPage. */
class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Draft created';
    }
}
