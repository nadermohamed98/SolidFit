<?php

namespace App\Filament\Resources\LegalDocuments\Pages;

use App\Filament\Resources\LegalDocuments\LegalDocumentResource;
use Filament\Resources\Pages\EditRecord;

class EditLegalDocument extends EditRecord
{
    protected static string $resource = LegalDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [LegalDocumentResource::publishAction()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['type'], $data['version'], $data['published_at']);

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return LegalDocumentResource::getUrl('view', ['record' => $this->record]);
    }
}
