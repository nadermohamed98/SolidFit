<?php

/*
| The single list of features that plans can switch on or limit.
| type: "switch" (on/off) or "quota" (on/off plus a usage limit per period; a null limit means unlimited).
| safety_cap: hard limit even for "unlimited" plans, so one account can't run up the AI bill.
| Plan values are stored in plan_features and edited in the admin panel; "defaults" seed them.
*/

return [
    'meal_plan_generation' => [
        'type' => 'quota',
        'period' => 'month',
        'safety_cap' => 30,
        'defaults' => ['free' => [true, 2], 'pro' => [true, null]],
        'label' => ['en' => 'AI meal plans', 'ar' => 'خطط أكل بالذكاء الاصطناعي'],
        'description' => ['en' => '7-day meal plans built for your targets, foods and budget.', 'ar' => 'خطط أكل لـ 7 أيام مبنية على احتياجك وأكلك وميزانيتك.'],
    ],
    'budget_insights' => [
        'type' => 'switch',
        'defaults' => ['free' => [false], 'pro' => [true]],
        'label' => ['en' => 'Budget & grocery list', 'ar' => 'الميزانية وقائمة المشتريات'],
        'description' => ['en' => 'Cost of every meal, weekly cost vs your budget, and a ready grocery list.', 'ar' => 'تكلفة كل وجبة، تكلفة الأسبوع مقارنة بميزانيتك، وقائمة مشتريات جاهزة.'],
    ],
    'meal_swap' => [
        'type' => 'quota',
        'period' => 'day',
        'safety_cap' => 40,
        'defaults' => ['free' => [false, null], 'pro' => [true, null]],
        'label' => ['en' => 'Swap meals', 'ar' => 'تبديل الوجبات'],
        'description' => ['en' => 'Replace any meal with another one that fits the same targets.', 'ar' => 'غيّر أي وجبة بوجبة تانية بنفس الاحتياج.'],
    ],
    'inbody_photo' => [
        'type' => 'switch',
        'defaults' => ['free' => [false], 'pro' => [true]],
        'label' => ['en' => 'InBody photo reading', 'ar' => 'قراءة صورة InBody'],
        'description' => ['en' => 'Upload a photo of your InBody report and we fill in the numbers.', 'ar' => 'ارفع صورة تقرير InBody وإحنا نملا الأرقام.'],
    ],
    'coach_chat' => [
        'type' => 'quota',
        'period' => 'day',
        'safety_cap' => 200,
        'defaults' => ['free' => [true, 5], 'pro' => [true, 50]],
        'label' => ['en' => 'AI coach chat', 'ar' => 'شات مع المدرب الذكي'],
        'description' => ['en' => 'Ask your coach anything about training and nutrition.', 'ar' => 'اسأل مدربك أي حاجة عن التمرين والتغذية.'],
    ],
    'personal_workouts' => [
        'type' => 'switch',
        'defaults' => ['free' => [false], 'pro' => [true]],
        'label' => ['en' => 'Personal workout plans', 'ar' => 'برامج تمرين مخصصة'],
        'description' => ['en' => 'Workouts built for your goal, level, days and equipment.', 'ar' => 'تمارين مبنية على هدفك ومستواك وأيامك والأدوات المتاحة.'],
    ],
    'plan_feedback' => [
        'type' => 'switch',
        'defaults' => ['free' => [false], 'pro' => [true]],
        'label' => ['en' => 'Rate meals & plans', 'ar' => 'تقييم الوجبات والخطط'],
        'description' => ['en' => 'Tell us what you liked and what you didn’t; your next plans learn from it.', 'ar' => 'قولنا إيه اللي عجبك وإيه اللي ماعجبكش؛ خططك الجاية بتتعلم منه.'],
    ],
    'advanced_analytics' => [
        'type' => 'switch',
        'defaults' => ['free' => [false], 'pro' => [true]],
        'label' => ['en' => 'Progress analytics', 'ar' => 'تحليلات التقدّم'],
        'description' => ['en' => 'Charts of your weight, body fat and muscle over time.', 'ar' => 'رسوم بيانية لوزنك والدهون والعضل مع الوقت.'],
    ],
];
