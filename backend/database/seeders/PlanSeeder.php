<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/** Creates Free, Pro (with its monthly / 6-month / yearly prices) and the monthly Coach Bundle tiers, plus any missing feature rows. Values an admin already changed are kept. */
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

        $sort = 3;
        foreach (config('plans.coach_tiers') as $key => $tier) {
            $plans[$key] = [
                'name_en' => $tier['name_en'], 'name_ar' => $tier['name_ar'],
                'description_en' => "For coaches: manage up to {$tier['players']} players' InBody, meal plans and training.",
                'description_ar' => "للكوتشات: إدارة InBody وخطط الأكل والتمرين لحد {$tier['players']} لاعب.",
                'sort' => $sort++,
            ];
        }

        foreach ($plans as $key => $attributes) {
            $plan = Plan::firstOrCreate(['key' => $key], $attributes);
            $tier = config("plans.coach_tiers.{$key}");

            if ($key === Plan::PRO) {
                foreach (config('plans.pro_prices') as $price) {
                    $plan->prices()->firstOrCreate(['key' => $price['key']], $price);
                }
            }

            if ($tier) {
                // Monthly only for now. Price keys are unique across plans.
                $plan->prices()->firstOrCreate(['key' => "{$key}_monthly"], [
                    'name_en' => 'Monthly', 'name_ar' => 'شهري', 'price_egp' => $tier['price_egp'], 'duration_days' => 30, 'sort' => 1,
                ]);
            }

            foreach (config('features') as $feature => $def) {
                $values = $tier
                    ? ($feature === 'team_players' ? [true, $tier['players']] : ($def['defaults']['coach'] ?? $def['defaults']['pro']))
                    : $def['defaults'][$key];
                $plan->features()->firstOrCreate(
                    ['feature_key' => $feature],
                    ['enabled' => $values[0], 'limit' => $values[1] ?? null],
                );
            }
        }
    }
}
