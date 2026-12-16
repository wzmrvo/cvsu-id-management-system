<?php

namespace Tests\Feature;

use App\Enums\AcademicStatus;
use App\Enums\ImportOperation;
use App\Enums\UserRole;
use App\Models\DataManagementRun;
use App\Models\EnrollmentImport;
use App\Models\StudentAccountSetting;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
