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
        Schema::create('claim_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->restrictOnDelete();
            $table->foreignId('claiming_slot_id')->constrained('claiming_slots')->restrictOnDelete();
            $table->string('reference_no', 32)->nullable()->unique();
            $table->string('status', 32)->default('provisional_hold')->index();
            $table->unsignedSmallInteger('attempt_no')->default(1);
            $table->foreignId('previous_schedule_id')->nullable()->constrained('claim_schedules')->nullOnDelete();
            $table->unsignedBigInteger('active_key')->nullable()->unique();
            $table->timestamp('held_at')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('claim_schedules');
    }
};
