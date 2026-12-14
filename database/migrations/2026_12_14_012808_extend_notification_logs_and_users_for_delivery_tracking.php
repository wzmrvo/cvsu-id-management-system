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
        Schema::table('notification_logs', function (Blueprint $table): void {
            $table->string('public_id', 26)->nullable()->unique()->after('id');
            $table->string('dedupe_key', 160)->nullable()->unique()->after('template');
            $table->unsignedSmallInteger('attempts')->default(0)->after('status');
            $table->timestamp('last_attempt_at')->nullable()->after('attempts');
            $table->timestamp('bounced_at')->nullable()->after('sent_at');

            $table->index(['user_id', 'status', 'created_at'], 'notification_logs_user_status_created_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('email_bounced_at')->nullable()->after('email_verified_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('email_bounced_at');
        });

        Schema::table('notification_logs', function (Blueprint $table): void {
            $table->dropIndex('notification_logs_user_status_created_idx');
            $table->dropUnique(['dedupe_key']);
            $table->dropUnique(['public_id']);
            $table->dropColumn([
                'public_id',
                'dedupe_key',
                'attempts',
                'last_attempt_at',
                'bounced_at',
            ]);
        });
    }
};
