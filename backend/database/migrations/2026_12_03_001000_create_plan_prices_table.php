<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A paid plan can be bought for different lengths (1 month, 6 months, 1 year), each with its own price.
        Schema::create('plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->string('key', 30)->unique(); // monthly | semiannual | yearly
            $table->string('name_en', 60);
            $table->string('name_ar', 60);
            $table->decimal('price_egp', 10, 2);
            $table->unsignedSmallInteger('duration_days');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        $proId = DB::table('plans')->where('key', 'pro')->value('id');
        if ($proId) {
            $now = now();
            DB::table('plan_prices')->insert(collect(config('plans.pro_prices'))->map(fn (array $p) => [
                ...$p, 'plan_id' => $proId, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ])->all());
        }

        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['price_egp', 'duration_days']);
        });

        Schema::table('payment_requests', function (Blueprint $table) {
            $table->foreignId('plan_price_id')->nullable()->after('plan_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payment_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_price_id');
        });
        Schema::table('plans', function (Blueprint $table) {
            $table->decimal('price_egp', 10, 2)->default(0);
            $table->unsignedSmallInteger('duration_days')->default(30);
        });
        Schema::dropIfExists('plan_prices');
    }
};
