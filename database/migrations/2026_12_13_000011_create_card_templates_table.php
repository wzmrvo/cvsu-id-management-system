<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('card_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(false)->index();
            $table->boolean('official_confirmed')->default(false);
            $table->decimal('width_mm', 6, 2)->default(53.98);
            $table->decimal('height_mm', 6, 2)->default(85.60);
            $table->unsignedSmallInteger('dpi')->default(600);
            $table->json('layout');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['name', 'version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('card_templates');
    }
};
