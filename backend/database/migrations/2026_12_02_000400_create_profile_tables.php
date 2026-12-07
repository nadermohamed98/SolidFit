<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('sex', ['male', 'female'])->nullable();
            $table->date('birthdate')->nullable();
            $table->decimal('height_cm', 5, 1)->nullable();
            $table->enum('activity_level', ['sedentary', 'light', 'moderate', 'active', 'very_active'])->nullable();
            $table->enum('goal', ['lose_fat', 'maintain', 'build_muscle', 'recomp'])->nullable();
            $table->decimal('target_weight_kg', 5, 1)->nullable();
            $table->unsignedTinyInteger('training_days_per_week')->nullable();
            $table->enum('training_location', ['home', 'gym'])->nullable();
            $table->unsignedTinyInteger('meals_per_day')->default(3);
            $table->unsignedInteger('monthly_food_budget_egp')->nullable();
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('health_screenings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('pregnant_or_breastfeeding')->default(false);
            $table->boolean('diabetes')->default(false);
            $table->boolean('kidney_disease')->default(false);
            $table->boolean('liver_disease')->default(false);
            $table->boolean('heart_condition')->default(false);
            $table->boolean('hypertension')->default(false);
            $table->boolean('eating_disorder_history')->default(false);
            $table->boolean('recent_surgery_or_injury')->default(false);
            $table->text('medications')->nullable();
            $table->text('other_allergies')->nullable();
            $table->text('notes')->nullable();
            // Set when the user confirms they will consult a professional about a flagged condition.
            $table->timestamp('consult_acknowledged_at')->nullable();
            $table->timestamps();
        });

        Schema::create('inbody_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('measured_on');
            $table->decimal('weight_kg', 5, 1);
            $table->decimal('skeletal_muscle_mass_kg', 5, 1)->nullable();
            $table->decimal('body_fat_mass_kg', 5, 1)->nullable();
            $table->decimal('body_fat_percent', 4, 1)->nullable();
            $table->unsignedTinyInteger('visceral_fat_level')->nullable();
            $table->unsignedSmallInteger('bmr_kcal')->nullable();
            $table->decimal('total_body_water_l', 5, 1)->nullable();
            $table->unsignedTinyInteger('inbody_score')->nullable();
            $table->json('segmental')->nullable();
            $table->enum('source', ['manual', 'photo'])->default('manual');
            $table->timestamps();
            $table->index(['user_id', 'measured_on']);
        });

        Schema::create('foods', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('slug')->unique();
            $table->string('category', 32)->index();
            $table->string('name_en');
            $table->string('name_ar');
            // Nutrition per 100 g (or 100 ml when unit = ml).
            $table->decimal('kcal', 6, 1);
            $table->decimal('protein_g', 5, 1);
            $table->decimal('carbs_g', 5, 1);
            $table->decimal('fat_g', 5, 1);
            $table->decimal('fiber_g', 5, 1)->default(0);
            $table->enum('unit', ['g', 'ml'])->default('g');
            $table->json('meal_types')->nullable();
            $table->enum('budget_tier', ['low', 'medium', 'high'])->default('medium');
            $table->decimal('price_per_kg_egp', 8, 2)->nullable();
            $table->boolean('price_estimated')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('food_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_id')->constrained('foods')->cascadeOnDelete();
            $table->enum('type', ['like', 'dislike', 'allergy']);
            $table->timestamps();
            $table->unique(['user_id', 'food_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_preferences');
        Schema::dropIfExists('foods');
        Schema::dropIfExists('inbody_scans');
        Schema::dropIfExists('health_screenings');
        Schema::dropIfExists('profiles');
    }
};
