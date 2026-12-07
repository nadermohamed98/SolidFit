<?php

namespace Database\Seeders;

use App\Models\Exercise;
use Illuminate\Database\Seeder;

/** The exercise catalog personal workouts are built from. Re-running adds missing exercises and keeps admin edits. */
class ExerciseSeeder extends Seeder
{
    /** slug, name_en, name_ar, muscle, equipment, level, timed, high_impact, how_en, how_ar */
    private const EXERCISES = [
        // Chest
        ['push-up', 'Push-up', 'ضغط', 'chest', 'none', 'beginner', false, false, 'Hands under shoulders, body straight; lower your chest to the floor and push back up.', 'إيديك تحت كتافك وجسمك مفرود؛ نزّل صدرك للأرض واطلع تاني.'],
        ['knee-push-up', 'Knee push-up', 'ضغط على الركب', 'chest', 'none', 'beginner', false, false, 'Like a push-up but with your knees on the floor; keep hips in line.', 'زي الضغط بس ركبك على الأرض؛ خلي وسطك على خط واحد.'],
        ['incline-push-up', 'Incline push-up', 'ضغط مائل', 'chest', 'none', 'beginner', false, false, 'Hands on a table or sofa edge; the higher the surface, the easier.', 'إيديك على ترابيزة أو طرف كنبة؛ كل ما تعلى يبقى أسهل.'],
        ['dumbbell-floor-press', 'Dumbbell floor press', 'ضغط دمبل على الأرض', 'chest', 'dumbbells', 'beginner', false, false, 'Lie on your back, elbows touching the floor, press the dumbbells up.', 'نام على ضهرك، كوعك يلمس الأرض، وارفع الدمبل لفوق.'],
        ['dumbbell-bench-press', 'Dumbbell bench press', 'ضغط دمبل على البنش', 'chest', 'bench', 'beginner', false, false, 'On a flat bench, lower the dumbbells to chest level and press up.', 'على بنش مستوي، نزّل الدمبل لمستوى صدرك وارفعه.'],
        ['barbell-bench-press', 'Barbell bench press', 'بنش بريس بالبار', 'chest', 'barbell', 'intermediate', false, false, 'Feet flat, lower the bar to mid-chest with control, press up. Use a spotter for heavy sets.', 'رجلك ثابتة، نزّل البار لنص صدرك بهدوء وارفعه. خلي حد يساعدك في الأوزان التقيلة.'],
        ['incline-dumbbell-press', 'Incline dumbbell press', 'ضغط دمبل مائل', 'chest', 'bench', 'intermediate', false, false, 'Bench at about 30°, press the dumbbells up over your upper chest.', 'البنش مايل حوالي 30 درجة، ارفع الدمبل فوق أعلى صدرك.'],
        ['chest-press-machine', 'Chest press machine', 'جهاز ضغط الصدر', 'chest', 'machine', 'beginner', false, false, 'Handles at chest height, push forward without locking the elbows.', 'المسكات في مستوى صدرك، ادفع لقدام من غير ما تقفل كوعك.'],
        ['cable-fly', 'Cable fly', 'تفتيح كابل', 'chest', 'cable', 'intermediate', false, false, 'Slight bend in the elbows, bring your hands together in front of your chest.', 'كوعك مثني شوية، قرّب إيديك قدام صدرك.'],
        ['band-chest-press', 'Band chest press', 'ضغط صدر بالأستك', 'chest', 'bands', 'beginner', false, false, 'Band behind your back, press both hands forward and return slowly.', 'الأستك ورا ضهرك، ادفع إيديك لقدام وارجع بهدوء.'],

        // Back
        ['pull-up', 'Pull-up', 'عقلة', 'back', 'pullup_bar', 'intermediate', false, false, 'Hang with straight arms, pull your chest towards the bar, lower slowly.', 'اتعلق ودراعك مفرود، اسحب صدرك ناحية البار ونزل بهدوء.'],
        ['lat-pulldown', 'Lat pulldown', 'سحب أمامي', 'back', 'cable', 'beginner', false, false, 'Pull the bar to your upper chest, squeezing your shoulder blades down.', 'اسحب البار لأعلى صدرك وانت بتضم لوحي كتفك لتحت.'],
        ['seated-cable-row', 'Seated cable row', 'سحب أرضي كابل', 'back', 'cable', 'beginner', false, false, 'Back straight, pull the handle to your stomach, then let it go forward slowly.', 'ضهرك مفرود، اسحب المسكة لبطنك وسيبها ترجع بهدوء.'],
        ['machine-row', 'Machine row', 'جهاز تجديف', 'back', 'machine', 'beginner', false, false, 'Chest on the pad, pull the handles back and squeeze your back.', 'صدرك على المخدة، اسحب المسكات لورا واعصر ضهرك.'],
        ['one-arm-dumbbell-row', 'One-arm dumbbell row', 'تجديف دمبل بإيد واحدة', 'back', 'dumbbells', 'beginner', false, false, 'One hand on a chair, pull the dumbbell to your hip, keep your back flat.', 'إيد على كرسي، اسحب الدمبل لوسطك وضهرك مفرود.'],
        ['barbell-row', 'Barbell row', 'تجديف بالبار', 'back', 'barbell', 'intermediate', false, false, 'Hinge forward with a flat back, pull the bar to your lower ribs.', 'انحني لقدام وضهرك مفرود، اسحب البار لآخر ضلوعك.'],
        ['band-row', 'Band row', 'تجديف بالأستك', 'back', 'bands', 'beginner', false, false, 'Anchor the band at chest height, pull the ends to your ribs.', 'اربط الأستك في مستوى صدرك واسحب الطرفين لضلوعك.'],
        ['superman', 'Superman hold', 'تمرين سوبرمان', 'back', 'none', 'beginner', true, false, 'Lie on your stomach, lift arms and legs a little off the floor and hold.', 'نام على بطنك، ارفع إيديك ورجليك شوية من الأرض واثبت.'],
        ['reverse-snow-angel', 'Reverse snow angel', 'ملاك الثلج المعكوس', 'back', 'none', 'beginner', false, false, 'Face down, chest slightly up, sweep your arms from your hips to overhead.', 'على بطنك وصدرك مرفوع شوية، حرّك دراعك من وسطك لفوق راسك.'],

        // Shoulders
        ['dumbbell-shoulder-press', 'Dumbbell shoulder press', 'ضغط كتف دمبل', 'shoulders', 'dumbbells', 'beginner', false, false, 'Dumbbells at shoulder height, press overhead without arching your back.', 'الدمبل في مستوى كتفك، ارفعه فوق راسك من غير ما تقوّس ضهرك.'],
        ['lateral-raise', 'Lateral raise', 'رفرفة جانبي', 'shoulders', 'dumbbells', 'beginner', false, false, 'Raise light dumbbells out to the sides up to shoulder height.', 'ارفع دمبل خفيف للجنب لحد مستوى كتفك.'],
        ['pike-push-up', 'Pike push-up', 'ضغط بايك', 'shoulders', 'none', 'intermediate', false, false, 'Hips high in an upside-down V, lower your head towards the floor and push up.', 'وسطك لفوق زي حرف V مقلوب، نزّل راسك ناحية الأرض واطلع.'],
        ['band-pull-apart', 'Band pull-apart', 'فتح الأستك', 'shoulders', 'bands', 'beginner', false, false, 'Hold a band in front of you and pull it apart to your chest.', 'امسك الأستك قدامك وافتحه لحد صدرك.'],
        ['machine-shoulder-press', 'Machine shoulder press', 'جهاز ضغط كتف', 'shoulders', 'machine', 'beginner', false, false, 'Press the handles overhead, lower until hands are at shoulder level.', 'ارفع المسكات لفوق، ونزّل لحد مستوى كتفك.'],
        ['face-pull', 'Face pull', 'فيس بول', 'shoulders', 'cable', 'beginner', false, false, 'Rope at face height, pull towards your eyes with elbows high.', 'الحبل في مستوى وشك، اسحبه ناحية عينك وكوعك لفوق.'],
        ['overhead-press', 'Barbell overhead press', 'ضغط كتف بالبار', 'shoulders', 'barbell', 'intermediate', false, false, 'Standing, press the bar from your collarbone to overhead, core tight.', 'وانت واقف، ارفع البار من عند الترقوة لفوق راسك وبطنك مشدودة.'],

        // Legs
        ['bodyweight-squat', 'Bodyweight squat', 'سكوات بوزن الجسم', 'legs', 'none', 'beginner', false, false, 'Feet shoulder-width, sit back and down, knees follow your toes, stand up.', 'رجلك بعرض كتفك، انزل كأنك قاعد على كرسي وركبك مع صوابعك، واطلع.'],
        ['goblet-squat', 'Goblet squat', 'سكوات جوبلت', 'legs', 'dumbbells', 'beginner', false, false, 'Hold a dumbbell at your chest and squat down with your chest up.', 'امسك دمبل عند صدرك وانزل سكوات وصدرك مرفوع.'],
        ['barbell-back-squat', 'Barbell back squat', 'سكوات بالبار', 'legs', 'barbell', 'intermediate', false, false, 'Bar on your upper back, squat to at least parallel, drive up through your heels.', 'البار على أعلى ضهرك، انزل لحد ما فخدك يبقى موازي للأرض واطلع بكعبك.'],
        ['leg-press', 'Leg press', 'جهاز رجل (ليج بريس)', 'legs', 'machine', 'beginner', false, false, 'Feet mid-platform, lower until knees reach 90°, push back without locking.', 'رجلك في نص المنصة، انزل لحد ركبتك 90 درجة وادفع من غير ما تقفلها.'],
        ['reverse-lunge', 'Reverse lunge', 'طعن خلفي', 'legs', 'none', 'beginner', false, false, 'Step back and lower your back knee towards the floor, return and switch.', 'ارجع خطوة لورا ونزّل ركبتك الورانية ناحية الأرض، وارجع وبدّل.'],
        ['dumbbell-lunge', 'Dumbbell walking lunge', 'طعن بالدمبل', 'legs', 'dumbbells', 'intermediate', false, false, 'Holding dumbbells, step forward into a lunge and keep walking.', 'وانت ماسك دمبل، اخطي لقدام في وضع الطعن وكمّل مشي.'],
        ['bulgarian-split-squat', 'Bulgarian split squat', 'سكوات بلغاري', 'legs', 'none', 'intermediate', false, false, 'Back foot on a chair, lower straight down on the front leg.', 'رجلك الورانية على كرسي، انزل على رجلك القدامية.'],
        ['leg-extension', 'Leg extension', 'جهاز رجل أمامي', 'legs', 'machine', 'beginner', false, false, 'Straighten your knees against the pad, lower slowly.', 'افرد ركبتك ضد المخدة ونزّل بهدوء.'],
        ['leg-curl', 'Leg curl', 'جهاز رجل خلفي', 'legs', 'machine', 'beginner', false, false, 'Curl the pad towards you by bending your knees, return slowly.', 'اثني ركبتك واسحب المخدة ناحيتك، وارجع بهدوء.'],
        ['calf-raise', 'Calf raise', 'سمانة', 'legs', 'none', 'beginner', false, false, 'Rise onto your toes, pause, and lower slowly. Use a step for more range.', 'اطلع على صوابع رجلك، اثبت ثانية، ونزّل بهدوء. استخدم سلمة لمدى أكبر.'],
        ['wall-sit', 'Wall sit', 'قعدة الحيطة', 'legs', 'none', 'beginner', true, false, 'Back against a wall, slide down until knees are at 90° and hold.', 'ضهرك على الحيطة، انزل لحد ركبتك 90 درجة واثبت.'],
        ['step-up', 'Step-up', 'طلوع على كرسي', 'legs', 'none', 'beginner', false, false, 'Step onto a sturdy chair or stair with one foot, stand tall, step down.', 'اطلع برجل واحدة على كرسي ثابت أو سلمة، اقف مفرود وانزل.'],
        ['jump-squat', 'Jump squat', 'سكوات بالقفز', 'legs', 'none', 'intermediate', false, true, 'Squat down then jump up; land softly and go straight into the next rep.', 'انزل سكوات واقفز لفوق؛ انزل بخفة وكمّل على طول.'],
        ['deadlift', 'Barbell deadlift', 'رفعة ميتة', 'legs', 'barbell', 'intermediate', false, false, 'Bar over mid-foot, flat back, push the floor away and stand up tall.', 'البار فوق نص رجلك، ضهرك مفرود، ادفع الأرض واقف مفرود.'],

        // Glutes
        ['glute-bridge', 'Glute bridge', 'رفع الحوض', 'glutes', 'none', 'beginner', false, false, 'On your back, knees bent, lift your hips and squeeze your glutes.', 'على ضهرك وركبك مثنية، ارفع وسطك واعصر عضلات المؤخرة.'],
        ['hip-thrust', 'Barbell hip thrust', 'هيب ثرست بالبار', 'glutes', 'barbell', 'intermediate', false, false, 'Upper back on a bench, bar on your hips, drive your hips up.', 'أعلى ضهرك على البنش والبار على وسطك، ارفع وسطك لفوق.'],
        ['dumbbell-romanian-deadlift', 'Dumbbell Romanian deadlift', 'رفعة رومانية بالدمبل', 'glutes', 'dumbbells', 'beginner', false, false, 'Soft knees, push your hips back and lower the dumbbells along your legs.', 'ركبك مثنية شوية، زق وسطك لورا ونزّل الدمبل جنب رجلك.'],
        ['band-side-walk', 'Band side walk', 'مشي جانبي بالأستك', 'glutes', 'bands', 'beginner', false, false, 'Band above your knees, half squat, take small steps sideways.', 'الأستك فوق ركبك، نص سكوات، وامشي خطوات صغيرة للجنب.'],
        ['donkey-kick', 'Donkey kick', 'ركلة خلفية', 'glutes', 'none', 'beginner', false, false, 'On all fours, kick one bent leg up towards the ceiling, then switch.', 'على إيديك وركبك، ارفع رجل مثنية ناحية السقف، وبدّل.'],

        // Arms
        ['dumbbell-curl', 'Dumbbell curl', 'باي دمبل', 'arms', 'dumbbells', 'beginner', false, false, 'Elbows by your sides, curl the dumbbells up and lower slowly.', 'كوعك جنبك، ارفع الدمبل ونزّل بهدوء.'],
        ['hammer-curl', 'Hammer curl', 'باي مطرقة', 'arms', 'dumbbells', 'beginner', false, false, 'Palms facing each other, curl the dumbbells up.', 'كفوفك قصاد بعض، ارفع الدمبل.'],
        ['band-curl', 'Band curl', 'باي بالأستك', 'arms', 'bands', 'beginner', false, false, 'Stand on the band and curl the ends up to your shoulders.', 'اقف على الأستك وارفع الطرفين لكتفك.'],
        ['barbell-curl', 'Barbell curl', 'باي بالبار', 'arms', 'barbell', 'beginner', false, false, 'Curl the bar up without swinging your body.', 'ارفع البار من غير ما تهز جسمك.'],
        ['chair-dips', 'Chair dips', 'ترايسبس على الكرسي', 'arms', 'none', 'beginner', false, false, 'Hands on a chair behind you, bend your elbows to lower, then push up.', 'إيديك على كرسي وراك، اثني كوعك وانزل وبعدين اطلع.'],
        ['overhead-triceps-extension', 'Overhead triceps extension', 'ترايسبس فوق الراس دمبل', 'arms', 'dumbbells', 'beginner', false, false, 'Hold one dumbbell overhead with both hands, lower behind your head, extend.', 'امسك دمبل بإيديك الاتنين فوق راسك، نزّله ورا راسك وافرد.'],
        ['triceps-pushdown', 'Triceps pushdown', 'ترايسبس كابل', 'arms', 'cable', 'beginner', false, false, 'Elbows tucked in, push the bar or rope down until your arms are straight.', 'كوعك لازق في جنبك، ادفع البار أو الحبل لتحت لحد دراعك يتفرد.'],

        // Core
        ['plank', 'Plank', 'بلانك', 'core', 'none', 'beginner', true, false, 'On forearms and toes, body in a straight line, tighten your stomach and hold.', 'على ساعدك وصوابع رجلك، جسمك خط مستقيم، شد بطنك واثبت.'],
        ['side-plank', 'Side plank', 'بلانك جانبي', 'core', 'none', 'beginner', true, false, 'On one forearm, hips lifted, body straight; hold and switch sides.', 'على ساعد واحد ووسطك مرفوع وجسمك مفرود؛ اثبت وبدّل.'],
        ['dead-bug', 'Dead bug', 'ديد بج', 'core', 'none', 'beginner', false, false, 'On your back, lower opposite arm and leg slowly, keep your lower back down.', 'على ضهرك، نزّل إيد ورجل عكس بعض بهدوء، وأسفل ضهرك لازق في الأرض.'],
        ['bird-dog', 'Bird dog', 'بيرد دوج', 'core', 'none', 'beginner', false, false, 'On all fours, reach one arm and the opposite leg out, hold, switch.', 'على إيديك وركبك، افرد إيد ورجل عكسها، اثبت وبدّل.'],
        ['crunch', 'Crunch', 'كرنش', 'core', 'none', 'beginner', false, false, 'Knees bent, lift your shoulders off the floor using your stomach.', 'ركبك مثنية، ارفع كتافك من الأرض ببطنك.'],
        ['lying-leg-raise', 'Lying leg raise', 'رفع الرجلين', 'core', 'none', 'intermediate', false, false, 'On your back, raise straight legs to 90° and lower without touching the floor.', 'على ضهرك، ارفع رجلك مفرودة لـ 90 درجة ونزّل من غير ما تلمس الأرض.'],
        ['russian-twist', 'Russian twist', 'تويست روسي', 'core', 'none', 'beginner', false, false, 'Sit leaning back, feet down, rotate your shoulders side to side.', 'اقعد ومايل لورا ورجلك على الأرض، لف كتافك يمين وشمال.'],
        ['mountain-climber', 'Mountain climber', 'متسلق الجبل', 'core', 'none', 'beginner', true, true, 'In a push-up position, drive your knees to your chest one after the other.', 'في وضع الضغط، قرّب ركبك لصدرك واحدة ورا التانية بسرعة.'],

        // Cardio
        ['brisk-walk', 'Brisk walk', 'مشي سريع', 'cardio', 'none', 'beginner', true, false, 'Walk fast enough that talking gets a little harder.', 'امشي بسرعة لدرجة إن الكلام يبقى أصعب شوية.'],
        ['jumping-jacks', 'Jumping jacks', 'جمبينج جاك', 'cardio', 'none', 'beginner', true, true, 'Jump your feet out while raising your arms, then back together.', 'افتح رجلك بالقفز وارفع إيديك، وارجع.'],
        ['high-knees', 'High knees', 'رفع الركب', 'cardio', 'none', 'beginner', true, true, 'Run in place bringing your knees up to hip height.', 'اجري مكانك وارفع ركبك لمستوى وسطك.'],
        ['burpee', 'Burpee', 'بيربي', 'cardio', 'none', 'intermediate', false, true, 'Squat, jump your feet back to a plank, return, and jump up.', 'انزل سكوات، ارمي رجلك لورا لبلانك، ارجع واقفز لفوق.'],
        ['incline-treadmill-walk', 'Incline treadmill walk', 'مشي مائل على المشاية', 'cardio', 'machine', 'beginner', true, false, 'Set an incline of 6–12% and walk at a steady pace without holding on.', 'خلي الميل من 6 لـ 12٪ وامشي بسرعة ثابتة من غير ما تمسك.'],
        ['stationary-bike', 'Stationary bike', 'عجلة ثابتة', 'cardio', 'machine', 'beginner', true, false, 'Pedal at a steady, moderate effort.', 'بدّل بمجهود متوسط وثابت.'],
    ];

