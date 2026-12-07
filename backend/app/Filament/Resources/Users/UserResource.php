<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\RelationManagers\MealPlansRelationManager;
use App\Filament\Resources\Users\RelationManagers\SubscriptionsRelationManager;
use App\Filament\Support\Labels;
use App\Filament\Support\Member;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.members');
    }

    public static function getModelLabel(): string
    {
        return __('admin.users.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.users.plural');
    }

    public static function getRecordTitle($record): string
    {
        return $record ? ($record->name ?: Phone::display($record->phone) ?: $record->email ?: '#'.$record->id) : '';
    }

    public static function canCreate(): bool
    {
        return false; // members sign up with their phone
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        $superAdmin = fn () => (bool) auth()->user()?->isSuperAdmin();
        $notSelf = fn (?User $record) => $record?->id !== auth()->id();

        return $schema->components([
            Section::make(__('admin.users.sections.account'))->columnSpanFull()->schema([
                Grid::make(2)->schema([
                    TextInput::make('name')->label(__('admin.f.name'))->maxLength(80),
                    TextInput::make('phone')->label(__('admin.f.phone'))->disabled()->dehydrated(false)
                        ->formatStateUsing(fn (?string $state) => Phone::pretty($state))
                        ->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('email')->label(__('admin.f.email'))->email()->unique(ignoreRecord: true),
                    Select::make('locale')->label(__('admin.f.locale'))->options(['ar' => 'العربية', 'en' => 'English'])->required(),
                    Select::make('role')->label(__('admin.f.role'))->options(Labels::options('role'))->required()
                        ->visible($superAdmin)
                        ->disabled(fn (?User $record) => ! $notSelf($record)),
                    Toggle::make('is_active')->label(__('admin.f.is_active'))->inline(false)
                        ->disabled(fn (?User $record) => ! $notSelf($record) || ($record?->isAdmin() && ! $superAdmin())),
                ]),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $none = __('admin.common.none');

        return $schema->components([
            Section::make(__('admin.users.sections.account'))->columns(4)->schema([
                TextEntry::make('name')->label(__('admin.f.name'))->placeholder($none),
                TextEntry::make('phone')->label(__('admin.f.phone'))->placeholder($none)
                    ->formatStateUsing(fn (?string $state) => Phone::display($state))
                    ->copyable()->copyableState(fn (User $record) => $record->phone),
                TextEntry::make('email')->label(__('admin.f.email'))->placeholder($none),
                TextEntry::make('role')->label(__('admin.f.role'))->badge()->formatStateUsing(fn ($state) => Labels::value('role', $state)),
                TextEntry::make('locale')->label(__('admin.f.locale'))->formatStateUsing(fn ($state) => $state === 'ar' ? 'العربية' : 'English'),
                TextEntry::make('created_at')->label(__('admin.f.created_at'))->dateTime(),
                TextEntry::make('last_login_at')->label(__('admin.f.last_login_at'))->since()->placeholder(__('admin.common.never')),
                IconEntry::make('is_active')->label(__('admin.f.is_active'))->boolean(),
            ]),
            Section::make(__('admin.users.sections.plan'))->columns(2)->schema([
                TextEntry::make('plan')->label(__('admin.f.plan'))->badge()
                    ->state(fn (User $record) => app(EntitlementService::class)->planFor($record)->name())
                    ->color(fn (User $record) => app(EntitlementService::class)->planFor($record)->isFree() ? 'gray' : 'primary'),
                TextEntry::make('plan_ends')->label(__('admin.f.plan_ends'))
                    ->state(fn (User $record) => app(EntitlementService::class)->activeUntil($record))
                    ->dateTime()->placeholder($none),
            ]),
            Section::make(__('admin.users.sections.profile'))->columns(4)
                ->description(fn (User $record) => $record->profile ? null : __('admin.users.no_profile'))
                ->schema([
                    TextEntry::make('profile.sex')->label(__('admin.f.sex'))->formatStateUsing(fn ($state) => Labels::value('sex', $state))->placeholder($none),
                    TextEntry::make('age')->label(__('admin.f.age'))->state(fn (User $record) => $record->profile?->age())->placeholder($none),
                    TextEntry::make('profile.height_cm')->label(__('admin.f.height_cm'))->placeholder($none),
                    TextEntry::make('profile.goal')->label(__('admin.f.goal'))->formatStateUsing(fn ($state) => Labels::value('goal', $state))->placeholder($none),
                    TextEntry::make('profile.activity_level')->label(__('admin.f.activity_level'))->formatStateUsing(fn ($state) => Labels::value('activity_level', $state))->placeholder($none),
                    TextEntry::make('profile.training_days_per_week')->label(__('admin.f.training_days'))->placeholder($none),
                    TextEntry::make('profile.training_location')->label(__('admin.f.training_location'))->formatStateUsing(fn ($state) => Labels::value('training_location', $state))->placeholder($none),
                    TextEntry::make('profile.meals_per_day')->label(__('admin.f.meals_per_day'))->placeholder($none),
                    TextEntry::make('profile.monthly_food_budget_egp')->label(__('admin.f.budget'))->numeric()->placeholder($none),
                    IconEntry::make('onboarded')->label(__('admin.f.onboarded'))->boolean()->state(fn (User $record) => $record->isOnboarded()),
                ]),
            Section::make(__('admin.users.sections.inbody'))->columns(4)
                ->description(fn (User $record) => $record->latestInbodyScan ? null : __('admin.users.no_inbody'))
                ->schema([
                    TextEntry::make('latestInbodyScan.measured_on')->label(__('admin.f.measured_on'))->date()->placeholder($none),
                    TextEntry::make('latestInbodyScan.weight_kg')->label(__('admin.f.weight_kg'))->placeholder($none),
                    TextEntry::make('body_fat')->label(__('admin.f.body_fat'))
                        ->state(fn (User $record) => $record->latestInbodyScan?->bodyFatPercent())->numeric(1)->placeholder($none),
                    TextEntry::make('latestInbodyScan.skeletal_muscle_mass_kg')->label(__('admin.f.muscle_kg'))->placeholder($none),
                ]),
            Section::make(__('admin.users.sections.health'))->columns(1)->schema([
                TextEntry::make('flags')->label(__('admin.f.flags'))->badge()->color('warning')
                    ->state(fn (User $record) => collect($record->healthScreening?->activeFlags() ?? [])->map(fn ($f) => Labels::value('flags', $f))->all())
                    ->placeholder(__('admin.users.no_flags')),
                TextEntry::make('healthScreening.medications')->label(__('admin.f.medications'))->placeholder($none),
                TextEntry::make('healthScreening.other_allergies')->label(__('admin.f.other_allergies'))->placeholder($none),
            ]),
            Section::make(__('admin.users.sections.foods'))->columns(3)->collapsed()->schema(
                collect(['like' => 'likes', 'dislike' => 'dislikes', 'allergy' => 'allergies'])->map(
                    fn (string $label, string $type) => TextEntry::make("prefs_{$type}")->label(__("admin.f.{$label}"))->badge()
                        ->color($type === 'like' ? 'success' : ($type === 'allergy' ? 'danger' : 'gray'))
                        ->state(fn (User $record) => $record->foodPreferences->where('type', $type)->map(fn ($p) => $p->food?->name())->filter()->values()->all())
                        ->placeholder($none)
                )->values()->all()
            ),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['activeSubscription.plan', 'profile']))
            ->columns([
                Member::column(null),
                TextColumn::make('email')->label(__('admin.f.email'))->searchable()->placeholder(__('admin.common.none'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('plan')->label(__('admin.f.plan'))->badge()
                    ->state(fn (User $user) => $user->activeSubscription?->plan?->name() ?? __('admin.common.free'))
                    ->color(fn (User $user) => $user->activeSubscription ? 'primary' : 'gray'),
                TextColumn::make('role')->label(__('admin.f.role'))->badge()
                    ->formatStateUsing(fn ($state) => Labels::value('role', $state))
                    ->color(fn ($state) => $state === User::ROLE_USER ? 'gray' : 'info')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('onboarded')->label(__('admin.f.onboarded'))->boolean()
                    ->state(fn (User $user) => $user->profile?->onboarding_completed_at !== null),
                IconColumn::make('is_active')->label(__('admin.f.is_active'))->boolean(),
                TextColumn::make('created_at')->label(__('admin.f.created_at'))->date()->sortable(),
                TextColumn::make('last_login_at')->label(__('admin.f.last_login_at'))->since()->sortable()->placeholder(__('admin.common.never')),
            ])
            ->filters([
                Filter::make('pro')->label(__('admin.users.filters.pro_only'))
                    ->query(fn (Builder $query) => $query->whereHas('subscriptions', fn ($s) => $s->current()->whereHas('plan', fn ($p) => $p->where('key', '!=', Plan::FREE)))),
                TernaryFilter::make('onboarded')->label(__('admin.users.filters.onboarded'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('profile', fn ($p) => $p->whereNotNull('onboarding_completed_at')),
                        false: fn (Builder $query) => $query->whereDoesntHave('profile', fn ($p) => $p->whereNotNull('onboarding_completed_at')),
                    ),
                TernaryFilter::make('is_active')->label(__('admin.users.filters.active')),
                SelectFilter::make('role')->label(__('admin.f.role'))->options(Labels::options('role')),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([EditAction::make(), ...UserActions::all()]),
            ]);
    }

    public static function getRelations(): array
    {
        return [SubscriptionsRelationManager::class, MealPlansRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'view' => ViewUser::route('/{record}'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
