<?php

namespace Tests\Feature;

use App\Enums\DocumentType;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Setting;
use App\Models\User;
use App\Services\DataManagement\FileStorageMeter;
use App\Services\DocumentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_file_storage_meter_totals_orphan_detection_and_95_percent_block(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $student = User::factory()->create(['role' => UserRole::Student]);
        $app = Application::factory()->create(['user_id' => $student->id]);

        if (function_exists('imagejpeg')) {
            $largeImg = UploadedFile::fake()->image('large-photo.jpg', 1600, 1600);
            $doc = app(DocumentStore::class)->storeUpload($app, DocumentType::PhotoSubmitted, $largeImg, $student);
            $this->assertLessThanOrEqual(800, $doc->width);
            $this->assertLessThanOrEqual(800, $doc->height);
        } else {
            $largeImg = UploadedFile::fake()->create('large-photo.jpg', 120, 'image/jpeg');
            $doc = app(DocumentStore::class)->storeUpload($app, DocumentType::PhotoSubmitted, $largeImg, $student);
        }
        $this->assertTrue(Storage::disk('local')->exists($doc->path));

        // Put an orphan file with no DB row
        Storage::disk('local')->put('private/applications/orphan/ghost.jpg', str_repeat('a', 1024));

        $meter = app(FileStorageMeter::class);
        $summary = $meter->summary(true);

        $this->assertGreaterThanOrEqual(1, $summary['breakdown']['photos']['count']);
        $this->assertContains('private/applications/orphan/ghost.jpg', $summary['orphans']);
        $this->assertNotEmpty($summary['table_watch']);

        $this->actingAs($admin)->get(route('admin.data.overview'))
            ->assertOk()
            ->assertSee('Storage health (Uploaded files)')
            ->assertSee('Table watch (High-growth tables)');

        // Force 95%+ threshold by lowering limit to 10 MB and seeding a 10 MB doc
        Setting::query()->updateOrCreate(['key' => 'storage.file_limit_mb'], ['value' => ['value' => 10]]);
        $app->documents()->update(['size_bytes' => 10 * 1024 * 1024]);

        $this->assertTrue($meter->isUploadBlocked());
    }

    public function test_files_migrate_disk_command_copies_and_verifies_checksums(): void
    {
        Storage::fake('local');
        Storage::fake('secondary');

        Storage::disk('local')->put('private/applications/demo/test.png', 'png-bytes');

        $this->artisan('files:migrate-disk', ['from' => 'local', 'to' => 'secondary', '--dry-run' => true])
            ->assertExitCode(0);
        $this->assertFalse(Storage::disk('secondary')->exists('private/applications/demo/test.png'));

        $this->artisan('files:migrate-disk', ['from' => 'local', 'to' => 'secondary'])
            ->assertExitCode(0);
        $this->assertTrue(Storage::disk('secondary')->exists('private/applications/demo/test.png'));
        $this->assertSame('png-bytes', Storage::disk('secondary')->get('private/applications/demo/test.png'));
    }
}
