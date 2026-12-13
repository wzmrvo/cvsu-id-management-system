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
        Schema::create('print_jobs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->restrictOnDelete();
            $table->unsignedBigInteger('claim_id')->nullable()->index();
            $table->foreignId('card_template_id')->constrained('card_templates')->restrictOnDelete();
            $table->unsignedInteger('template_version');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('driver', 24)->default('browser')->index();
            $table->string('printer_name', 150)->nullable();
            $table->string('status', 32)->default('queued')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('leased_until')->nullable()->index();
            $table->string('file_path')->nullable();
            $table->string('file_sha256', 64)->nullable();
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->string('reprint_reason')->nullable();
            $table->string('spoiled_reason')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('print_jobs');
    }
};
