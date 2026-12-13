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
        Schema::create('claiming_slots', function (Blueprint $table): void {
            $table->id();
            $table->date('slot_date')->index();
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('label', 32);
            $table->unsignedInteger('capacity')->default(60);
            $table->unsignedInteger('booked_count')->default(0);
            $table->boolean('is_open')->default(true)->index();
            $table->string('blocked_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['slot_date', 'starts_at', 'ends_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('claiming_slots');
    }
};
