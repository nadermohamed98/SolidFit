<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The AI picks exercises from this catalog by id, like foods, so it can't invent unsafe or unknown moves.
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_en', 120);
            $table->string('name_ar', 120);
            $table->string('muscle', 20);     // chest, back, shoulders, legs, glutes, arms, core, cardio
            $table->string('equipment', 20); // none, dumbbells, bands, bench, barbell, machine, cable, pullup_bar
            $table->string('level', 20)->default('beginner');
            $table->boolean('timed')->default(false);       // held or done for time (plank, walking) instead of reps
            $table->boolean('high_impact')->default(false); // jumping: left out for some health conditions
            $table->text('how_en')->nullable();
            $table->text('how_ar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('workout_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('queued');
            $table->unsignedTinyInteger('days_per_week');
            $table->string('location', 10);
            $table->string('goal', 20);
            $table->json('inputs')->nullable();
            $table->string('provider', 30)->nullable();
            $table->string('model', 100)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('workout_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_index');
            $table->string('name_en', 120);
            $table->string('name_ar', 120);
            $table->text('tip_en')->nullable();
            $table->text('tip_ar')->nullable();
        });

        Schema::create('workout_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained();
            $table->unsignedTinyInteger('position');
            $table->unsignedTinyInteger('sets');
            $table->unsignedTinyInteger('reps_min')->nullable();
            $table->unsignedTinyInteger('reps_max')->nullable();
            $table->unsignedSmallInteger('seconds')->nullable();
            $table->unsignedSmallInteger('rest_seconds');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_exercises');
        Schema::dropIfExists('workout_days');
        Schema::dropIfExists('workout_plans');
        Schema::dropIfExists('exercises');
    }
};
