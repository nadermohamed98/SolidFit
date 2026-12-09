<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Coach Bundle: a coach's teams and the players in them. Players are ordinary users; the coach–player link
 * lives only in team_players. Plans a coach generates for a player wait for the coach to confirm them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('sport', 30);
            $table->string('season_phase', 10)->default('in'); // off | pre | in
            $table->timestamps();
        });

        Schema::create('team_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->constrained('users')->cascadeOnDelete();
            $table->string('position', 40)->nullable();
            $table->timestamp('added_at')->useCurrent();
            $table->timestamp('removed_at')->nullable()->index();
            $table->unique(['team_id', 'player_id']);
        });

        foreach (['meal_plans', 'workout_plans'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                // Who asked for the plan (the member, or their coach). Null on plans made before teams existed.
                $table->foreignId('created_by_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
                // A coach's suggested plan stays hidden from the player until the coach confirms it.
                $table->timestamp('confirmed_at')->nullable()->after('created_by_id');
            });
        }

        Schema::table('ai_usage', function (Blueprint $table) {
            // The coach who pays for AI used on a player's behalf (null = the user themself).
            $table->foreignId('billed_to_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ai_usage', fn (Blueprint $table) => $table->dropConstrainedForeignId('billed_to_user_id'));
        foreach (['meal_plans', 'workout_plans'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by_id');
                $table->dropColumn('confirmed_at');
            });
        }
        Schema::dropIfExists('team_players');
        Schema::dropIfExists('teams');
    }
};
