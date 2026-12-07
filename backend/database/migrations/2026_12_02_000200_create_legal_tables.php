<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per (type, version). A version holds both languages so they are always accepted together.
        Schema::create('legal_documents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30); // terms | privacy | disclaimer | refund
            $table->unsignedInteger('version');
            $table->string('title_en');
            $table->string('title_ar');
            $table->longText('body_en'); // markdown
            $table->longText('body_ar');
            $table->boolean('requires_acceptance')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['type', 'version']);
            $table->index(['type', 'published_at']);
        });

        Schema::create('legal_acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('legal_document_id')->constrained()->cascadeOnDelete();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('locale', 5);
            $table->timestamp('accepted_at');

            $table->unique(['user_id', 'legal_document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_acceptances');
        Schema::dropIfExists('legal_documents');
    }
};
