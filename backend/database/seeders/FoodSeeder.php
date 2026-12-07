<?php

namespace Database\Seeders;

use App\Models\Food;
use Illuminate\Database\Seeder;

/**
 * Imports the food catalog (originally from the legacy PWA) from database/data/foods/*.json.
 * Idempotent: existing foods are matched by code, and prices an admin has already set are kept.
 */
class FoodSeeder extends Seeder
{
    /** Files in priority order: a food listed in two files (e.g. Greek yogurt) keeps the first category. */
    private const FILES = ['proteins', 'carbs', 'vegetables', 'fruits', 'dairy', 'healthyFats'];

    /**
     * Rough starting prices in EGP per kg (or litre) by category and budget tier.
     * They are estimates (price_estimated = true): the admin should replace them with real market prices.
     */
    private const DEFAULT_PRICES = [
        'protein' => ['low' => 120, 'medium' => 280, 'high' => 550],
        'carbs' => ['low' => 40, 'medium' => 90, 'high' => 250],
        'vegetables' => ['low' => 25, 'medium' => 60, 'high' => 150],
        'fruits' => ['low' => 40, 'medium' => 90, 'high' => 250],
        'dairy' => ['low' => 70, 'medium' => 180, 'high' => 450],
        'healthyFats' => ['low' => 120, 'medium' => 350, 'high' => 700],
    ];

    public function run(): void
    {
        $seenSlugs = [];

        foreach (self::FILES as $file) {
            $json = json_decode(file_get_contents(database_path("data/foods/{$file}.json")), true, flags: JSON_THROW_ON_ERROR);

            foreach ($json['items'] as $item) {
                if (isset($seenSlugs[$item['slug']])) {
                    continue;
                }
                $seenSlugs[$item['slug']] = true;

                $tier = $item['budget'] ?? 'medium';
                $food = Food::firstOrNew(['code' => $item['id']]);

                $food->fill([
                    'slug' => $item['slug'],
                    'category' => $item['category'],
                    'name_en' => $item['name'],
                    'name_ar' => $item['arabicName'],
                    'kcal' => $item['calories'],
                    'protein_g' => $item['protein'],
                    'carbs_g' => $item['carbs'],
                    'fat_g' => $item['fat'],
                    'fiber_g' => $item['fiber'] ?? 0,
                    'unit' => $item['unit'] === 'ml' ? 'ml' : 'g',
                    'meal_types' => $item['mealTypes'] ?? [],
                    'budget_tier' => $tier,
                    'is_active' => $item['enabled'] ?? true,
                ]);

                if (! $food->exists || $food->price_estimated) {
                    $food->price_per_kg_egp = self::DEFAULT_PRICES[$item['category']][$tier] ?? null;
                    $food->price_estimated = true;
                }

                $food->save();
            }
        }
    }
}
