<?php

/*
| The single list of features that plans can switch on or limit.
| type: "switch" (on/off) or "quota" (on/off plus a usage limit per period; a null limit means unlimited).
| safety_cap: hard limit even for "unlimited" plans, so one account can't run up the AI bill.
| Plan values are stored in plan_features and edited in the admin panel; "defaults" seed them.
| Coach plans (coach_10/25/50) use the "coach" default when given, otherwise the Pro one.
| scope: "team" counts across the coach's teams, "player" is a limit per player per period (Coach Bundle).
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
    // Coach Bundle. The team_players limit of each coach tier is seeded from config/plans.php.
    'team_players' => [
        'type' => 'quota',
        'period' => 'total',
        'scope' => 'team',
        'safety_cap' => null,
        'defaults' => ['free' => [false, 0], 'pro' => [false, 0], 'coach' => [true, 10]],
        'label' => ['en' => 'Players in your teams', 'ar' => 'اللاعبين في فرقك'],
        'description' => ['en' => 'How many active players a coach can manage.', 'ar' => 'عدد اللاعبين اللي الكوتش يقدر يدير بياناتهم.'],
    ],
    'player_meal_plans' => [
        'type' => 'quota',
        'period' => 'month',
        'scope' => 'player',
        'safety_cap' => 20,
        'defaults' => ['free' => [false, 0], 'pro' => [false, 0], 'coach' => [true, 8]],
        'label' => ['en' => 'Meal plans per player', 'ar' => 'خطط أكل لكل لاعب'],
        'description' => ['en' => 'AI meal plans a coach can create for each player every month.', 'ar' => 'خطط الأكل اللي الكوتش يقدر يعملها لكل لاعب في الشهر.'],
    ],
    'player_inbody' => [
        'type' => 'quota',
        'period' => 'month',
        'scope' => 'player',
        'safety_cap' => 10,
        'defaults' => ['free' => [false, 0], 'pro' => [false, 0], 'coach' => [true, 4]],
        'label' => ['en' => 'InBody scans per player', 'ar' => 'قياسات InBody لكل لاعب'],
        'description' => ['en' => 'InBody scans a coach can add for each player every month (typed or read from a photo).', 'ar' => 'قياسات InBody اللي الكوتش يقدر يضيفها لكل لاعب في الشهر (كتابة أو من صورة).'],
    ],
    'player_workouts' => [
        'type' => 'quota',
        'period' => 'month',
        'scope' => 'player',
        'safety_cap' => 10,
        'defaults' => ['free' => [false, 0], 'pro' => [false, 0], 'coach' => [true, 4]],
        'label' => ['en' => 'Training plans per player', 'ar' => 'برامج تمرين لكل لاعب'],
        'description' => ['en' => 'AI training plans a coach can create for each player every month.', 'ar' => 'برامج التمرين اللي الكوتش يقدر يعملها لكل لاعب في الشهر.'],
    ],
    'advanced_analytics' => [
        'type' => 'switch',
        'defaults' => ['free' => [false], 'pro' => [true]],
        'label' => ['en' => 'Progress analytics', 'ar' => 'تحليلات التقدّم'],
        'description' => ['en' => 'Charts of your weight, body fat and muscle over time.', 'ar' => 'رسوم بيانية لوزنك والدهون والعضل مع الوقت.'],
    ],
];
