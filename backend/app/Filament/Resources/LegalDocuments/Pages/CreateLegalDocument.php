<?php

namespace App\Filament\Resources\LegalDocuments\Pages;

use App\Filament\Resources\LegalDocuments\LegalDocumentResource;
use App\Models\LegalDocument;
use Filament\Resources\Pages\CreateRecord;

/** A new version is always a draft numbered after the latest version of its type. */
class CreateLegalDocument extends CreateRecord
{
    protected static string $resource = LegalDocumentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['version'] = (int) LegalDocument::where('type', $data['type'])->max('version') + 1;
        $data['published_at'] = null;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return LegalDocumentResource::getUrl('view', ['record' => $this->record]);
    }
}
