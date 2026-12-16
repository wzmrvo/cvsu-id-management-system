<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_account_settings', function (Blueprint $table): void {
            $table->string('type_confirmation_status', 30)->nullable()->index()->after('identity_flag');
            $table->timestamp('type_confirmed_at')->nullable()->after('type_confirmation_status');
            $table->foreignId('type_confirmed_by')->nullable()->constrained('users')->nullOnDelete()->after('type_confirmed_at');
            $table->string('type_confirmation_remarks', 500)->nullable()->after('type_confirmed_by');
        });
    }

    public function down(): void
    {
        Schema::table('student_account_settings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('type_confirmed_by');
            $table->dropIndex(['type_confirmation_status']);
            $table->dropColumn(['type_confirmation_status', 'type_confirmed_at', 'type_confirmation_remarks']);
        });
    }
};
