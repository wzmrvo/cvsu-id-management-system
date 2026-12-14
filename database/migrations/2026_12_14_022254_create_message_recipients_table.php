<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained('messages')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_email', 255)->nullable();
            $table->string('delivery', 16)->default('both');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->string('email_error', 255)->nullable();
            $table->string('dedupe_key', 160)->unique();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'read_at'], 'message_recipients_user_read_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_recipients');
    }
};
