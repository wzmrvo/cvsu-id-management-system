<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_type_options', function (Blueprint $table): void {
            $table->id();
            $table->string('group', 32)->index();
            $table->string('code', 64);
            $table->string('label', 120);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('graduation_rule', 24)->default('none');
            $table->timestamps();

            $table->unique(['group', 'code']);
        });

        Schema::create('program_durations', function (Blueprint $table): void {
            $table->id();
            $table->string('program', 180)->unique();
            $table->unsignedTinyInteger('years')->nullable();
            $table->boolean('is_confirmed')->default(false);
            $table->timestamps();
        });

        Schema::create('student_account_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('student_number', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('student_type_code', 64)->nullable();
            $table->string('irregular_reason_code', 64)->nullable();
            $table->string('declared_type_code', 64)->nullable();
            $table->string('declared_reason_code', 64)->nullable();
            $table->timestamp('declared_at')->nullable();
            $table->string('year_level', 32)->nullable();
            $table->unsignedSmallInteger('expected_graduation_year')->nullable();
            $table->string('expected_graduation_source', 24)->default('tbd');
            $table->string('academic_status', 24)->default('enrolled')->index();
            $table->timestamp('status_changed_at')->nullable();
            $table->foreignId('status_changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status_reason', 255)->nullable();
            $table->string('identity_flag', 48)->nullable()->index();
            $table->text('staff_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('student_account_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_account_setting_id')->constrained('student_account_settings')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('field', 64);
            $table->string('old_value', 255)->nullable();
            $table->string('new_value', 255)->nullable();
            $table->string('reason', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('import_mapping_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->json('mapping');
            $table->boolean('is_default')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('enrollment_imports', function (Blueprint $table): void {
            $table->string('operation', 24)->default('sync')->after('filename');
            $table->foreignId('mapping_profile_id')->nullable()->after('operation')->constrained('import_mapping_profiles')->nullOnDelete();
            $table->string('file_sha256', 64)->nullable()->after('mapping_profile_id')->index();
            $table->string('stored_path', 255)->nullable()->after('file_sha256');
            $table->unsignedInteger('counts_new')->default(0)->after('rows_failed');
            $table->unsignedInteger('counts_updated')->default(0)->after('counts_new');
            $table->unsignedInteger('counts_unchanged')->default(0)->after('counts_updated');
            $table->unsignedInteger('counts_invalid')->default(0)->after('counts_unchanged');
            $table->unsignedInteger('counts_duplicate_in_file')->default(0)->after('counts_invalid');
            $table->unsignedInteger('counts_conflicts')->default(0)->after('counts_duplicate_in_file');
            $table->unsignedInteger('counts_missing_from_file')->default(0)->after('counts_conflicts');
            $table->unsignedInteger('counts_removed')->default(0)->after('counts_missing_from_file');
            $table->timestamp('previewed_at')->nullable()->after('counts_removed');
            $table->foreignId('confirmed_by')->nullable()->after('previewed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable()->after('confirmed_by');
            $table->foreignId('rolled_back_by')->nullable()->after('confirmed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('rolled_back_at')->nullable()->after('rolled_back_by');
            $table->string('remove_target_status', 24)->nullable()->after('rolled_back_at');
            $table->string('note', 500)->nullable()->after('remove_target_status');
        });

        Schema::create('enrollment_import_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_id')->constrained('enrollment_imports')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('student_number', 64)->nullable()->index();
            $table->longText('normalized')->nullable();
            $table->string('action', 24)->index();
            $table->json('errors')->nullable();
            $table->boolean('applied')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('enrollment_record_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_id')->nullable()->constrained('enrollment_imports')->nullOnDelete();
            $table->foreignId('enrollment_record_id')->constrained('enrollment_records')->cascadeOnDelete();
            $table->string('action', 24);
            $table->longText('before')->nullable();
            $table->longText('after')->nullable();
            $table->string('source', 24)->default('csv');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('enrollment_records', function (Blueprint $table): void {
            $table->string('source', 24)->default('csv')->after('source_hash');
            $table->json('manual_fields')->nullable()->after('source');
            $table->foreignId('last_import_id')->nullable()->after('manual_fields')->constrained('enrollment_imports')->nullOnDelete();
            $table->timestamp('last_seen_at')->nullable()->after('last_import_id');
            $table->foreignId('first_seen_import_id')->nullable()->after('last_seen_at')->constrained('enrollment_imports')->nullOnDelete();
            $table->timestamp('minimized_at')->nullable()->after('first_seen_import_id');
        });

        Schema::table('applications', function (Blueprint $table): void {
            $table->string('academic_year', 32)->nullable()->after('program')->index();
            $table->string('semester', 32)->nullable()->after('academic_year')->index();
        });

        Schema::table('claiming_slots', function (Blueprint $table): void {
            $table->string('academic_year', 32)->nullable()->after('slot_date')->index();
            $table->string('semester', 32)->nullable()->after('academic_year')->index();
        });
    }

    public function down(): void
    {
        Schema::table('claiming_slots', function (Blueprint $table): void {
            $table->dropIndex(['academic_year']);
            $table->dropIndex(['semester']);
            $table->dropColumn(['academic_year', 'semester']);
        });

        Schema::table('applications', function (Blueprint $table): void {
            $table->dropIndex(['academic_year']);
            $table->dropIndex(['semester']);
            $table->dropColumn(['academic_year', 'semester']);
        });

        Schema::table('enrollment_records', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('last_import_id');
            $table->dropConstrainedForeignId('first_seen_import_id');
            $table->dropColumn(['source', 'manual_fields', 'last_seen_at', 'minimized_at']);
        });

        Schema::dropIfExists('enrollment_record_changes');
        Schema::dropIfExists('enrollment_import_rows');

        Schema::table('enrollment_imports', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('mapping_profile_id');
            $table->dropConstrainedForeignId('confirmed_by');
            $table->dropConstrainedForeignId('rolled_back_by');
            $table->dropIndex(['file_sha256']);
            $table->dropColumn([
                'operation', 'file_sha256', 'stored_path',
                'counts_new', 'counts_updated', 'counts_unchanged', 'counts_invalid',
                'counts_duplicate_in_file', 'counts_conflicts', 'counts_missing_from_file', 'counts_removed',
                'previewed_at', 'confirmed_at', 'rolled_back_at', 'remove_target_status', 'note',
            ]);
        });

        Schema::dropIfExists('import_mapping_profiles');
        Schema::dropIfExists('student_account_changes');
        Schema::dropIfExists('student_account_settings');
        Schema::dropIfExists('program_durations');
        Schema::dropIfExists('student_type_options');
    }
};
