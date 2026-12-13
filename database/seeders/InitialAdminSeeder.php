<?php

namespace Database\Seeders;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class InitialAdminSeeder extends Seeder
{
    /**
     * Seed the initial system administrator from environment credentials.
     */
    public function run(): void
    {
        $email = (string) env('INITIAL_ADMIN_EMAIL', '');
        $password = (string) env('INITIAL_ADMIN_PASSWORD', '');

        if ($email === '' || $password === '') {
            if (app()->environment(['local', 'testing'])) {
                $email = $email !== '' ? $email : 'admin@example.test';
                $password = $password !== '' ? $password : 'LocalDemoAdmin!2026';
            } else {
                throw new RuntimeException('INITIAL_ADMIN_EMAIL and INITIAL_ADMIN_PASSWORD must be set in non-local environments.');
            }
        }

        if (! app()->environment(['local', 'testing'])) {
            $weakPasswords = ['password', 'admin', '12345678', 'admin123', 'qwerty123'];
            if (strlen($password) < 12 || in_array(strtolower($password), $weakPasswords, true)) {
                throw new RuntimeException('INITIAL_ADMIN_PASSWORD is too weak for non-local environments (minimum 12 characters).');
            }
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'System Administrator',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'role' => UserRole::Admin,
                'approval_status' => ApprovalStatus::Approved,
                'is_active' => true,
            ],
        );
    }
}
