<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/sign-in');

// Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/sign-in', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/sign-in', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/create-account', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/create-account', [RegisteredUserController::class, 'store'])->name('register.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
});

Route::post('/sign-out', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Student Portal
Route::prefix('student')->middleware(['auth', 'role:student'])->name('student.')->group(function (): void {
    Route::view('/dashboard', 'student.dashboard')->name('dashboard');
    Route::view('/application', 'student.application')->name('application');
    Route::view('/submitted', 'student.submitted')->name('submitted');
    Route::view('/status', 'student.status')->name('status');
    Route::view('/schedule', 'student.schedule')->name('schedule');
    Route::view('/notifications', 'student.notifications')->name('notifications');
    Route::view('/profile', 'student.profile')->name('profile');
});

// Registrar / ID Personnel Portal
Route::prefix('registrar')->middleware(['auth', 'role:registrar'])->name('registrar.')->group(function (): void {
    Route::view('/', 'registrar.overview')->name('overview');
    Route::view('/verification', 'registrar.verification')->name('verification');
    Route::view('/verification/review', 'registrar.review')->name('verification.review');
    Route::view('/verification/approved', 'registrar.approved')->name('verification.approved');
    Route::view('/verification/correction', 'registrar.correction')->name('verification.correction');
    Route::view('/verification/correction-sent', 'registrar.correction-sent')->name('verification.correction-sent');
    Route::view('/verification/reject', 'registrar.reject')->name('verification.reject');
    Route::view('/verification/rejected', 'registrar.rejected')->name('verification.rejected');
    Route::view('/claiming', 'registrar.claiming')->name('claiming');
    Route::view('/claiming-calendar', 'registrar.claiming-calendar')->name('claiming-calendar');
    Route::view('/claiming/student', 'registrar.claiming-student')->name('claiming.student');
    Route::view('/claiming/photo-needed', 'registrar.photo-needed')->name('claiming.photo-needed');
    Route::view('/claiming/ready', 'registrar.ready')->name('claiming.ready');
    Route::view('/claiming/ready-after-photo', 'registrar.ready-after-photo')->name('claiming.ready-after-photo');
    Route::view('/claiming/claimed', 'registrar.claimed')->name('claiming.claimed');
    Route::view('/no-shows', 'registrar.no-shows')->name('no-shows');
    Route::view('/records', 'registrar.records')->name('records');
});

// System Administrator Portal
Route::prefix('admin')->middleware(['auth', 'role:admin'])->name('admin.')->group(function (): void {
    Route::view('/', 'admin.dashboard')->name('dashboard');
    Route::view('/users', 'admin.users')->name('users');
    Route::view('/users/new', 'admin.user-form', ['isNew' => true])->name('users.new');
    Route::view('/users/edit', 'admin.user-form', ['isNew' => false])->name('users.edit');
    Route::view('/roles', 'admin.roles')->name('roles');
    Route::view('/reports', 'admin.reports')->name('reports');
    Route::view('/activity', 'admin.activity')->name('activity');
    Route::view('/settings', 'admin.settings')->name('settings');
});
