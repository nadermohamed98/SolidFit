<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meals', function (Blueprint $table) {
            $table->timestamp('swapped_at')->nullable();
        });

        // Pro members rate meals (thumbs up / down) and whole plans (1–5 stars). The next plans learn from it.
        Schema::create('meal_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meal_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meal_id')->nullable()->constrained()->cascadeOnDelete(); // null = the whole plan
            $table->smallInteger('rating'); // meal: 1 up / -1 down; plan: 1..5
            $table->json('reasons')->nullable();
            $table->string('comment', 500)->nullable();
            // Kept so the summary still makes sense after a meal is swapped or a plan is replaced.
            $table->string('meal_name', 120)->nullable();
            $table->string('foods', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['meal_plan_id', 'meal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_feedback');
        Schema::table('meals', function (Blueprint $table) {
            $table->dropColumn('swapped_at');
        });
    }
};
