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
        Schema::table('users', function (Blueprint $table): void {
            $table->ulid('public_id')->nullable()->unique()->after('id');
            $table->string('role', 32)->default('student')->index()->after('password');
            $table->string('approval_status', 32)->default('approved')->index()->after('role');
            $table->string('student_number', 32)->nullable()->unique()->after('approval_status');
            $table->string('employee_id', 32)->nullable()->unique()->after('student_number');
            $table->boolean('is_active')->default(true)->index()->after('employee_id');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->foreignId('approved_by')->nullable()->after('last_login_at')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropUnique(['public_id']);
            $table->dropIndex(['role']);
            $table->dropIndex(['approval_status']);
            $table->dropUnique(['student_number']);
            $table->dropUnique(['employee_id']);
            $table->dropIndex(['is_active']);
            $table->dropColumn([
                'public_id',
                'role',
                'approval_status',
                'student_number',
                'employee_id',
                'is_active',
                'last_login_at',
                'approved_at',
            ]);
        });
    }
};
