<?php

namespace Database\Seeders;

use App\Models\LegalDocument;
use Illuminate\Database\Seeder;

/**
 * Seeds version 1 of each legal document from resources/legal/{type}.{locale}.md.
 * Later versions are created and published by the admin in /admin.
 * DRAFTS: have them reviewed by a lawyer before launch.
 */
class LegalDocumentSeeder extends Seeder
{
    private const TITLES = [
        'terms' => ['Terms & Conditions', 'الشروط والأحكام'],
        'privacy' => ['Privacy Policy', 'سياسة الخصوصية'],
        'disclaimer' => ['Medical Disclaimer', 'إخلاء المسؤولية الطبية'],
        'refund' => ['Payment & Refund Policy', 'سياسة الدفع والاسترداد'],
    ];

    public function run(): void
    {
        foreach (self::TITLES as $type => [$titleEn, $titleAr]) {
            LegalDocument::firstOrCreate(
                ['type' => $type, 'version' => 1],
                [
                    'title_en' => $titleEn,
                    'title_ar' => $titleAr,
                    'body_en' => file_get_contents(resource_path("legal/{$type}.en.md")),
                    'body_ar' => file_get_contents(resource_path("legal/{$type}.ar.md")),
                    'requires_acceptance' => true,
                    'published_at' => now(),
                ],
            );
        }
    }
}
