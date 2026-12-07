<?php

// Arabic messages for the validation rules SolidFit uses. Anything missing falls back to English.
return [
    'after' => 'يجب أن يكون :attribute تاريخًا بعد :date.',
    'array' => 'قيمة :attribute غير صحيحة.',
    'before_or_equal' => 'يجب أن يكون :attribute تاريخًا قبل أو يساوي :date.',
    'between' => [
        'numeric' => 'يجب أن يكون :attribute بين :min و :max.',
        'string' => 'يجب أن يكون طول :attribute بين :min و :max حرفًا.',
    ],
    'boolean' => 'قيمة :attribute يجب أن تكون نعم أو لا.',
    'date' => ':attribute ليس تاريخًا صحيحًا.',
    'distinct' => ':attribute فيه قيمة مكررة.',
    'exists' => ':attribute المختار غير موجود.',
    'in' => ':attribute المختار غير صحيح.',
    'integer' => 'يجب أن يكون :attribute رقمًا صحيحًا.',
    'lt' => [
        'numeric' => 'يجب أن يكون :attribute أقل من :value.',
    ],
    'max' => [
        'array' => 'لا يمكن أن يحتوي :attribute على أكثر من :max عنصر.',
        'string' => 'لا يمكن أن يزيد :attribute عن :max حرف.',
    ],
    'min' => [
        'string' => 'يجب ألا يقل :attribute عن :min أحرف.',
    ],
    'numeric' => 'يجب أن يكون :attribute رقمًا.',
    'present' => 'حقل :attribute مطلوب.',
    'required' => 'حقل :attribute مطلوب.',
    'string' => 'يجب أن يكون :attribute نصًا.',

    'attributes' => [
        'name' => 'الاسم',
        'phone' => 'رقم الموبايل',
        'code' => 'الكود',
        'sex' => 'النوع',
        'birthdate' => 'تاريخ الميلاد',
        'height_cm' => 'الطول',
        'activity_level' => 'مستوى النشاط',
        'goal' => 'الهدف',
        'target_weight_kg' => 'الوزن المستهدف',
        'training_days_per_week' => 'أيام التمرين',
        'training_location' => 'مكان التمرين',
        'meals_per_day' => 'عدد الوجبات',
        'monthly_food_budget_egp' => 'الميزانية الشهرية',
        'measured_on' => 'تاريخ القياس',
        'weight_kg' => 'الوزن',
        'skeletal_muscle_mass_kg' => 'كتلة العضلات',
        'body_fat_mass_kg' => 'كتلة الدهون',
        'body_fat_percent' => 'نسبة الدهون',
        'visceral_fat_level' => 'الدهون الحشوية',
        'bmr_kcal' => 'معدل الحرق الأساسي',
        'total_body_water_l' => 'مياه الجسم',
        'inbody_score' => 'تقييم InBody',
    ],
];
