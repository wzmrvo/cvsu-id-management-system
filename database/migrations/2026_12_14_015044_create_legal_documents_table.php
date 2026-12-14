<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_documents', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('type', 32)->index();
            $table->string('version', 24);
            $table->string('locale', 12)->default('en');
            $table->string('title', 180);
            $table->string('summary', 500);
            $table->longText('body');
            $table->boolean('is_material')->default(false);
            $table->timestamp('effective_at')->nullable();
            $table->boolean('is_current')->default(false)->index();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['type', 'version', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_documents');
    }
};
