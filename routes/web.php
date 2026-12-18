<?php

use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminMessageController;
use App\Http\Controllers\Admin\DataManagementController;
use App\Http\Controllers\Admin\StudentAccountController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\PrivacyRequestController;
use App\Http\Controllers\RecordsImportController;
use App\Http\Controllers\Registrar\RegistrarController;
use App\Http\Controllers\Registrar\RegistrarMessageController;
use App\Http\Controllers\Registrar\StudentTypeController;
use App\Http\Controllers\Staff\DirectEmailController;
use App\Http\Controllers\Student\StudentApplicationController;
use App\Http\Controllers\Student\StudentDashboardController;
use App\Http\Controllers\Student\StudentDocumentController;
use App\Http\Controllers\Student\StudentMessageController;
use App\Http\Controllers\Student\StudentProfileController;
use App\Http\Controllers\Student\StudentScheduleController;
use App\Http\Controllers\Student\StudentStatusController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/sign-in');
Route::get('/health', HealthController::class)->middleware('throttle:60,1')->name('health');

// Public Legal Pages
Route::get('/privacy', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/terms', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/cookies', [LegalController::class, 'cookies'])->name('legal.cookies');
Route::get('/privacy/versions/{version}', [LegalController::class, 'version'])->name('legal.privacy.version');
Route::get('/legal/versions/{type}/{version}', [LegalController::class, 'version'])->name('legal.version');
Route::get('/privacy/rights', [LegalController::class, 'rights'])->name('legal.rights');

Route::middleware('auth')->group(function (): void {
    Route::get('/privacy/reconsent', [LegalController::class, 'reconsent'])->name('legal.reconsent');
    Route::post('/privacy/reconsent', [LegalController::class, 'storeReconsent'])->name('legal.reconsent.store');
    Route::post('/privacy/requests', [PrivacyRequestController::class, 'store'])->name('privacy.requests.store');
    Route::post('/privacy/consents/withdraw', [PrivacyRequestController::class, 'withdrawConsent'])->name('privacy.consents.withdraw');
});

Route::post('/academic-year', AcademicYearController::class)
    ->middleware(['auth', 'role:admin,registrar'])
    ->name('academic-year.update');

// Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/sign-in', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/sign-in', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/create-account', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/create-account', [RegisteredUserController::class, 'store'])->name('register.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password-code', [NewPasswordController::class, 'showCodeForm'])->name('password.code.form');
    Route::post('/reset-password-code', [NewPasswordController::class, 'resetWithCode'])->name('password.code.verify');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.update');

    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
    Route::get('/auth/google/complete', [GoogleAuthController::class, 'showComplete'])->name('auth.google.complete.form');
    Route::post('/auth/google/complete', [GoogleAuthController::class, 'complete'])->name('auth.google.complete.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/account/security', [AccountPasswordController::class, 'show'])->name('account.security');
    Route::post('/account/password/send-code', [AccountPasswordController::class, 'sendCode'])->name('account.password.send-code');
    Route::post('/account/password/update', [AccountPasswordController::class, 'update'])->name('account.password.update');
    Route::post('/account/password/forgot/send-code', [AccountPasswordController::class, 'sendForgotCode'])->name('account.password.forgot.send-code');
    Route::post('/account/password/forgot/reset', [AccountPasswordController::class, 'resetForgot'])->name('account.password.forgot.reset');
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
    Route::delete('/application/{application}', [StudentStatusController::class, 'destroy'])->name('application.destroy');
    Route::get('/documents/{document}', StudentDocumentController::class)->name('documents.show');
    Route::get('/schedule', [StudentScheduleController::class, 'show'])->name('schedule');
    Route::get('/schedule/{schedule}/slip', [StudentScheduleController::class, 'downloadSlip'])->name('schedule.slip');
    Route::post('/schedule/reschedule', [StudentScheduleController::class, 'reschedule'])->name('schedule.reschedule');
    Route::get('/notifications', [StudentProfileController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/read-all', [StudentProfileController::class, 'markAllNotificationsRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [StudentProfileController::class, 'markNotificationRead'])->name('notifications.read');
    Route::get('/messages', [StudentMessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/create', [StudentMessageController::class, 'create'])->name('messages.create');
    Route::post('/messages', [StudentMessageController::class, 'store'])->middleware('throttle:10,1')->name('messages.store');
    Route::get('/messages/{thread}', [StudentMessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{thread}/reply', [StudentMessageController::class, 'reply'])->middleware('throttle:15,1')->name('messages.reply');
    Route::delete('/messages/{thread}', [StudentMessageController::class, 'destroy'])->name('messages.destroy');
    Route::get('/profile', [StudentProfileController::class, 'show'])->name('profile');
});

// Registrar / ID Personnel Portal
Route::prefix('registrar')->middleware(['auth', 'role:registrar'])->name('registrar.')->group(function (): void {
    Route::get('/', [RegistrarController::class, 'overview'])->name('overview');
    Route::get('/verification', [RegistrarController::class, 'verification'])->name('verification');
    Route::get('/verification/review', [RegistrarController::class, 'review'])->name('verification.review');
    Route::get('/verification/{application}/preview-pdf', [RegistrarController::class, 'previewPdf'])->name('verification.preview-pdf');
    Route::post('/verification/{application}/decide', [RegistrarController::class, 'decide'])->name('verification.decide');
    Route::post('/verification/{application}/spot-edit', [RegistrarController::class, 'spotEdit'])->name('verification.spot-edit');
    Route::post('/verification/{application}/enhance-photo', [RegistrarController::class, 'enhancePhoto'])->name('verification.enhance-photo');
    Route::post('/verification/{application}/replace-photo', [RegistrarController::class, 'replacePhoto'])->name('verification.replace-photo');
    Route::view('/verification/approved', 'registrar.approved')->name('verification.approved');
    Route::view('/verification/correction', 'registrar.correction')->name('verification.correction');
    Route::view('/verification/correction-sent', 'registrar.correction-sent')->name('verification.correction-sent');
    Route::view('/verification/reject', 'registrar.reject')->name('verification.reject');
    Route::view('/verification/rejected', 'registrar.rejected')->name('verification.rejected');

    Route::get('/claiming', [RegistrarController::class, 'claiming'])->middleware('throttle:60,1')->name('claiming');
    Route::get('/claiming-calendar', [RegistrarController::class, 'claimingCalendar'])->name('claiming-calendar');
    Route::post('/claiming-calendar/date', [RegistrarController::class, 'updateCalendarDate'])->name('claiming-calendar.date');
    Route::post('/claiming-slots/{slot}/toggle', [RegistrarController::class, 'toggleSlot'])->name('claiming-slots.toggle');
    Route::post('/claiming/{schedule}/verify', [RegistrarController::class, 'verifySecond'])->name('claiming.verify');
    Route::post('/claiming/{schedule}/signature', [RegistrarController::class, 'captureDeskSignature'])->name('claiming.signature');
    Route::post('/printing/{application}/jobs', [RegistrarController::class, 'createPrintJob'])->name('printing.create');
    Route::get('/printing/jobs/{job}/pdf', [RegistrarController::class, 'streamPrintJobPdf'])->name('printing.pdf');
    Route::post('/printing/jobs/{job}/printed', [RegistrarController::class, 'markJobPrinted'])->name('printing.printed');
    Route::post('/claiming/{application}/claim', [RegistrarController::class, 'markClaimed'])->name('claiming.mark-claimed');

    Route::view('/claiming/student', 'registrar.claiming-student')->name('claiming.student');
    Route::view('/claiming/photo-needed', 'registrar.photo-needed')->name('claiming.photo-needed');
    Route::view('/claiming/ready', 'registrar.ready')->name('claiming.ready');
    Route::view('/claiming/ready-after-photo', 'registrar.ready-after-photo')->name('claiming.ready-after-photo');
    Route::view('/claiming/claimed', 'registrar.claimed')->name('claiming.claimed');
    Route::get('/no-shows', [RegistrarController::class, 'noShows'])->name('no-shows');

    Route::get('/records', [RecordsImportController::class, 'index'])->name('records');
    Route::get('/records/template', [RecordsImportController::class, 'templateCsv'])->name('records.template');
    Route::get('/records/export', [RecordsImportController::class, 'exportCsv'])->name('records.export');
    Route::post('/records/manual-add', [RecordsImportController::class, 'manualStore'])->name('records.manual-add');
    Route::delete('/records/manual/{record}', [RecordsImportController::class, 'destroyRecord'])->name('records.manual-delete');
    Route::post('/records/upload', [RecordsImportController::class, 'upload'])->middleware('throttle:15,1')->name('records.upload');
    Route::post('/records/{import}/stage', [RecordsImportController::class, 'stage'])->name('records.stage');
    Route::post('/records/{import}/confirm', [RecordsImportController::class, 'confirm'])->name('records.confirm');
    Route::post('/records/{import}/rollback', [RecordsImportController::class, 'rollback'])->name('records.rollback');
    Route::delete('/records/{import}', [RecordsImportController::class, 'destroy'])->name('records.destroy');
    Route::get('/records/{import}/errors', [RecordsImportController::class, 'errorsCsv'])->name('records.errors');
    Route::get('/records/{record}/manual-edit', fn () => redirect()->route('registrar.records'));
    Route::post('/records/{record}/manual-edit', [RecordsImportController::class, 'manualEdit'])->name('records.manual-edit');
    Route::get('/students', [StudentAccountController::class, 'index'])->name('students');
    Route::get('/student-types', [StudentTypeController::class, 'index'])->name('student-types');
    Route::post('/student-types/{student}/decide', [StudentTypeController::class, 'decide'])->name('student-types.decide');
    Route::post('/students/{student}', [StudentAccountController::class, 'update'])->name('students.update');
    Route::post('/records/import-csv', [RegistrarController::class, 'importCsv'])->name('records.import-csv');
    Route::get('/documents/{document}', [RegistrarController::class, 'document'])->name('documents.show');

    Route::get('/messages', [RegistrarMessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/users/search', [RegistrarMessageController::class, 'searchUsers'])->name('messages.users.search');
    Route::get('/messages/create', [RegistrarMessageController::class, 'create'])->name('messages.create');
    Route::post('/messages', [RegistrarMessageController::class, 'store'])->middleware('throttle:20,1')->name('messages.store');
    Route::get('/messages/announcements', [RegistrarMessageController::class, 'announcements'])->name('messages.announcements');
    Route::post('/messages/announcements/preview', [RegistrarMessageController::class, 'previewAnnouncement'])->name('messages.announcements.preview');
    Route::post('/messages/announcements', [RegistrarMessageController::class, 'storeAnnouncementDraft'])->middleware('throttle:10,1')->name('messages.announcements.store');
    Route::post('/messages/announcements/{announcement}/confirm', [RegistrarMessageController::class, 'confirmAnnouncement'])->middleware('throttle:10,1')->name('messages.announcements.confirm');
    Route::post('/messages/announcements/{announcement}/cancel', [RegistrarMessageController::class, 'cancelAnnouncement'])->name('messages.announcements.cancel');
    Route::get('/messages/{thread}', [RegistrarMessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{thread}/reply', [RegistrarMessageController::class, 'reply'])->middleware('throttle:20,1')->name('messages.reply');
    Route::post('/messages/{thread}/status', [RegistrarMessageController::class, 'updateStatus'])->name('messages.status');
    Route::delete('/messages/{thread}', [RegistrarMessageController::class, 'destroy'])->name('messages.destroy');

    Route::get('/email', [DirectEmailController::class, 'index'])->name('email.index');
    Route::get('/email/users/search', [DirectEmailController::class, 'searchUsers'])->name('email.users.search');
    Route::post('/email/log-open', [DirectEmailController::class, 'logComposeOpened'])->name('email.log-open');

    Route::get('/records', [RecordsImportController::class, 'index'])->name('records');
    Route::get('/records/template', [RecordsImportController::class, 'templateCsv'])->name('records.template');
    Route::get('/records/export', [RecordsImportController::class, 'exportCsv'])->name('records.export');
    Route::post('/records/manual-add', [RecordsImportController::class, 'manualStore'])->name('records.manual-add');
    Route::delete('/records/manual/{record}', [RecordsImportController::class, 'destroyRecord'])->name('records.manual-delete');
    Route::post('/records/upload', [RecordsImportController::class, 'upload'])->middleware('throttle:15,1')->name('records.upload');
    Route::post('/records/{import}/stage', [RecordsImportController::class, 'stage'])->name('records.stage');
    Route::post('/records/{import}/confirm', [RecordsImportController::class, 'confirm'])->name('records.confirm');
    Route::post('/records/{import}/rollback', [RecordsImportController::class, 'rollback'])->name('records.rollback');
    Route::delete('/records/{import}', [RecordsImportController::class, 'destroy'])->name('records.destroy');
    Route::get('/records/{import}/errors', [RecordsImportController::class, 'errorsCsv'])->name('records.errors');
    Route::post('/records/{record}/manual-edit', [RecordsImportController::class, 'manualEdit'])->name('records.manual-edit');
    Route::get('/students', [StudentAccountController::class, 'index'])->name('students');
    Route::get('/student-types', [StudentTypeController::class, 'index'])->name('student-types');
    Route::post('/student-types/{student}/decide', [StudentTypeController::class, 'decide'])->name('student-types.decide');
    Route::get('/data', [DataManagementController::class, 'overview'])->name('data.overview');
    Route::get('/data/trash', [DataManagementController::class, 'trash'])->name('data.trash');
    Route::post('/data/trash/restore', [DataManagementController::class, 'restoreBatch'])->name('data.trash.restore');
    Route::post('/data/trash/restore-bulk', [DataManagementController::class, 'restoreBulk'])->name('data.trash.restore-bulk');
    Route::delete('/data/trash/purge', [DataManagementController::class, 'purgeBatch'])->name('data.trash.purge');
    Route::delete('/data/trash/purge-bulk', [DataManagementController::class, 'purgeBulk'])->name('data.trash.purge-bulk');
    Route::get('/data/activity', [DataManagementController::class, 'activity'])->name('data.activity');
    Route::get('/data/history', [DataManagementController::class, 'history'])->name('data.history');
    Route::get('/data/settings', [DataManagementController::class, 'settings'])->name('data.settings');
    Route::post('/data/settings', [DataManagementController::class, 'updateSettings'])->name('data.settings.update');
    Route::post('/data/preview', [DataManagementController::class, 'preview'])->middleware('throttle:data-preview')->name('data.preview');
    Route::post('/data/export', [DataManagementController::class, 'export'])->middleware('throttle:data-export')->name('data.export');
    Route::post('/data/confirm', [DataManagementController::class, 'confirm'])->middleware('throttle:data-confirm')->name('data.confirm');
    Route::post('/data/execute', [DataManagementController::class, 'execute'])->middleware('throttle:data-execute')->name('data.execute');
    Route::post('/data/upkeep', [DataManagementController::class, 'runUpkeep'])->middleware('throttle:5,1')->name('data.upkeep');
    Route::get('/data/archives/{run}/download', [DataManagementController::class, 'downloadArchive'])->name('data.archive.download');
    Route::get('/data/rollover', [DataManagementController::class, 'rollover'])->name('data.rollover');
    Route::post('/data/rollover/preview', [DataManagementController::class, 'rolloverPreview'])->name('data.rollover.preview');
    Route::post('/data/rollover/archive', [DataManagementController::class, 'rolloverArchive'])->name('data.rollover.archive');
    Route::post('/data/rollover/execute', [DataManagementController::class, 'rolloverExecute'])->name('data.rollover.execute');
    Route::post('/students/{student}', [StudentAccountController::class, 'update'])->name('students.update');
    Route::post('/students/{student}/deactivate', [StudentAccountController::class, 'deactivate'])->name('students.deactivate');
    Route::post('/students/{student}/reactivate', [StudentAccountController::class, 'reactivate'])->name('students.reactivate');
    Route::delete('/students/{student}', [StudentAccountController::class, 'destroy'])->name('students.destroy');
    Route::post('/academic-term/apply', [AcademicYearController::class, 'applyTerm'])->name('academic-term.apply');
    Route::post('/academic-term/undo', [AcademicYearController::class, 'undoTerm'])->name('academic-term.undo');
});

// System Administrator Portal
Route::prefix('admin')->middleware(['auth', 'role:admin'])->name('admin.')->group(function (): void {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/system/failed-jobs/retry', [AdminController::class, 'retryFailedJobs'])->name('system.failed-jobs.retry');
    Route::post('/system/failed-jobs/clear', [AdminController::class, 'clearFailedJobs'])->name('system.failed-jobs.clear');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::view('/users/new', 'admin.user-form', ['isNew' => true])->name('users.new');
    Route::post('/users', [AdminController::class, 'storeStaff'])->name('users.store');
    Route::view('/users/edit', 'admin.user-form', ['isNew' => false])->name('users.edit');
    Route::post('/users/{user}/approve-staff', [AdminController::class, 'approveStaff'])->name('users.approve-staff');
    Route::post('/users/{user}/decline-staff', [AdminController::class, 'declineStaff'])->name('users.decline-staff');
    Route::post('/users/{user}/toggle-active', [AdminController::class, 'toggleStaffActive'])->name('users.toggle-active');
    Route::delete('/users/{user}', [AdminController::class, 'destroyStaff'])->name('users.destroy');
    Route::post('/users/{user}/deactivate-student', [AdminController::class, 'deactivateStudent'])->name('users.deactivate-student');
    Route::view('/roles', 'admin.roles')->name('roles');
    Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
    Route::get('/reports/export', [AdminController::class, 'exportCsv'])->name('reports.export');
    Route::get('/activity', [AdminController::class, 'activity'])->name('activity');
    Route::get('/notifications', [AdminController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/{log}/retry', [AdminController::class, 'retryNotification'])->name('notifications.retry');
    Route::post('/notifications/{log}/mark-invalid', [AdminController::class, 'markNotificationInvalid'])->name('notifications.mark-invalid');
    Route::delete('/notifications/{log}', [AdminController::class, 'destroyNotification'])->name('notifications.destroy');
    Route::get('/privacy-requests', [AdminController::class, 'privacyRequests'])->name('privacy-requests');
    Route::post('/privacy-requests/{dsr}/decide', [AdminController::class, 'decidePrivacyRequest'])->name('privacy-requests.decide');
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::get('/settings/signatory-signature', [AdminController::class, 'signatorySignature'])->name('settings.signatory-signature');
    Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
    Route::post('/settings/test-email', [AdminController::class, 'sendTestEmail'])->middleware('throttle:5,1')->name('settings.test-email');
    Route::post('/claiming-calendar/date', [AdminController::class, 'updateCalendarDate'])->name('claiming-calendar.date');

    Route::get('/messages', [AdminMessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/users/search', [AdminMessageController::class, 'searchUsers'])->name('messages.users.search');
    Route::get('/messages/create', [AdminMessageController::class, 'create'])->name('messages.create');
    Route::post('/messages', [AdminMessageController::class, 'store'])->middleware('throttle:20,1')->name('messages.store');
    Route::get('/messages/{thread}', [AdminMessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{thread}/inspect', [AdminMessageController::class, 'inspectWithReason'])->name('messages.inspect');
    Route::post('/messages/{thread}/export', [AdminMessageController::class, 'exportThread'])->name('messages.export');
    Route::post('/messages/items/{message}/hide', [AdminMessageController::class, 'hideMessage'])->name('messages.hide');
    Route::delete('/messages/{thread}', [AdminMessageController::class, 'destroy'])->name('messages.destroy');

    Route::get('/email', [DirectEmailController::class, 'index'])->name('email.index');
    Route::get('/email/users/search', [DirectEmailController::class, 'searchUsers'])->name('email.users.search');
    Route::post('/email/log-open', [DirectEmailController::class, 'logComposeOpened'])->name('email.log-open');

    Route::get('/records', [RecordsImportController::class, 'index'])->name('records');
    Route::get('/records/template', [RecordsImportController::class, 'templateCsv'])->name('records.template');
    Route::get('/records/export', [RecordsImportController::class, 'exportCsv'])->name('records.export');
    Route::post('/records/manual-add', [RecordsImportController::class, 'manualStore'])->name('records.manual-add');
    Route::delete('/records/manual/{record}', [RecordsImportController::class, 'destroyRecord'])->name('records.manual-delete');
    Route::post('/records/upload', [RecordsImportController::class, 'upload'])->middleware('throttle:15,1')->name('records.upload');
    Route::post('/records/{import}/stage', [RecordsImportController::class, 'stage'])->name('records.stage');
    Route::post('/records/{import}/confirm', [RecordsImportController::class, 'confirm'])->name('records.confirm');
    Route::post('/records/{import}/rollback', [RecordsImportController::class, 'rollback'])->name('records.rollback');
    Route::delete('/records/{import}', [RecordsImportController::class, 'destroy'])->name('records.destroy');
    Route::get('/records/{import}/errors', [RecordsImportController::class, 'errorsCsv'])->name('records.errors');
    Route::post('/records/{record}/manual-edit', [RecordsImportController::class, 'manualEdit'])->name('records.manual-edit');
    Route::get('/students', [StudentAccountController::class, 'index'])->name('students');
    Route::get('/student-types', [StudentTypeController::class, 'index'])->name('student-types');
    Route::post('/student-types/{student}/decide', [StudentTypeController::class, 'decide'])->name('student-types.decide');
    Route::get('/data', [DataManagementController::class, 'overview'])->name('data.overview');
    Route::get('/data/trash', [DataManagementController::class, 'trash'])->name('data.trash');
    Route::post('/data/trash/restore', [DataManagementController::class, 'restoreBatch'])->name('data.trash.restore');
    Route::post('/data/trash/restore-bulk', [DataManagementController::class, 'restoreBulk'])->name('data.trash.restore-bulk');
    Route::delete('/data/trash/purge', [DataManagementController::class, 'purgeBatch'])->name('data.trash.purge');
    Route::delete('/data/trash/purge-bulk', [DataManagementController::class, 'purgeBulk'])->name('data.trash.purge-bulk');
    Route::get('/data/activity', [DataManagementController::class, 'activity'])->name('data.activity');
    Route::get('/data/history', [DataManagementController::class, 'history'])->name('data.history');
    Route::get('/data/settings', [DataManagementController::class, 'settings'])->name('data.settings');
    Route::post('/data/settings', [DataManagementController::class, 'updateSettings'])->name('data.settings.update');
    Route::post('/data/preview', [DataManagementController::class, 'preview'])->middleware('throttle:data-preview')->name('data.preview');
    Route::post('/data/export', [DataManagementController::class, 'export'])->middleware('throttle:data-export')->name('data.export');
    Route::post('/data/confirm', [DataManagementController::class, 'confirm'])->middleware('throttle:data-confirm')->name('data.confirm');
    Route::post('/data/execute', [DataManagementController::class, 'execute'])->middleware('throttle:data-execute')->name('data.execute');
    Route::post('/data/upkeep', [DataManagementController::class, 'runUpkeep'])->middleware('throttle:5,1')->name('data.upkeep');
    Route::get('/data/archives/{run}/download', [DataManagementController::class, 'downloadArchive'])->name('data.archive.download');
    Route::get('/data/rollover', [DataManagementController::class, 'rollover'])->name('data.rollover');
    Route::post('/data/rollover/preview', [DataManagementController::class, 'rolloverPreview'])->name('data.rollover.preview');
    Route::post('/data/rollover/archive', [DataManagementController::class, 'rolloverArchive'])->name('data.rollover.archive');
    Route::post('/data/rollover/execute', [DataManagementController::class, 'rolloverExecute'])->name('data.rollover.execute');
    Route::post('/students/{student}', [StudentAccountController::class, 'update'])->name('students.update');
    Route::post('/students/{student}/deactivate', [StudentAccountController::class, 'deactivate'])->name('students.deactivate');
    Route::post('/students/{student}/reactivate', [StudentAccountController::class, 'reactivate'])->name('students.reactivate');
    Route::delete('/students/{student}', [StudentAccountController::class, 'destroy'])->name('students.destroy');
    Route::post('/academic-term/apply', [AcademicYearController::class, 'applyTerm'])->name('academic-term.apply');
    Route::post('/academic-term/undo', [AcademicYearController::class, 'undoTerm'])->name('academic-term.undo');
});

Route::middleware('auth')
    ->get('/dev/mail-preview/{template}', [LegalController::class, 'devMailPreview'])
    ->name('dev.mail-preview');
