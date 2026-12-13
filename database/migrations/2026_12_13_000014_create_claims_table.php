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
        Schema::create('claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('applications')->restrictOnDelete();
            $table->foreignId('claim_schedule_id')->constrained('claim_schedules')->restrictOnDelete();
            $table->string('second_verification', 32)->index();
            $table->boolean('info_check_passed')->default(false);
            $table->foreignId('verified_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at');
            $table->foreignId('face_document_id')->nullable()->constrained('application_documents')->nullOnDelete();
            $table->foreignId('signature_document_id')->nullable()->constrained('application_documents')->nullOnDelete();
            $table->unsignedSmallInteger('signature_attempts')->default(0);
            $table->foreignId('print_job_id')->nullable()->constrained('print_jobs')->nullOnDelete();
            $table->timestamp('claimed_at')->nullable()->index();
            $table->foreignId('claimed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('claims');
    }
};
