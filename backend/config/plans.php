<?php

// Starting prices, used when the database is first set up. After that, edit them in /admin → Plans.
return [
    'pro_prices' => [
        ['key' => 'monthly', 'name_en' => 'Monthly', 'name_ar' => 'شهري', 'price_egp' => 700, 'duration_days' => 30, 'sort' => 1],
        ['key' => 'semiannual', 'name_en' => '6 months', 'name_ar' => '6 شهور', 'price_egp' => 3000, 'duration_days' => 180, 'sort' => 2],
        ['key' => 'yearly', 'name_en' => 'Yearly', 'name_ar' => 'سنوي', 'price_egp' => 5500, 'duration_days' => 365, 'sort' => 3],
    ],

    // Coach Bundle tiers: monthly only for now. "players" seeds the team_players limit.
    'coach_tiers' => [
        'coach_10' => ['players' => 10, 'price_egp' => 1500, 'name_en' => 'Coach 10', 'name_ar' => 'كوتش 10'],
        'coach_25' => ['players' => 25, 'price_egp' => 3000, 'name_en' => 'Coach 25', 'name_ar' => 'كوتش 25'],
        'coach_50' => ['players' => 50, 'price_egp' => 5000, 'name_en' => 'Coach 50', 'name_ar' => 'كوتش 50'],
    ],
];
