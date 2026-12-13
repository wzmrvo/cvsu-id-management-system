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
        Schema::create('enrollment_records', function (Blueprint $table): void {
            $table->id();
            $table->string('student_number', 32)->unique();
            $table->string('last_name', 100);
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('sex', 16)->nullable();
            $table->string('program', 180);
            $table->string('year_level', 32)->nullable();
            $table->string('section', 64)->nullable();
            $table->string('email')->nullable()->index();
            $table->string('academic_year', 32)->nullable();
            $table->string('semester', 32)->nullable();
            $table->string('blood_type', 16)->nullable();
            $table->text('address')->nullable();
            $table->text('guardian_name')->nullable();
            $table->text('guardian_contact')->nullable();
            $table->foreignId('import_id')->nullable()->constrained('enrollment_imports')->nullOnDelete();
            $table->string('source_hash', 64)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollment_records');
    }
};
