<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** Server-side guard for what the form hides: only super-admins change roles, nobody changes their own role or status. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var User $me */
        $me = auth()->user();
        if (! $me->isSuperAdmin() || $this->record->is($me)) {
            unset($data['role']);
        }
        if ($this->record->is($me) || ($this->record->isAdmin() && ! $me->isSuperAdmin())) {
            unset($data['is_active']);
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return UserResource::getUrl('view', ['record' => $this->record]);
    }
}
