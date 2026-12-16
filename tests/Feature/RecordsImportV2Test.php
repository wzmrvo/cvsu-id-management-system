<?php

namespace Tests\Feature;

use App\Enums\AcademicStatus;
use App\Enums\ImportOperation;
use App\Enums\UserRole;
use App\Jobs\ApplyEnrollmentImportJob;
use App\Jobs\StageEnrollmentImportJob;
use App\Models\Application;
use App\Models\EnrollmentImport;
use App\Models\EnrollmentRecord;
use App\Models\StudentAccountSetting;
use App\Models\User;
use App\Services\Records\EnrollmentNormalizationService;
use App\Services\Records\RecordsImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RecordsImportV2Test extends TestCase
{
    use RefreshDatabase;

    public function test_normalization_rules_cover_names_blood_phone_and_student_number(): void
    {
        $norm = app(EnrollmentNormalizationService::class);

        $this->assertTrue($norm->middleNamesEqual('R', 'R.'));
        $this->assertSame('Male', $norm->normalizeSex('m'));
        $this->assertSame('Female', $norm->normalizeSex('FEMALE'));
        $this->assertSame(['value' => 'O+', 'valid' => true], $norm->normalizeBloodType(' o+ '));
        $this->assertFalse($norm->normalizeBloodType('Z+')['valid']);
        $this->assertSame('09171234567', $norm->normalizePhone('0917-123-4567'));
        $this->assertSame('0917-123-4567', $norm->formatPhone('09171234567'));
        $this->assertSame('09*****4567', $norm->maskPhone('09171234567'));

        $sci = $norm->normalizeStudentNumber('2.024E+08');
        $this->assertNotEmpty($sci['errors']);

        $ok = $norm->normalizeStudentNumber('2024-000 59');
        $this->assertSame('202400059', $ok['value']);
        $this->assertEmpty($ok['errors']);
    }

    public function test_add_new_update_sync_remove_same_file_and_rollback_workflow(): void
    {
        Queue::fake();

        $student = User::factory()->create(['role' => UserRole::Student]);
        $registrar = User::factory()->registrar()->create();

        $this->actingAs($student)->get('/registrar/records')->assertForbidden();

        // 1. AddNew with BOM + semicolon delimiter + trailing blank line
        $csv1 = "\xEF\xBB\xBFstudent_number;last_name;first_name;middle_name;program;sex;blood_type;guardian_name;guardian_contact\n"
            ."202499001;Dela Cruz;Juan;R;BS Information Technology;Male;o+;Maria Dela Cruz;0917-123-4567\n"
            ."202499002;Santos;Ana;M.;BS Computer Science;Female;A-;Pedro Santos;09181234567\n\n";

        $file1 = UploadedFile::fake()->createWithContent('batch1.csv', $csv1);
        $this->actingAs($registrar)->post('/registrar/records/upload', [
            'csv' => $file1,
            'operation' => 'add_new',
        ])->assertRedirect();

        $import1 = EnrollmentImport::query()->latest('id')->firstOrFail();

        $mapping = [
            'student_number' => 'student_number',
            'last_name' => 'last_name',
            'first_name' => 'first_name',
            'middle_name' => 'middle_name',
            'program' => 'program',
            'sex' => 'sex',
            'blood_type' => 'blood_type',
            'guardian_name' => 'guardian_name',
            'guardian_contact' => 'guardian_contact',
        ];

        $svc = app(RecordsImportService::class);
        $svc->saveMappingAndStage($import1, $mapping, $registrar, 'Default', true);
        // Execute queued jobs directly
        Queue::assertPushed(StageEnrollmentImportJob::class);
        app()->call([new StageEnrollmentImportJob($import1->id, $mapping), 'handle']);

        $import1->refresh();
        $this->assertSame('previewed', $import1->status);
        $this->assertSame(2, $import1->counts_new);

        $svc->confirmAndApply($import1, $registrar);
        app()->call([new ApplyEnrollmentImportJob($import1->id, $registrar->id), 'handle']);

        $this->assertDatabaseHas('enrollment_records', [
            'student_number' => '202499001',
            'blood_type' => 'O+',
        ]);

        // Same file + same operation blocked without override
        $file1Dup = UploadedFile::fake()->createWithContent('batch1.csv', $csv1);
        $this->actingAs($registrar)->post('/registrar/records/upload', [
            'csv' => $file1Dup,
            'operation' => 'add_new',
        ])->assertSessionHasErrors('csv');

        // Manual edit conflict test
        $rec1 = EnrollmentRecord::query()->where('student_number', '202499001')->firstOrFail();
        $svc->manualEditRecord($rec1, ['program' => 'BS Data Science'], $registrar, 'Registrar correction');

        $csv2 = "student_number,last_name,first_name,middle_name,program,sex,blood_type,guardian_name,guardian_contact\n"
            ."202499001,Dela Cruz,Juan,R.,BS Information Technology,Male,O+,Maria Dela Cruz,09171234567\n";
        $file2 = UploadedFile::fake()->createWithContent('batch2.csv', $csv2);
        $import2 = $svc->storeUpload($file2, $registrar, ImportOperation::Update);
        app()->call([new StageEnrollmentImportJob($import2->id, $mapping), 'handle']);
        $import2->refresh();
        $this->assertSame(1, $import2->counts_conflicts);

        // Apply keeping manual edit
        $svc->confirmAndApply($import2, $registrar, 'keep_mine');
        app()->call([new ApplyEnrollmentImportJob($import2->id, $registrar->id, 'keep_mine'), 'handle']);
        $this->assertSame('BS Data Science', $rec1->fresh()->program);

        // Remove operation sets graduated without deleting record
        $csvRemove = "student_number\n202499002\n";
        $fileRemove = UploadedFile::fake()->createWithContent('remove.csv', $csvRemove);
        $importRemove = $svc->storeUpload($fileRemove, $registrar, ImportOperation::Remove, 'graduated', 'Batch graduation');
        app()->call([new StageEnrollmentImportJob($importRemove->id, ['student_number' => 'student_number']), 'handle']);
        $svc->confirmAndApply($importRemove->fresh(), $registrar);
        app()->call([new ApplyEnrollmentImportJob($importRemove->id, $registrar->id), 'handle']);

        $this->assertDatabaseHas('enrollment_records', ['student_number' => '202499002']);
        $this->assertSame(
            AcademicStatus::Graduated,
            StudentAccountSetting::query()->where('student_number', '202499002')->firstOrFail()->academic_status,
        );

        // Error CSV contains no sensitive guardian data
        $errResp = $this->actingAs($registrar)->get("/registrar/records/{$import1->id}/errors");
        $errResp->assertOk();
        $this->assertStringNotContainsString('Maria Dela Cruz', $errResp->streamedContent());

        // Rollback blocked when application exists
        $import3 = $svc->storeUpload(
            UploadedFile::fake()->createWithContent('batch3.csv', "student_number,last_name,first_name,program\n202499003,Reyes,Mark,BS IT\n"),
            $registrar,
            ImportOperation::AddNew,
        );
        app()->call([new StageEnrollmentImportJob($import3->id, $mapping), 'handle']);
        $svc->confirmAndApply($import3->fresh(), $registrar);
        app()->call([new ApplyEnrollmentImportJob($import3->id, $registrar->id), 'handle']);

        Application::factory()->create(['student_number' => '202499003']);
        $blocked = $svc->rollbackLatest($import3->fresh(), $registrar);
        $this->assertSame(['202499003'], $blocked);
        $this->assertDatabaseHas('enrollment_records', ['student_number' => '202499003']);
    }

    public function test_live_student_records_add_edit_export_and_trash_delete(): void
    {
        $registrar = User::factory()->registrar()->create();

        // Add single student record without CSV
        $this->actingAs($registrar)->post(route('registrar.records.manual-add'), [
            'student_number' => '202499555',
            'last_name' => 'Santos',
            'first_name' => 'Elena',
            'program' => 'BS Information Technology',
            'academic_year' => '2026-2027',
            'semester' => '1st',
            'email' => 'elena.santos@cvsu.edu.ph',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $record = EnrollmentRecord::query()->where('student_number', '202499555')->firstOrFail();
        $this->assertSame('manual', $record->source);

        // Search live table
        $this->actingAs($registrar)->get(route('registrar.records', ['q' => '202499555']))
            ->assertOk()
            ->assertSee('Elena')
            ->assertSee('202499555');

        // Edit in real time
        $this->actingAs($registrar)->post(route('registrar.records.manual-edit', $record), [
            'last_name' => 'Santos-Cruz',
            'first_name' => 'Elena',
            'program' => 'BS Computer Science',
        ])->assertRedirect();

        $record->refresh();
        $this->assertSame('Santos-Cruz', $record->last_name);
        $this->assertContains('last_name', $record->manual_fields ?? []);

        // Export Live Master CSV reflects the edited record
        $export = $this->actingAs($registrar)->get(route('registrar.records.export'));
        $export->assertOk();
        $csvText = $export->streamedContent();
        $this->assertStringContainsString('202499555', $csvText);
        $this->assertStringContainsString('Santos-Cruz', $csvText);

        // Delete moves to Trash and excludes from live export
        $this->actingAs($registrar)->delete(route('registrar.records.manual-delete', $record))
            ->assertRedirect();
        $this->assertSoftDeleted('enrollment_records', ['id' => $record->id]);

        $exportAfter = $this->actingAs($registrar)->get(route('registrar.records.export'));
        $this->assertStringNotContainsString('202499555', $exportAfter->streamedContent());
    }
}
