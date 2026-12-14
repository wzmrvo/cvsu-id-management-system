<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbound_emails', function (Blueprint $table): void {
            $table->id();
            $table->string('message_id_header', 255)->unique();
            $table->string('from_address', 255);
            $table->foreignId('matched_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('thread_id')->nullable()->constrained('message_threads')->nullOnDelete();
            $table->string('status', 24)->default('quarantined')->index();
            $table->string('reason', 255)->nullable();
            $table->text('body')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbound_emails');
    }
};