    /** slug => animated figure (see Exercise::PATTERNS). */
    public const PATTERNS = [
        'push-up' => 'pushup',
        'knee-push-up' => 'pushup',
        'incline-push-up' => 'pushup',
        'pike-push-up' => 'pushup',
        'dumbbell-floor-press' => 'bench_press',
        'dumbbell-bench-press' => 'bench_press',
        'barbell-bench-press' => 'bench_press',
        'incline-dumbbell-press' => 'bench_press',
        'chest-press-machine' => 'bench_press',
        'band-chest-press' => 'bench_press',
        'cable-fly' => 'lateral_raise',
        'lateral-raise' => 'lateral_raise',
        'band-pull-apart' => 'lateral_raise',
        'face-pull' => 'lateral_raise',
        'pull-up' => 'pullup',
        'lat-pulldown' => 'pullup',
        'seated-cable-row' => 'row',
        'machine-row' => 'row',
        'one-arm-dumbbell-row' => 'row',
        'barbell-row' => 'row',
        'band-row' => 'row',
        'superman' => 'superman',
        'reverse-snow-angel' => 'superman',
        'dumbbell-shoulder-press' => 'overhead_press',
        'machine-shoulder-press' => 'overhead_press',
        'overhead-press' => 'overhead_press',
        'bodyweight-squat' => 'squat',
        'goblet-squat' => 'squat',
        'barbell-back-squat' => 'squat',
        'leg-press' => 'squat',
        'jump-squat' => 'squat',
        'reverse-lunge' => 'lunge',
        'dumbbell-lunge' => 'lunge',
        'bulgarian-split-squat' => 'lunge',
        'step-up' => 'lunge',
        'leg-extension' => 'leg_extension',
        'leg-curl' => 'leg_extension',
        'calf-raise' => 'calf_raise',
        'wall-sit' => 'wall_sit',
        'deadlift' => 'hinge',
        'dumbbell-romanian-deadlift' => 'hinge',
        'glute-bridge' => 'bridge',
        'hip-thrust' => 'bridge',
        'band-side-walk' => 'walk',
        'brisk-walk' => 'walk',
        'incline-treadmill-walk' => 'walk',
        'donkey-kick' => 'donkey_kick',
        'dumbbell-curl' => 'curl',
        'hammer-curl' => 'curl',
        'band-curl' => 'curl',
        'barbell-curl' => 'curl',
        'chair-dips' => 'triceps',
        'overhead-triceps-extension' => 'triceps',
        'triceps-pushdown' => 'triceps',
        'plank' => 'plank',
        'side-plank' => 'plank',
        'dead-bug' => 'leg_raise',
        'lying-leg-raise' => 'leg_raise',
        'bird-dog' => 'all_fours',
        'crunch' => 'crunch',
        'russian-twist' => 'crunch',
        'mountain-climber' => 'climber',
        'burpee' => 'climber',
        'jumping-jacks' => 'jumping_jack',
        'high-knees' => 'high_knees',
        'stationary-bike' => 'bike',
    ];

    public function run(): void
    {
        foreach (self::EXERCISES as [$slug, $en, $ar, $muscle, $equipment, $level, $timed, $impact, $howEn, $howAr]) {
            Exercise::firstOrCreate(['slug' => $slug], [
                'name_en' => $en, 'name_ar' => $ar, 'muscle' => $muscle, 'equipment' => $equipment, 'level' => $level,
                'timed' => $timed, 'high_impact' => $impact, 'how_en' => $howEn, 'how_ar' => $howAr,
                'pattern' => self::PATTERNS[$slug] ?? 'squat',
            ]);
        }
    }
}
