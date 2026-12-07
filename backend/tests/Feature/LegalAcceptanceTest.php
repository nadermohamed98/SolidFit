<?php

namespace Tests\Feature;

use App\Models\LegalDocument;
use App\Models\User;
use Database\Seeders\LegalDocumentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LegalDocumentSeeder::class);
    }

    public function test_documents_are_public_in_both_languages(): void
    {
        $this->getJson('/api/legal/disclaimer', ['Accept-Language' => 'en'])
            ->assertOk()->assertJsonPath('title', 'Medical Disclaimer');
        $this->getJson('/api/legal/disclaimer', ['Accept-Language' => 'ar'])
            ->assertOk()->assertJsonPath('title', 'إخلاء المسؤولية الطبية');
        $this->getJson('/api/legal/unknown')->assertNotFound();
    }

    public function test_user_must_accept_all_current_documents(): void
    {
        $user = User::create(['phone' => '+201012345678']);
        $ids = LegalDocument::pluck('id')->all();

        $this->actingAs($user)->getJson('/api/me')->assertJsonCount(4, 'pending_legal');

        $this->postJson('/api/legal/accept', ['document_ids' => array_slice($ids, 0, 2)])
            ->assertStatus(422);

        $this->postJson('/api/legal/accept', ['document_ids' => $ids])->assertOk();
        $this->getJson('/api/me')->assertJsonCount(0, 'pending_legal');
        $this->assertSame(4, $user->legalAcceptances()->count());
    }

    public function test_new_version_requires_acceptance_again(): void
    {
        $user = User::create(['phone' => '+201012345678']);
        $this->actingAs($user)->postJson('/api/legal/accept', ['document_ids' => LegalDocument::pluck('id')->all()])->assertOk();

        $v1 = LegalDocument::currentOfType('terms');
        LegalDocument::create([...$v1->only(['type', 'title_en', 'title_ar', 'body_en', 'body_ar']), 'version' => 2, 'published_at' => now()]);

        $this->getJson('/api/me')
            ->assertJsonCount(1, 'pending_legal')
            ->assertJsonPath('pending_legal.0.type', 'terms')
            ->assertJsonPath('pending_legal.0.version', 2);
    }
}
