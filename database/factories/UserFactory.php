<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'name' => fake()->name(),
            'email' => fake()->unique()->userName().'@example.test',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Student,
            'approval_status' => ApprovalStatus::Approved,
            'student_number' => 'DEMO-'.fake()->unique()->numerify('######'),
            'employee_id' => null,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function registrar(ApprovalStatus $approval = ApprovalStatus::Approved): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::Registrar,
            'approval_status' => $approval,
            'student_number' => null,
            'employee_id' => 'EMP-'.fake()->unique()->numerify('####'),
            'is_active' => $approval === ApprovalStatus::Approved,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::Admin,
            'approval_status' => ApprovalStatus::Approved,
            'student_number' => null,
            'employee_id' => 'ADM-'.fake()->unique()->numerify('####'),
            'is_active' => true,
        ]);
    }
}
