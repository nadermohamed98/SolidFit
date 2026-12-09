<?php

namespace App\Filament\Resources\Teams;

use App\Filament\Resources\Teams\Pages\ListTeams;
use App\Filament\Support\Member;
use App\Models\AiUsage;
use App\Models\Team;
use App\Services\Billing\EntitlementService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Coach Bundle: every coach's teams, how full they are and what their AI costs. Read-only. */
class TeamResource extends Resource
{
    protected static ?string $model = Team::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.members');
    }

    public static function getModelLabel(): string
    {
        return __('admin.teams.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.teams.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['coach', 'players'])->withCount('players'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('admin.teams.f.name'))->weight('medium')->searchable()
                    ->description(fn (Team $r) => $r->sportLabel().' · '.$r->phaseLabel()),
                Member::column('coach', __('admin.teams.f.coach')),
                TextColumn::make('players_count')->label(__('admin.teams.f.players'))->sortable()
                    ->state(function (Team $r) {
                        $limit = app(EntitlementService::class)->limit($r->coach, 'team_players');
                        $used = app(EntitlementService::class)->activePlayers($r->coach);

                        return $r->players_count.' · '.__('admin.teams.coach_total', ['used' => $used, 'limit' => $limit ?? '—']);
                    })
                    ->description(fn (Team $r) => $r->players->take(6)->pluck('name')->join('، ').($r->players_count > 6 ? '…' : ''))
                    ->wrap(),
                TextColumn::make('plan')->label(__('admin.teams.f.plan'))->badge()
                    ->state(fn (Team $r) => ($p = app(EntitlementService::class)->planFor($r->coach))->isCoach() ? $p->name() : __('admin.teams.expired'))
                    ->color(fn (Team $r) => app(EntitlementService::class)->isActiveCoach($r->coach) ? 'success' : 'danger'),
                TextColumn::make('ai_cost')->label(__('admin.teams.f.ai_cost'))
                    ->state(fn (Team $r) => '$'.number_format((float) AiUsage::where('billed_to_user_id', $r->coach_id)->where('created_at', '>=', now()->startOfMonth())->sum('cost_usd'), 2))
                    ->tooltip(__('admin.teams.ai_cost_help')),
                TextColumn::make('created_at')->label(__('admin.teams.f.created'))->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('sport')->label(__('admin.teams.f.sport'))
                    ->options(collect(config('sports.sports'))->map(fn ($s) => $s['label'][app()->getLocale()] ?? $s['label']['en'])->all()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTeams::route('/')];
    }
}
