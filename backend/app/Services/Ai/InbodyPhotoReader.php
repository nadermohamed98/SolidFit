<?php

namespace App\Services\Ai;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Prism\Prism\Schema\NumberSchema;
use Prism\Prism\Schema\ObjectSchema;
use Prism\Prism\Schema\StringSchema;

/**
 * Reads the numbers off a photo of an InBody (or similar body-composition) report with the photo model.
 * The image is read in memory and never stored. Values outside realistic ranges are dropped, and the
 * member checks every number before saving.
 */
class InbodyPhotoReader
{
    /** field => [min, max, decimals]; the same limits as saving a scan by hand. */
    public const RANGES = [
        'weight_kg' => [30, 300, 1],
        'skeletal_muscle_mass_kg' => [5, 120, 1],
        'body_fat_mass_kg' => [1, 200, 1],
        'body_fat_percent' => [3, 70, 1],
        'visceral_fat_level' => [1, 30, 0],
        'bmr_kcal' => [700, 4000, 0],
        'total_body_water_l' => [10, 100, 1],
        'inbody_score' => [30, 100, 0],
    ];

    public function __construct(private AiService $ai) {}

    /** @return array{values: array<string, float|int|string>, is_report: bool} */
    public function read(User $user, UploadedFile $photo): array
    {
        $raw = $this->ai->readImage(
            'inbody_photo', $user,
            (string) file_get_contents($photo->getRealPath()), (string) $photo->getMimeType(),
            $this->instructions(), $this->schema(),
        );

        return $this->clean($raw);
    }

    /** @return array{values: array<string, float|int|string>, is_report: bool} */
    public function clean(array $raw): array
    {
        $values = [];
        foreach (self::RANGES as $field => [$min, $max, $decimals]) {
            $v = $raw[$field] ?? null;
            if (is_string($v)) {
                $v = str_replace(',', '.', preg_replace('/[^\d.,]/', '', strtr($v, '٠١٢٣٤٥٦٧٨٩', '0123456789')));
            }
            if (! is_numeric($v) || (float) $v <= 0) {
                continue;
            }
            $v = round((float) $v, $decimals);
            if ($v >= $min && $v <= $max) {
                $values[$field] = $decimals === 0 ? (int) $v : $v;
            }
        }

        // Masses must be below the body weight; otherwise one of them was misread.
        foreach (['skeletal_muscle_mass_kg', 'body_fat_mass_kg'] as $field) {
            if (isset($values[$field], $values['weight_kg']) && $values[$field] >= $values['weight_kg']) {
                unset($values[$field]);
            }
        }

        $date = is_string($raw['measured_on'] ?? null) ? trim($raw['measured_on']) : '';
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) && $date <= now()->toDateString() && $date > '2000-01-01') {
            $values['measured_on'] = $date;
        }

        return ['values' => $values, 'is_report' => ($raw['is_report'] ?? 'yes') !== 'no' && isset($values['weight_kg'])];
    }

    private function instructions(): string
    {
        return <<<'TXT'
        This is a photo of a body-composition report (usually InBody), possibly taken at an angle, in English or Arabic.
        Read the member's measured values exactly as printed. Use the measured value, not the normal range shown next to it.
        Units: kg for weight and masses, % for body fat percent, kcal for basal metabolic rate, litres for total body water.
        If a value is not on the report or you can't read it clearly, return 0 for it. Never guess.
        measured_on: the test date as YYYY-MM-DD, or an empty string if not visible.
        is_report: "no" if the photo is not a body-composition report at all, otherwise "yes".
        TXT;
    }

    private function schema(): ObjectSchema
    {
        return new ObjectSchema('inbody', 'Values read from the report', [
            new StringSchema('is_report', '"yes" or "no"'),
            new StringSchema('measured_on', 'Test date YYYY-MM-DD or empty'),
            new NumberSchema('weight_kg', 'Weight (kg)'),
            new NumberSchema('skeletal_muscle_mass_kg', 'Skeletal muscle mass (kg)'),
            new NumberSchema('body_fat_mass_kg', 'Body fat mass (kg)'),
            new NumberSchema('body_fat_percent', 'Percent body fat (%)'),
            new NumberSchema('visceral_fat_level', 'Visceral fat level'),
            new NumberSchema('bmr_kcal', 'Basal metabolic rate (kcal)'),
            new NumberSchema('total_body_water_l', 'Total body water (L)'),
            new NumberSchema('inbody_score', 'InBody score'),
        ], ['is_report', 'measured_on', 'weight_kg', 'skeletal_muscle_mass_kg', 'body_fat_mass_kg', 'body_fat_percent', 'visceral_fat_level', 'bmr_kcal', 'total_body_water_l', 'inbody_score']);
    }
}
