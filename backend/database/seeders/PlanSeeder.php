<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/** Creates Free and Pro (with its monthly / 6-month / yearly prices) and any missing feature rows. Values an admin already changed are kept. */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            Plan::FREE => [
                'name_en' => 'Free', 'name_ar' => 'مجاني',
                'description_en' => 'Your daily targets and a taste of AI meal plans.',
                'description_ar' => 'احتياجاتك اليومية وتجربة خطط الأكل الذكية.',
                'sort' => 1,
            ],
            Plan::PRO => [
                'name_en' => 'Pro', 'name_ar' => 'برو',
                'description_en' => 'Unlimited plans, budget tools and every coaching feature.',
                'description_ar' => 'خطط بلا حدود، أدوات الميزانية وكل مميزات التدريب.',
                'sort' => 2,
            ],
        ];

        foreach ($plans as $key => $attributes) {
            $plan = Plan::firstOrCreate(['key' => $key], $attributes);

            if ($key === Plan::PRO) {
                foreach (config('plans.pro_prices') as $price) {
                    $plan->prices()->firstOrCreate(['key' => $price['key']], $price);
                }
            }

            foreach (config('features') as $feature => $def) {
                $values = $def['defaults'][$key];
                $plan->features()->firstOrCreate(
                    ['feature_key' => $feature],
                    ['enabled' => $values[0], 'limit' => $values[1] ?? null],
                );
            }
        }
    }
}
