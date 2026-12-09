<?php

namespace App\Services\Team;

use App\Models\TeamPlayer;
use App\Models\User;

/** A player in a coach's team, as the nutrition maths and the AI prompts need to know them. */
final class Athlete
{
    public const ADULT_AGE = 18;

    public function __construct(
        public readonly string $sport,
        public readonly string $intensity,
        public readonly string $demands,
        public readonly string $phase,
        public readonly string $phaseNote,
        public readonly ?string $position,
        public readonly ?int $age,
    ) {}

    /** The user's current team place, or null when they aren't in a team. */
    public static function for(User $user): ?self
    {
        $membership = TeamPlayer::query()
            ->whereNull('removed_at')
            ->where('player_id', $user->id)
            ->latest('added_at')
            ->with('team')
            ->first();
        if (! $membership?->team) {
            return null;
        }

        $team = $membership->team;
        $sport = config("sports.sports.{$team->sport}") ?? config('sports.sports.other');
        $user->loadMissing('profile');

        return new self(
            sport: $sport['label']['en'],
            intensity: $sport['intensity'],
            demands: $sport['demands'],
            phase: $team->season_phase,
            phaseNote: config("sports.phases.{$team->season_phase}.note") ?? '',
            position: $membership->position,
            age: $user->profile?->age(),
        );
    }

    public function isMinor(): bool
    {
        return $this->age !== null && $this->age < self::ADULT_AGE;
    }

    /** Activity factor from team training (replaces the member's own activity level). */
    public function activityFactor(): float
    {
        return (config("sports.activity_factor.{$this->intensity}") ?? 1.6) + (config("sports.phase_factor.{$this->phase}") ?? 0.0);
    }

    /** A short block for the AI prompts. */
    public function promptBlock(): string
    {
        $lines = [
            "ATHLETE: this person plays {$this->sport} in a coach's team".($this->position ? " (position: {$this->position})" : '').'.',
            "Sport demands: {$this->demands}",
            $this->phaseNote,
        ];
        if ($this->isMinor()) {
            $lines[] = "This is a CHILD/TEEN athlete (age {$this->age}). Food: normal family meals for growth and performance — no dieting, no calorie restriction, no supplements or energy drinks. Training: bodyweight, technique, coordination and light resistance only — no heavy loads, no maximal lifts, playful and safe.";
        }

        return implode("\n", array_filter($lines));
    }
}
