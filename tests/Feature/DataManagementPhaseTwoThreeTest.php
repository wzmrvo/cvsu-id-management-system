<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DataManagementRun;
use App\Models\NotificationLog;
use App\Models\TrashFile;
use App\Models\User;
use App\Services\DataManagement\ArchiveExportService;
use App\Services\DataManagement\ConfirmationService;
use App\Services\DataManagement\DataFilter;
use App\Services\DataManagement\SnapshotService;
use App\Services\DataManagement\StorageMeter;
use App\Services\DataManagement\TrashService;
use Database\Seeders\SettingsSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataManagementPhaseTwoThreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    public function test_date_filter_enforces_retention_floor_unless_overridden(): void
    {
        $filter = DataFilter::fromArray(['preset' => 'older_than_7d']);
        $bounds = $filter->resolveBounds(90);

        $this->assertNotNull($bounds['before']);
        // Floor is 90 days, so cutoff must be at least 89 days ago
        $this->assertTrue($bounds['before']->lessThan(now()->subDays(89)));

        config(['data_management.allow_floor_override' => true]);
        $overrideFilter = DataFilter::fromArray(['preset' => 'older_than_7d', 'override_floor' => true]);
        $overrideBounds = $overrideFilter->resolveBounds(90);
        $this->assertTrue($overrideBounds['before']->greaterThan(now()->subDays(10)));
    }

    public function test_trash_and_restore_applications_with_files_and_purge_gate(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'password' => Hash::make('AdminPass123!'),
        ]);
        $student = User::factory()->create(['role' => UserRole::Student]);

        $app = Application::factory()->create([
            'user_id' => $student->id,
            'status' => ApplicationStatus::Submitted,
            'created_at' => now()->subDays(120),
        ]);
        DB::table('applications')->where('id', $app->id)->update(['created_at' => now()->subDays(120)]);

        Storage::disk('local')->put('applications/test-photo.jpg', 'fake-image-bytes');
        $doc = ApplicationDocument::query()->create([
            'application_id' => $app->id,
            'type' => DocumentType::PhotoSubmitted,
            'disk' => 'local',
            'path' => 'applications/test-photo.jpg',
            'original_name' => 'test-photo.jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 16,
            'sha256' => hash('sha256', 'fake-image-bytes'),
            'state' => DocumentState::Active,
            'uploaded_by' => $student->id,
        ]);

        $filter = DataFilter::fromArray(['preset' => 'older_than_90d']);
        $trashService = app(TrashService::class);
        $run = $trashService->execute($admin, 'trash', 'applications', $filter, 'Quarterly cleanup');

        $this->assertSame('completed', $run->status);
        $this->assertSame(0, Application::query()->count());
        $this->assertSame(1, Application::onlyTrashed()->count());
        $this->assertFalse(Storage::disk('local')->exists('applications/test-photo.jpg'));
        $trashFile = TrashFile::query()->where('source_id', $doc->id)->first();
        $this->assertNotNull($trashFile);
        $this->assertTrue(Storage::disk('local')->exists($trashFile->trash_path));

        // Restore by batch_id
        $restoreFilter = DataFilter::fromArray(['preset' => 'batch_id', 'batch_id' => $run->batch_id]);
        $trashService->execute($admin, 'restore', 'applications', $restoreFilter, 'Restore test');

        $this->assertSame(1, Application::query()->count());
        $this->assertTrue(Storage::disk('local')->exists('applications/test-photo.jpg'));

        // Re-trash and test purge gate
        $run2 = $trashService->execute($admin, 'trash', 'applications', $filter, 'Re-trash');
        $purgeFilter = DataFilter::fromArray(['preset' => 'batch_id', 'batch_id' => $run2->batch_id]);

        config(['data_management.allow_hard_delete' => false]);
        try {
            $trashService->execute($admin, 'purge', 'applications', $purgeFilter, 'Purge attempt');
            $this->fail('Expected DomainException when ALLOW_DATA_HARD_DELETE=false');
        } catch (DomainException $e) {
            $this->assertStringContainsString('ALLOW_DATA_HARD_DELETE', $e->getMessage());
        }

        config(['data_management.allow_hard_delete' => true]);
        $trashService->execute($admin, 'purge', 'applications', $purgeFilter, 'Confirmed purge');
        $this->assertSame(0, Application::withTrashed()->count());
        $this->assertFalse(Storage::disk('local')->exists('applications/test-photo.jpg'));
        $this->assertGreaterThanOrEqual(4, DataManagementRun::query()->count());
    }

    public function test_accounts_category_excludes_active_admins_and_self(): void
    {
        $admin1 = User::factory()->create(['role' => UserRole::Admin]);
        $admin2 = User::factory()->create(['role' => UserRole::Admin]);
        $student = User::factory()->create(['role' => UserRole::Student]);

        DB::table('users')->update(['created_at' => now()->subDays(120)]);

        $filter = DataFilter::fromArray(['preset' => 'older_than_90d']);
        $snapshot = app(SnapshotService::class)->build('accounts', 'trash', $filter, $admin1->id);

        $this->assertSame(1, $snapshot['counts']['users']);
        $this->assertSame(2, $snapshot['excluded']['protected_admins_or_self']);

        // Recent deactivated account matches 'deactivated' preset regardless of 90d retention floor
        $recentDeactivated = User::factory()->create(['role' => UserRole::Student, 'is_active' => false]);
        $deactivatedSnap = app(SnapshotService::class)->build(
            'accounts',
            'trash',
            DataFilter::fromArray(['preset' => 'deactivated']),
            $admin1->id,
        );
        $this->assertSame(1, $deactivatedSnap['counts']['users']);

        // Recent active account matches 'all_eligible' preset immediately
        $allSnap = app(SnapshotService::class)->build(
            'accounts',
            'trash',
            DataFilter::fromArray(['preset' => 'all_eligible']),
            $admin1->id,
        );
        $this->assertSame(2, $allSnap['counts']['users']);
    }

    public function test_confirmation_service_issues_and_consumes_one_time_token(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'password' => Hash::make('SecretPass123!'),
        ]);
        $student = User::factory()->create(['role' => UserRole::Student]);
        NotificationLog::query()->create([
            'user_id' => $student->id,
            'channel' => 'email',
            'template' => 'test',
            'dedupe_key' => 'k1',
            'status' => 'sent',
        ]);
        DB::table('notification_logs')->update(['created_at' => now()->subDays(60)]);

        $filter = DataFilter::fromArray(['preset' => 'older_than_30d']);
        $snapshot = app(SnapshotService::class)->build('notifications', 'trash', $filter, $admin->id);
        $this->assertSame(1, $snapshot['total']);

        $confirm = app(ConfirmationService::class);
        $issued = $confirm->issueToken(
            actor: $admin,
            action: 'trash',
            category: 'notifications',
            filter: $filter,
            snapshot: $snapshot,
            password: 'SecretPass123!',
            typedPhrase: 'TRASH 1',
            exportAcknowledged: true,
            ip: '127.0.0.1',
            userAgent: 'PHPUnit',
        );

        $token = $confirm->consumeToken($admin, $issued['token'], '127.0.0.1', 'PHPUnit');
        $this->assertNotNull($token->used_at);

        $this->expectException(DomainException::class);
        $confirm->consumeToken($admin, $issued['token'], '127.0.0.1', 'PHPUnit');
    }

    public function test_archive_export_redacts_sensitive_columns_and_storage_meter_works(): void
    {
        Storage::fake('local');

        $student = User::factory()->create(['role' => UserRole::Student]);
        $app = Application::factory()->create([
            'user_id' => $student->id,
            'street_address' => '123 Secret Street',
            'guardian_name' => 'Secret Guardian',
            'guardian_contact' => '09171234567',
        ]);

        $archive = app(ArchiveExportService::class)->exportTableRows(
            batchId: 'batch-test-1',
            category: 'applications',
            table: 'applications',
            ids: [$app->id],
        );

        $this->assertTrue(Storage::disk('local')->exists($archive['path']));
        $this->assertNotEmpty($archive['sha256']);
        $decoded = gzdecode(Storage::disk('local')->get($archive['path']));
        $this->assertStringContainsString('[REDACTED]', (string) $decoded);
        $this->assertStringNotContainsString('123 Secret Street', (string) $decoded);

        $meter = app(StorageMeter::class)->measure();
        $this->assertSame(512, $meter['limit_mb']);
        $this->assertArrayHasKey('band', $meter);
        $this->assertNotEmpty($meter['tables']);
    }
}
