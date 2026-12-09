<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_USER = 'user';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SUPER_ADMIN = 'super_admin';

    protected $fillable = [
        'name', 'phone', 'phone_verified_at', 'email', 'password', 'role', 'locale', 'is_active', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    /** Same default as the database column, so a freshly created model is active too. */
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_SUPER_ADMIN], true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() && $this->is_active;
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function healthScreening(): HasOne
    {
        return $this->hasOne(HealthScreening::class);
    }

    public function inbodyScans(): HasMany
    {
        return $this->hasMany(InbodyScan::class);
    }

    public function latestInbodyScan(): HasOne
    {
        return $this->hasOne(InbodyScan::class)->ofMany(['measured_on' => 'max', 'id' => 'max']);
    }

    public function foodPreferences(): HasMany
    {
        return $this->hasMany(FoodPreference::class);
    }

    public function mealPlans(): HasMany
    {
        return $this->hasMany(MealPlan::class);
    }

    public function latestMealPlan(): HasOne
    {
        return $this->hasOne(MealPlan::class)->latestOfMany();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->ofMany(['ends_at' => 'max'], fn ($q) => $q->current());
    }

    public function paymentRequests(): HasMany
    {
        return $this->hasMany(PaymentRequest::class);
    }

    public function workoutPlans(): HasMany
    {
        return $this->hasMany(WorkoutPlan::class);
    }

    public function coachMessages(): HasMany
    {
        return $this->hasMany(CoachMessage::class);
    }

    /** Teams this user coaches (Coach Bundle). */
    public function coachedTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'coach_id');
    }

    /** Active memberships of this user as a player in a coach's team. */
    public function teamMemberships(): HasMany
    {
        return $this->hasMany(TeamPlayer::class, 'player_id')->whereNull('removed_at');
    }

    /** The team this player currently plays for (the most recent one if several). */
    public function currentTeam(): ?Team
    {
        return $this->teamMemberships()->latest('added_at')->with('team.coach')->first()?->team;
    }

    public function isOnboarded(): bool
    {
        return $this->profile?->onboarding_completed_at !== null;
    }

    public function legalAcceptances(): HasMany
    {
        return $this->hasMany(LegalAcceptance::class);
    }

    /** Current published documents that require acceptance and that this user hasn't accepted yet. */
    public function pendingLegalDocuments(): Collection
    {
        $accepted = $this->legalAcceptances()->pluck('legal_document_id');

        return LegalDocument::current()
            ->where('requires_acceptance', true)
            ->reject(fn (LegalDocument $doc) => $accepted->contains($doc->id))
            ->values();
    }
}
