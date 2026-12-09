<?php

/*
| Sports a coach's team can play (Coach Bundle).
| intensity: how demanding team training is; sets the athlete's activity level for nutrition.
| demands: one line for the AI about what the sport needs from food and gym work.
*/

return [
    'sports' => [
        'football' => [
            'label' => ['en' => 'Football', 'ar' => 'كرة قدم'],
            'intensity' => 'high',
            'demands' => 'Intermittent running and sprints, change of direction, kicking. Needs high carbohydrate around training and matches, leg strength and power, hamstring, groin and ankle injury prevention.',
        ],
        'basketball' => [
            'label' => ['en' => 'Basketball', 'ar' => 'كرة سلة'],
            'intensity' => 'high',
            'demands' => 'Jumping, sprints and quick changes of direction. Needs leg power, core and landing mechanics, knee and ankle injury prevention, carbohydrate for repeated efforts.',
        ],
        'handball' => [
            'label' => ['en' => 'Handball', 'ar' => 'كرة يد'],
            'intensity' => 'high',
            'demands' => 'Sprints, jumps, throwing and body contact. Needs upper-body and shoulder strength, leg power, shoulder and knee injury prevention.',
        ],
        'volleyball' => [
            'label' => ['en' => 'Volleyball', 'ar' => 'كرة طائرة'],
            'intensity' => 'moderate',
            'demands' => 'Repeated jumping and overhead hitting. Needs leg power, shoulder stability, landing control and core strength.',
        ],
        'swimming' => [
            'label' => ['en' => 'Swimming', 'ar' => 'سباحة'],
            'intensity' => 'high',
            'demands' => 'Endurance with long sessions. Needs plenty of carbohydrate, shoulder and core strength, shoulder injury prevention and mobility.',
        ],
        'athletics' => [
            'label' => ['en' => 'Athletics', 'ar' => 'ألعاب قوى'],
            'intensity' => 'high',
            'demands' => 'Sprinting, jumping or distance running depending on the event. Needs leg strength and power, hamstring and calf injury prevention, carbohydrate matched to training volume.',
        ],
        'combat' => [
            'label' => ['en' => 'Combat sports', 'ar' => 'رياضات قتالية'],
            'intensity' => 'high',
            'demands' => 'Boxing, judo, karate, wrestling or MMA: strength, power and conditioning, often with weight classes. Needs full-body strength, neck and core work, and steady (never rapid) weight management.',
        ],
        'racket' => [
            'label' => ['en' => 'Tennis / squash', 'ar' => 'تنس / إسكواش'],
            'intensity' => 'moderate',
            'demands' => 'Repeated short sprints and lunges with rotation. Needs leg and core strength, shoulder and elbow care, carbohydrate for long matches.',
        ],
        'gym' => [
            'label' => ['en' => 'Gym / bodybuilding', 'ar' => 'جيم / كمال أجسام'],
            'intensity' => 'moderate',
            'demands' => 'Resistance training for muscle and strength. Needs enough protein spread through the day and progressive strength training.',
        ],
        'other' => [
            'label' => ['en' => 'Other sport', 'ar' => 'رياضة تانية'],
            'intensity' => 'moderate',
            'demands' => 'General athletic training: balanced strength, conditioning and mobility.',
        ],
    ],

    'phases' => [
        'off' => ['label' => ['en' => 'Off-season', 'ar' => 'خارج الموسم'], 'note' => 'Off-season: lower training volume; build general strength and fix weaknesses.'],
        'pre' => ['label' => ['en' => 'Pre-season', 'ar' => 'الإعداد'], 'note' => 'Pre-season: the hardest training block; fuel it well and build sport-specific power and conditioning.'],
        'in' => ['label' => ['en' => 'In-season', 'ar' => 'أثناء الموسم'], 'note' => 'In-season: matches every week; keep strength with short sessions, recover well, and never train legs hard the day before a match.'],
    ],

    // Activity factor (instead of the member's own activity level) by sport intensity, adjusted by season phase.
    'activity_factor' => ['high' => 1.75, 'moderate' => 1.6],
    'phase_factor' => ['off' => -0.15, 'pre' => 0.05, 'in' => 0.0],
];
