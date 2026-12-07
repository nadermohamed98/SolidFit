<?php

namespace App\Filament\Resources\Foods\Pages;

use App\Filament\Resources\Foods\FoodResource;
use Filament\Resources\Pages\EditRecord;

/** No delete: past meal plans reference foods. Switch a food off with "Active" instead. */
class EditFood extends EditRecord
{
    protected static string $resource = FoodResource::class;
}
