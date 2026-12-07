<?php

namespace App\Filament\Support;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Support\Phone;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One way to show a member everywhere in the admin: the name on top, the phone number under it
 * (always left-to-right, so Arabic pages don't flip the "+"), linked to the member's page.
 */
class Member
{
    /** Table column. $relation is the record's member relation ("user"), or null when the rows are members. */
    public static function column(?string $relation = 'user', ?string $label = null): TextColumn
    {
        $member = fn (Model $record): ?User => $relation ? $record->{$relation} : $record;

        return TextColumn::make($relation ? "{$relation}_member" : 'member')
            ->label($label ?? __('admin.f.member'))
            ->state(fn (Model $record) => self::name($member($record)))
            ->description(fn (Model $record) => self::hasName($member($record)) ? Phone::display($member($record)?->phone) : null)
            ->icon('heroicon-m-user-circle')
            ->iconColor('gray')
            ->weight('medium')
            ->placeholder(__('admin.common.none'))
            ->url(fn (Model $record) => ($u = $member($record)) ? UserResource::getUrl('view', ['record' => $u]) : null)
            ->searchable(query: function (Builder $query, string $search) use ($relation): Builder {
                // "01142036896", "+20 114 203 6896" and "1142036896" all find "+201142036896".
                $digits = ltrim(preg_replace('/\D/', '', $search), '0');
                $match = fn (Builder $q) => $q->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->when(strlen($digits) >= 3, fn ($q) => $q->orWhere('phone', 'like', "%{$digits}%")));

                return $relation ? $query->whereHas($relation, $match) : $match($query);
            });
    }

    /** Infolist entry (same look on view pages). */
    public static function entry(?string $relation = 'user', ?string $label = null): TextEntry
    {
        $member = fn (Model $record): ?User => $relation ? $record->{$relation} : $record;

        return TextEntry::make($relation ? "{$relation}_member" : 'member')
            ->label($label ?? __('admin.f.member'))
            ->state(fn (Model $record) => self::name($member($record)))
            ->helperText(fn (Model $record) => self::hasName($member($record)) ? Phone::display($member($record)?->phone) : null)
            ->icon('heroicon-m-user-circle')
            ->weight('medium')
            ->placeholder(__('admin.common.none'))
            ->url(fn (Model $record) => ($u = $member($record)) ? UserResource::getUrl('view', ['record' => $u]) : null);
    }

    /** "Name", or the number when there is no name yet. */
    public static function label(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        return self::hasName($user) ? $user->name.' · '.Phone::display($user->phone) : (Phone::display($user->phone) ?? $user->email);
    }

    private static function name(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        return self::hasName($user) ? $user->name : (Phone::display($user->phone) ?? $user->email ?? '#'.$user->id);
    }

    private static function hasName(?User $user): bool
    {
        return filled($user?->name);
    }
}
