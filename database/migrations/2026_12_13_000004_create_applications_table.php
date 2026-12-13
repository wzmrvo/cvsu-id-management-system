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
        Schema::create('applications', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('student_number', 32)->index();
            $table->string('type', 24)->default('new')->index();
            $table->string('status', 32)->default('draft')->index();
            $table->timestamp('submitted_at')->nullable()->index();
            $table->unsignedSmallInteger('correction_round')->default(0);
            $table->timestamp('correction_deadline_at')->nullable()->index();
            $table->foreignId('enrollment_record_id')->nullable()->constrained('enrollment_records')->nullOnDelete();
            $table->json('mismatch_flags')->nullable();
            $table->string('cashier_or_number', 64)->nullable();
            $table->string('last_name', 100);
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('program', 180);
            $table->string('year_level', 32)->nullable();
            $table->string('sex', 16);
            $table->string('blood_type', 16);
            $table->string('province', 120);
            $table->string('city_municipality', 120);
            $table->string('barangay', 120);
            $table->text('street_address');
            $table->text('guardian_name');
            $table->text('guardian_contact');
            $table->foreignId('spot_edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('spot_edited_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
