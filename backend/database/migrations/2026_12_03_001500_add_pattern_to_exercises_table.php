<?php

use Database\Seeders\ExerciseSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which animated figure shows the exercise (squat, push-up, row…). Admins can change it.
        Schema::table('exercises', function (Blueprint $table) {
            $table->string('pattern', 20)->default('squat')->after('equipment');
        });

        foreach (ExerciseSeeder::PATTERNS as $slug => $pattern) {
            DB::table('exercises')->where('slug', $slug)->update(['pattern' => $pattern]);
        }
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn('pattern');
        });
    }
};
