<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that support soft-trash and batch restoration.
     *
     * @var list<string>
     */
    private array $trashableTables = [
        'users',
        'student_account_settings',
        'applications',
        'application_documents',
        'photo_enhancements',
        'verification_reviews',
        'claim_schedules',
        'claims',
        'print_jobs',
        'enrollment_records',
        'enrollment_imports',
        'message_threads',
        'messages',
        'announcements',
        'notification_logs',
        'notifications',
        'data_subject_requests',
        'claiming_slots',
        'activity_logs',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->trashableTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'deleted_at')) {
                    $table->timestamp('deleted_at')->nullable()->index();
                }

                if (! Schema::hasColumn($tableName, 'deleted_by')) {
                    $table->unsignedBigInteger('deleted_by')->nullable()->index();
                }

                if (! Schema::hasColumn($tableName, 'deleted_reason')) {
                    $table->string('deleted_reason', 255)->nullable();
                }

                if (! Schema::hasColumn($tableName, 'trash_batch_id')) {
                    $table->string('trash_batch_id', 36)->nullable()->index();
                }
            });
        }

        Schema::create('data_management_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('batch_id', 36)->unique();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_role', 32);
            $table->string('action', 40)->index();
            $table->string('category', 48)->index();
            $table->json('filters_json')->nullable();
            $table->json('impact_counts_json')->nullable();
            $table->string('snapshot_hash', 64)->nullable();
            $table->string('status', 24)->index();
            $table->string('archive_path', 500)->nullable();
            $table->string('archive_sha256', 64)->nullable();
            $table->string('reason', 500)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('data_management_tokens', function (Blueprint $table): void {
            $table->id();
            $table->string('token_hash', 64)->unique();
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 40);
            $table->string('category', 48);
            $table->json('filters_json')->nullable();
            $table->string('snapshot_hash', 64);
            $table->json('impact_counts_json')->nullable();
            $table->unsignedInteger('confirmed_count')->default(0);
            $table->boolean('export_acknowledged')->default(false);
            $table->string('archive_path', 500)->nullable();
            $table->string('archive_sha256', 64)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('trash_files', function (Blueprint $table): void {
            $table->id();
            $table->string('batch_id', 36)->index();
            $table->string('source_table', 64)->index();
            $table->unsignedBigInteger('source_id')->index();
            $table->string('original_disk', 32);
            $table->string('original_path', 500);
            $table->string('trash_path', 500);
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('sha256', 64)->nullable();
            $table->timestamp('trashed_at')->index();
            $table->timestamp('restored_at')->nullable();
            $table->timestamp('purged_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('activity_log_checkpoints', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('boundary_log_id')->nullable();
            $table->timestamp('boundary_occurred_at')->nullable();
            $table->string('boundary_hash', 64);
            $table->unsignedInteger('purged_count')->default(0);
            $table->string('archive_path', 500)->nullable();
            $table->string('archive_sha256', 64)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 500)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_log_checkpoints');
        Schema::dropIfExists('trash_files');
        Schema::dropIfExists('data_management_tokens');
        Schema::dropIfExists('data_management_runs');

        foreach (array_reverse($this->trashableTables) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                foreach (['deleted_at', 'deleted_by', 'trash_batch_id'] as $indexedColumn) {
                    if (Schema::hasColumn($tableName, $indexedColumn)) {
                        $table->dropIndex([$indexedColumn]);
                    }
                }

                $columns = array_values(array_filter(
                    ['deleted_at', 'deleted_by', 'deleted_reason', 'trash_batch_id'],
                    fn (string $column): bool => Schema::hasColumn($tableName, $column),
                ));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
