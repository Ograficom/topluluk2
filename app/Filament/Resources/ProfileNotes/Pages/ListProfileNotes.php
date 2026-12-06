<?php

namespace App\Filament\Resources\ProfileNotes\Pages;

use App\Filament\Resources\ProfileNotes\ProfileNoteResource;
use Filament\Resources\Pages\ListRecords;

class ListProfileNotes extends ListRecords
{
    protected static string $resource = ProfileNoteResource::class;
}
