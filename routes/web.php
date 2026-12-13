<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Student\StudentApplicationController;
use App\Http\Controllers\Student\StudentDashboardController;
use App\Http\Controllers\Student\StudentDocumentController;
use App\Http\Controllers\Student\StudentProfileController;
use App\Http\Controllers\Student\StudentStatusController;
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
    Route::get('/dashboard', StudentDashboardController::class)->name('dashboard');
    Route::get('/application', [StudentApplicationController::class, 'create'])->name('application');
    Route::post('/application', [StudentApplicationController::class, 'store'])->name('application.store');
    Route::get('/enrollment-lookup', [StudentApplicationController::class, 'lookup'])->middleware('throttle:30,1')->name('enrollment.lookup');
    Route::get('/claiming-slots', [StudentApplicationController::class, 'slots'])->name('claiming.slots');
    Route::get('/submitted', [StudentApplicationController::class, 'submitted'])->name('submitted');
    Route::get('/status', [StudentStatusController::class, 'show'])->name('status');
    Route::post('/application/{application}/resubmit', [StudentStatusController::class, 'resubmit'])->name('application.resubmit');
    Route::get('/documents/{document}', StudentDocumentController::class)->name('documents.show');
    Route::view('/schedule', 'student.schedule')->name('schedule');
    Route::get('/notifications', [StudentProfileController::class, 'notifications'])->name('notifications');
    Route::get('/profile', [StudentProfileController::class, 'show'])->name('profile');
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
