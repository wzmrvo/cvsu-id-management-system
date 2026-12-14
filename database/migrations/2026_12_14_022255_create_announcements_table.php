<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('message_id')->constrained('messages')->restrictOnDelete();
            $table->json('audience_filter');
            $table->unsignedInteger('recipient_count_at_send')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->boolean('contains_no_personal_data')->default(false);
            $table->timestamp('scheduled_at')->nullable();
            $table->string('status', 24)->default('draft')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
