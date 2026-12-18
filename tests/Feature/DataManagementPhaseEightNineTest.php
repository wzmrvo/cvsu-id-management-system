<?php

namespace Tests\Feature;

use App\Enums\AcademicStatus;
use App\Enums\ApplicationStatus;
use App\Enums\DataSubjectRequestStatus;
use App\Enums\DataSubjectRequestType;
use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Enums\EnhancementStatus;
use App\Enums\ImportOperation;
use App\Enums\MessageCategory;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DataManagementRun;
use App\Models\DataSubjectRequest;
use App\Models\EnrollmentImport;
use App\Models\EnrollmentRecord;
use App\Models\NotificationLog;
use App\Models\PhotoEnhancement;
use App\Models\StudentAccountSetting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DataManagement\DataFilter;
use App\Services\DataManagement\TrashService;
use App\Services\Messaging\MessageService;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class DataManagementPhaseEightNineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    public function test_admin_student_destroy_moves_account_to_trash(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $studentUser = User::factory()->create([
            'role' => UserRole::Student,
            'student_number' => '202499001',
        ]);
        $setting = StudentAccountSetting::query()->create([
            'student_number' => '202499001',
            'user_id' => $studentUser->id,
            'academic_status' => AcademicStatus::Enrolled,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.students.destroy', $setting), [
                'reason' => 'Duplicate test account',
                'typed_confirm' => 'DELETE',
            ])
            ->assertRedirect();

        $this->assertSame(0, StudentAccountSetting::query()->where('id', $setting->id)->count());
        $this->assertSame(1, StudentAccountSetting::onlyTrashed()->where('id', $setting->id)->count());
        $this->assertSame(1, User::onlyTrashed()->where('id', $studentUser->id)->count());
        $this->assertSame(1, DataManagementRun::query()->where('category', 'accounts')->where('action', 'trash')->count());
    }

    public function test_records_import_destroy_moves_import_to_trash(): void
    {
        Storage::fake('local');

        $registrar = User::factory()->create(['role' => UserRole::Registrar]);
        Storage::disk('local')->put('imports/sample.csv', "student_number\n202499002\n");

        $import = EnrollmentImport::query()->create([
            'filename' => 'sample.csv',
            'operation' => ImportOperation::AddNew,
            'file_sha256' => hash('sha256', 'sample'),
            'stored_path' => 'imports/sample.csv',
            'status' => 'completed',
            'imported_by' => $registrar->id,
        ]);

        $this->actingAs($registrar)
            ->delete(route('registrar.records.destroy', $import))
            ->assertRedirect();

        $this->assertSame(0, EnrollmentImport::query()->where('id', $import->id)->count());
        $this->assertSame(1, EnrollmentImport::onlyTrashed()->where('id', $import->id)->count());
        $this->assertFalse(Storage::disk('local')->exists('imports/sample.csv'));
        $this->assertSame(1, DataManagementRun::query()->where('category', 'student_records')->where('action', 'trash')->count());
    }

    public function test_no_controllers_call_force_delete_or_truncate_directly(): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(app_path('Http/Controllers'))
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $contents = file_get_contents($file->getPathname()) ?: '';
            $this->assertDoesNotMatchRegularExpression('/->forceDelete\s*\(|->truncate\s*\(/i', $contents, "Disallowed direct destructive call in {$file->getFilename()}");
        }
    }

    public function test_permanent_purge_succeeds_for_every_category_with_foreign_keys_enabled(): void
    {
        Storage::fake('local');
        DB::statement('PRAGMA foreign_keys = ON');
        config(['data_management.allow_hard_delete' => true]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $student = User::factory()->create(['role' => UserRole::Student, 'student_number' => '202499777']);
        StudentAccountSetting::query()->create([
            'student_number' => '202499777',
            'user_id' => $student->id,
            'academic_status' => AcademicStatus::Enrolled,
        ]);

        // Seed data across every category
        $app = Application::factory()->create(['user_id' => $student->id, 'student_number' => '202499777']);
        $supersededDoc = ApplicationDocument::query()->create([
            'application_id' => $app->id,
            'type' => DocumentType::PhotoSubmitted,
            'disk' => 'local',
            'path' => 'apps/photo.jpg',
            'original_name' => 'photo.jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 10,
            'sha256' => hash('sha256', 'p'),
            'state' => DocumentState::Superseded,
            'uploaded_by' => $student->id,
        ]);
        PhotoEnhancement::query()->create([
            'application_id' => $app->id,
            'source_document_id' => $supersededDoc->id,
            'requested_by' => $student->id,
            'provider' => 'gd',
            'operations' => ['crop' => true],
            'status' => EnhancementStatus::Completed,
        ]);

        $import = EnrollmentImport::query()->create([
            'filename' => 'fk-test.csv',
            'operation' => ImportOperation::AddNew,
            'status' => 'completed',
            'imported_by' => $student->id,
        ]);
        EnrollmentRecord::factory()->create([
            'student_number' => '202499778',
            'import_id' => $import->id,
        ]);

        app(MessageService::class)->createDirectThread($student, $admin, MessageCategory::Account, 'FK Test', 'Hello');
        NotificationLog::query()->create([
            'user_id' => $student->id,
            'channel' => 'email',
            'template' => 'test',
            'dedupe_key' => 'fk-test-1',
            'status' => 'sent',
        ]);
        DataSubjectRequest::query()->create([
            'user_id' => $student->id,
            'type' => DataSubjectRequestType::Access,
            'details' => 'Access request',
            'status' => DataSubjectRequestStatus::Completed,
        ]);
        app(ActivityLogger::class)->log('auth.login', $student);

        $trashService = app(TrashService::class);
        $allFilter = DataFilter::fromArray(['preset' => 'all_eligible']);

        foreach (['photos_files', 'applications', 'student_records', 'messages', 'notifications', 'requests', 'activity_log', 'accounts'] as $cat) {
            $run = $trashService->execute($admin, 'trash', $cat, $allFilter, "Trash {$cat}");
            $purgeRun = $trashService->execute(
                $admin,
                'purge',
                $cat,
                DataFilter::fromArray(['preset' => 'batch_id', 'batch_id' => $run->batch_id]),
                "Purge {$cat}",
            );
            $this->assertSame('completed', $purgeRun->status, "Purge failed for {$cat}");
        }
    }

    public function test_bulk_trash_select_all_restore_and_permanent_purge_with_foreign_keys_enabled(): void
    {
        DB::statement('PRAGMA foreign_keys = ON');
        config(['data_management.allow_hard_delete' => true]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $student = User::factory()->create([
            'role' => UserRole::Student,
            'student_number' => '202499888',
            'is_active' => true,
        ]);

        $app = Application::factory()->create([
            'user_id' => $student->id,
            'student_number' => '202499888',
            'status' => ApplicationStatus::Submitted,
        ]);
        $supersededDoc = ApplicationDocument::factory()->create([
            'application_id' => $app->id,
            'type' => DocumentType::PhotoSubmitted,
            'state' => DocumentState::Superseded,
            'uploaded_by' => $student->id,
        ]);
        app(MessageService::class)->createDirectThread($student, $admin, MessageCategory::Account, 'Bulk Trash Test', 'Body');

        $student->update(['is_active' => false]);

        $trashService = app(TrashService::class);
        $allFilter = DataFilter::fromArray(['preset' => 'all_eligible']);

        $photoRun = $trashService->execute($admin, 'trash', 'photos_files', $allFilter, 'Trash photos');
        $appRun = $trashService->execute($admin, 'trash', 'applications', $allFilter, 'Trash apps');
        $msgRun = $trashService->execute($admin, 'trash', 'messages', $allFilter, 'Trash msgs');
        $acctRun = $trashService->execute($admin, 'trash', 'accounts', $allFilter, 'Trash accts');

        $page = $this->actingAs($admin)->get(route('admin.data.trash'));
        $page->assertOk()
            ->assertSee('Select all trash')
            ->assertSee('Select category')
            ->assertSee('Restore selected')
            ->assertSee('Delete selected permanently');

        $entries = [
            'photos_files|'.$photoRun->batch_id,
            'applications|'.$appRun->batch_id,
            'messages|'.$msgRun->batch_id,
            'accounts|'.$acctRun->batch_id,
        ];

        // Bulk restore all selected batches
        $this->actingAs($admin)->post(route('admin.data.trash.restore-bulk'), ['entries' => $entries])
            ->assertRedirect(route('admin.data.trash'))
            ->assertSessionHas('status');

        $this->assertNull($app->fresh()->deleted_at);
        $this->assertNull($student->fresh()->deleted_at);
        $this->assertNull($supersededDoc->fresh()->deleted_at);

        // Re-trash and bulk permanent purge (intentional out-of-order entries to verify server-side FK sorting)
        $photoRun2 = $trashService->execute($admin, 'trash', 'photos_files', $allFilter, 'Re-trash photos');
        $appRun2 = $trashService->execute($admin, 'trash', 'applications', $allFilter, 'Re-trash apps');
        $msgRun2 = $trashService->execute($admin, 'trash', 'messages', $allFilter, 'Re-trash msgs');
        $acctRun2 = $trashService->execute($admin, 'trash', 'accounts', $allFilter, 'Re-trash accts');

        $this->actingAs($admin)->delete(route('admin.data.trash.purge-bulk'), [
            'entries' => [
                'accounts|'.$acctRun2->batch_id,
                'applications|'.$appRun2->batch_id,
                'messages|'.$msgRun2->batch_id,
                'photos_files|'.$photoRun2->batch_id,
            ],
        ])->assertRedirect(route('admin.data.trash'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('application_documents', ['id' => $supersededDoc->id]);
        $this->assertDatabaseMissing('applications', ['id' => $app->id]);
        $this->assertDatabaseMissing('users', ['id' => $student->id]);
    }

    public function test_clear_temporary_data_button_modal_and_endpoint(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get(route('admin.data.overview'))
            ->assertOk()
            ->assertSee('Clear temporary data')
            ->assertSee('Clear temporary data?')
            ->assertDontSee('Run safe upkeep');

        $this->actingAs($admin)->post(route('admin.data.upkeep'))
            ->assertRedirect(route('admin.data.overview'))
            ->assertSessionHas('status', fn (string $msg) => str_contains($msg, 'Temporary data cleared:'));
    }
}
