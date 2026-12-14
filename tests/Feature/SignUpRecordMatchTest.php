<?php

namespace Tests\Feature;

use App\Enums\AcademicStatus;
use App\Enums\ConsentPurpose;
use App\Models\EnrollmentRecord;
use App\Models\ProgramDuration;
use App\Models\StudentAccountSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SignUpRecordMatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_unmatched_student_number_and_graduated_student_are_blocked_with_neutral_messages(): void
    {
        $this->post('/create-account', [
            'account_type' => 'student',
            'student_number' => '202499999',
            'student_type_code' => 'new_freshman',
            'name' => 'Missing Student',
            'email' => 'missing.student@cvsu.edu.ph',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'agreed' => '1',
            'identity_declaration' => '1',
        ])->assertSessionHasErrors(['student_number' => 'We could not match your record. Contact the ID Office.']);

        $this->assertDatabaseMissing('users', ['email' => 'missing.student@cvsu.edu.ph']);

        EnrollmentRecord::factory()->create([
            'student_number' => '202099001',
            'first_name' => 'Grad',
            'last_name' => 'Student',
        ]);
        StudentAccountSetting::query()->create([
            'student_number' => '202099001',
            'academic_status' => AcademicStatus::Graduated,
        ]);

        $this->post('/create-account', [
            'account_type' => 'student',
            'student_number' => '202099001',
            'student_type_code' => 'regular',
            'name' => 'Grad Student',
            'email' => 'grad.student@cvsu.edu.ph',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'agreed' => '1',
            'identity_declaration' => '1',
        ])->assertSessionHasErrors(['student_number' => 'Please contact the ID Office.']);
    }

    public function test_sign_up_computes_graduation_flags_name_mismatch_and_blocks_duplicate(): void
    {
        EnrollmentRecord::factory()->create([
            'student_number' => '202499010',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'program' => 'BS Information Technology',
        ]);
        ProgramDuration::query()->create([
            'program' => 'BS Information Technology',
            'years' => 4,
            'is_confirmed' => true,
        ]);

        // Irregular requires irregular_reason_code
        $this->post('/create-account', [
            'account_type' => 'student',
            'student_number' => '202499010',
            'student_type_code' => 'irregular',
            'name' => 'Juan Dela Cruz',
            'email' => 'juan.dup@cvsu.edu.ph',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'agreed' => '1',
            'identity_declaration' => '1',
        ])->assertSessionHasErrors('irregular_reason_code');

        // Sign up with mismatched name sets identity_flag = name_mismatch and computes 2028
        $this->post('/create-account', [
            'account_type' => 'student',
            'student_number' => '202499010',
            'student_type_code' => 'regular',
            'name' => 'Different Name',
            'email' => 'juan.matched@cvsu.edu.ph',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'agreed' => '1',
            'identity_declaration' => '1',
        ])->assertRedirect('/student/dashboard');

        $user = User::query()->where('email', 'juan.matched@cvsu.edu.ph')->firstOrFail();
        $setting = StudentAccountSetting::query()->where('student_number', '202499010')->firstOrFail();

        $this->assertSame('name_mismatch', $setting->identity_flag);
        $this->assertSame(2028, $setting->expected_graduation_year);
        $this->assertSame('computed', $setting->expected_graduation_source);
        $this->assertDatabaseHas('consents', [
            'user_id' => $user->id,
            'purpose' => ConsentPurpose::IdentityDeclaration->value,
        ]);

        // Profile shows classification + Ask the ID Office link
        $this->actingAs($user)->get('/student/profile')
            ->assertOk()
            ->assertSee('Regular')
            ->assertSee('2028')
            ->assertSee('Ask the ID Office to change');

        // Duplicate student number gets neutral message
        auth()->logout();
        $this->post('/create-account', [
            'account_type' => 'student',
            'student_number' => '202499010',
            'student_type_code' => 'regular',
            'name' => 'Second Attempt',
            'email' => 'second.attempt@cvsu.edu.ph',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'agreed' => '1',
            'identity_declaration' => '1',
        ])->assertSessionHasErrors(['student_number' => 'We could not match your record. Contact the ID Office.']);
    }
}
