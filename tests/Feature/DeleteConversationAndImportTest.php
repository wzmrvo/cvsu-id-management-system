<?php

namespace Tests\Feature;

use App\Enums\ImportOperation;
use App\Enums\MessageCategory;
use App\Enums\UserRole;
use App\Models\EnrollmentImport;
use App\Models\EnrollmentRecord;
use App\Models\User;
use App\Services\Messaging\MessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteConversationAndImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_actor_can_delete_conversation_with_confirmation_modal_without_affecting_other_participant(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);
        $registrar = User::factory()->registrar()->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $svc = app(MessageService::class);
        $thread = $svc->createDirectThread($student, null, MessageCategory::Application, 'Student Question', 'Hello registrar');

        // Student sees Delete conversation modal button, deletes from own inbox
        $this->actingAs($student)->get("/student/messages/{$thread->public_id}")->assertOk()->assertSee('Delete conversation');
        $this->actingAs($student)->delete("/student/messages/{$thread->public_id}")->assertRedirect('/student/messages');
        $this->actingAs($student)->get('/student/messages')->assertOk()->assertDontSee('Student Question');

        // Registrar still sees it, then deletes from own inbox
        $this->actingAs($registrar)->get("/registrar/messages/{$thread->public_id}")->assertOk()->assertSee('Delete conversation');
        $this->actingAs($registrar)->delete("/registrar/messages/{$thread->public_id}")->assertRedirect('/registrar/messages');
        $this->actingAs($registrar)->get('/registrar/messages')->assertOk()->assertDontSee('Student Question');

        // Admin thread delete -> moves to Trash immediately
        $adminThread = $svc->createDirectThread($admin, $student, MessageCategory::Account, 'Admin Notice', 'Account check');
        $this->actingAs($admin)->get("/admin/messages/{$adminThread->public_id}")->assertOk()->assertSee('Delete conversation');
        $this->actingAs($admin)->delete("/admin/messages/{$adminThread->public_id}")->assertRedirect('/admin/messages');
        $this->actingAs($admin)->get('/admin/messages')->assertOk()->assertDontSee('Admin Notice');

        $this->assertSoftDeleted('message_threads', ['id' => $thread->id]);
        $this->assertSoftDeleted('message_threads', ['id' => $adminThread->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'messaging.conversation_deleted']);
        $this->assertDatabaseHas('data_management_runs', ['category' => 'messages', 'action' => 'trash']);

        // Student and Registrar cannot access Admin Trash or permanent purge
        $this->actingAs($student)->delete(route('admin.data.trash.purge', ['category' => 'messages', 'batch_id' => 'test']))->assertForbidden();
        $this->actingAs($registrar)->delete(route('admin.data.trash.purge', ['category' => 'messages', 'batch_id' => 'test']))->assertForbidden();
    }

    public function test_registrar_can_delete_old_csv_import_and_see_history_log(): void
    {
        $registrar = User::factory()->registrar()->create();
        $import = EnrollmentImport::query()->create([
            'filename' => 'old_batch_2025.csv',
            'operation' => ImportOperation::AddNew,
            'status' => 'completed',
            'imported_by' => $registrar->id,
        ]);
        EnrollmentRecord::factory()->create([
            'student_number' => '202499123',
            'import_id' => $import->id,
            'last_import_id' => $import->id,
        ]);

        $this->actingAs($registrar)->delete("/registrar/records/{$import->id}")->assertRedirect();

        $this->assertSoftDeleted('enrollment_imports', ['id' => $import->id]);
        $this->assertDatabaseHas('enrollment_records', ['student_number' => '202499123', 'import_id' => null]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'records.import_deleted']);

        $this->actingAs($registrar)->get('/registrar/records')
            ->assertOk()
            ->assertSee('Deleted import')
            ->assertSee('old_batch_2025.csv');
    }
}
