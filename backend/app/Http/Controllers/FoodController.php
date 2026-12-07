<?php

namespace App\Http\Controllers;

use App\Models\Food;
use Illuminate\Http\JsonResponse;

class FoodController extends Controller
{
    /** The active food catalog, with names in the request locale. */
    public function index(): JsonResponse
    {
        $locale = app()->getLocale();

        $foods = Food::active()
            ->orderByRaw('FIELD(category, '.implode(',', array_fill(0, count(Food::CATEGORIES), '?')).')', Food::CATEGORIES)
            ->orderBy('name_en')
            ->get()
            ->map(fn (Food $f) => [
                'id' => $f->id,
                'slug' => $f->slug,
                'category' => $f->category,
                'name' => $f->name($locale),
                'kcal' => $f->kcal,
                'protein_g' => $f->protein_g,
                'carbs_g' => $f->carbs_g,
                'fat_g' => $f->fat_g,
                'unit' => $f->unit,
                'budget_tier' => $f->budget_tier,
            ]);

        return response()->json(['categories' => Food::CATEGORIES, 'foods' => $foods]);
    }
}
