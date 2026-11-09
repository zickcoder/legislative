<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HearingController;
use App\Http\Controllers\StakeholderController;
use App\Http\Controllers\HearingRegistrationController;
use App\Http\Controllers\HearingInvitationController;
use App\Http\Controllers\PublicInvitationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DynamicQrSessionController;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\HearingAttendanceController;
use App\Http\Controllers\PublicFeedbackController;
use App\Http\Controllers\IssueLoggingController;
use App\Http\Controllers\ResponseActionTrackingController;
use App\Http\Controllers\DashboardController;



// Authentication Routes
Route::get('/login', [\App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [\App\Http\Controllers\Auth\LoginController::class, 'login']);
Route::get('/login/otp', [\App\Http\Controllers\Auth\LoginController::class, 'showOtpVerificationForm'])
    ->name('login.otp.verify');
Route::post('/login/otp', [\App\Http\Controllers\Auth\LoginController::class, 'verifyOtp'])
    ->name('login.otp.submit');
Route::post('/logout', [\App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');

Route::get('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'register']);

// Password Reset Routes
Route::get('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'reset'])->name('password.update');

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return view('welcome');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Audit Logs (Super Admin only)
    Route::get('/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])
        ->middleware(['role:super_admin'])
        ->name('audit-logs.index');

    Route::get('/hearings', [HearingController::class, 'index'])->name('hearings.index');
    Route::get('/hearings/calendar', [HearingController::class, 'calendar'])->name('hearings.calendar');
    Route::get('/hearings/{hearing}/session', [HearingController::class, 'session'])->name('hearings.session');

    Route::middleware(['role:super_admin,legislative_officer'])->group(function () {
        Route::get('/hearings/create', [HearingController::class, 'create'])->name('hearings.create');
        Route::post('/hearings', [HearingController::class, 'store'])->name('hearings.store');
        Route::get('/hearings/{hearing}/edit', [HearingController::class, 'edit'])->name('hearings.edit');
        Route::put('/hearings/{hearing}', [HearingController::class, 'update'])->name('hearings.update');
        Route::post('/hearings/{hearing}/postpone', [HearingController::class, 'postpone'])->name('hearings.postpone');
        Route::get('/hearings/{hearing}/postpone', [HearingController::class, 'postponeForm'])->name('hearings.postpone.form');
        Route::post('/hearings/{hearing}/cancel', [HearingController::class, 'cancel'])->name('hearings.cancel');
        Route::post('/hearings/{hearing}/complete', [HearingController::class, 'complete'])->name('hearings.complete');
        Route::delete('/hearings/{hearing}', [HearingController::class, 'destroy'])->name('hearings.destroy');
    });

    Route::get('/hearings/{hearing}', [HearingController::class, 'show'])->name('hearings.show');

    Route::middleware(['role:super_admin,legislative_officer,staff_member'])->group(function () {
        Route::get('/hearings/{hearing}/attendance-roster', [HearingAttendanceController::class, 'roster'])
            ->name('hearings.attendance-roster');
        Route::post('/hearings/{hearing}/registrations/{registration}/mark-no-show', [HearingAttendanceController::class, 'markNoShow'])
            ->name('hearings.attendance.mark-no-show');
        Route::get('/hearings/{hearing}/check-in-qr', [DynamicQrSessionController::class, 'show'])
            ->name('hearings.check-in-qr.show');
        Route::post('/hearings/{hearing}/check-in-qr/start', [DynamicQrSessionController::class, 'start'])
            ->name('hearings.check-in-qr.start');
        Route::post('/hearings/{hearing}/check-in-qr/refresh', [DynamicQrSessionController::class, 'refresh'])
            ->name('hearings.check-in-qr.refresh');
        Route::post('/hearings/{hearing}/check-in-qr/end', [DynamicQrSessionController::class, 'end'])
            ->name('hearings.check-in-qr.end');
        Route::get('/hearings/{hearing}/check-out-qr', [DynamicQrSessionController::class, 'showCheckOut'])
            ->name('hearings.check-out-qr.show');
        Route::post('/hearings/{hearing}/check-out-qr/start', [DynamicQrSessionController::class, 'startCheckOut'])
            ->name('hearings.check-out-qr.start');
        Route::post('/hearings/{hearing}/check-out-qr/refresh', [DynamicQrSessionController::class, 'refreshCheckOut'])
            ->name('hearings.check-out-qr.refresh');
        Route::post('/hearings/{hearing}/check-out-qr/end', [DynamicQrSessionController::class, 'endCheckOut'])
            ->name('hearings.check-out-qr.end');
    });

    // Stakeholder Management Routes
    Route::get('/stakeholders', [StakeholderController::class, 'index'])->name('stakeholders.index');

    Route::middleware(['role:super_admin,legislative_officer'])->group(function () {
        Route::get('/stakeholders/create', [StakeholderController::class, 'create'])->name('stakeholders.create');
        Route::post('/stakeholders', [StakeholderController::class, 'store'])->name('stakeholders.store');
        Route::get('/stakeholders/{stakeholder}/edit', [StakeholderController::class, 'edit'])->name('stakeholders.edit');
        Route::put('/stakeholders/{stakeholder}', [StakeholderController::class, 'update'])->name('stakeholders.update');
    });

    Route::get('/stakeholders/{stakeholder}', [StakeholderController::class, 'show'])->name('stakeholders.show');

    // Hearing Registration Management Routes
    Route::middleware(['role:super_admin,legislative_officer,staff_member'])->group(function () {
        Route::get('/hearing-registrations', [HearingRegistrationController::class, 'index'])->name('hearing-registrations.index');
        Route::get('/hearing-registrations/{registration}', [HearingRegistrationController::class, 'show'])->name('hearing-registrations.show');
        Route::post('/hearing-registrations/{registration}/approve', [HearingRegistrationController::class, 'approve'])->name('hearing-registrations.approve');
        Route::post('/hearing-registrations/{registration}/reject', [HearingRegistrationController::class, 'reject'])->name('hearing-registrations.reject');
        Route::post('/hearing-registrations/{registration}/cancel', [HearingRegistrationController::class, 'cancel'])->name('hearing-registrations.cancel');
    });

    // Stakeholder Invitation Management Routes
    Route::middleware(['role:super_admin,legislative_officer'])->group(function () {
        Route::post('/hearings/{hearing}/stakeholders/{stakeholder}/invitations', [HearingInvitationController::class, 'store'])->name('hearings.stakeholders.invitations.store');
        Route::get('/hearing-invitations/{invitation}', [HearingInvitationController::class, 'show'])->name('hearing-invitations.show');
        Route::delete('/hearing-invitations/{invitation}', [HearingInvitationController::class, 'destroy'])->name('hearing-invitations.destroy');
    });

    Route::middleware(['role:super_admin,legislative_officer,staff_member'])->group(function () {

    Route::get("/attendance/hearings/{hearing}", [AttendanceController::class, "showHearing"])
        ->name("attendance.hearing");

    Route::get("/attendance/hearings/{hearing}/export", [AttendanceController::class, "export"])
        ->name("attendance.export");

    Route::post("/attendance/hearings/{hearing}/registrations/{registration}/check-in", [AttendanceController::class, "manualCheckIn"])
        ->name("attendance.manual-checkin");

    Route::post("/attendance/hearings/{hearing}/registrations/{registration}/check-out", [AttendanceController::class, "manualCheckOut"])
        ->name("attendance.manual-checkout");

});
});
// Public Participant Attendance Routes (no auth required - secured by session validation)
Route::get('/attendance/check-out/scan/{token}', [DynamicQrSessionController::class, 'scanCheckOut'])
    ->where('token', '[A-Fa-f0-9]{64}')
    ->name('attendance.check-out-qr.scan');
Route::post('/attendance/check-out/scan/{token}', [DynamicQrSessionController::class, 'checkOut'])
    ->where('token', '[A-Fa-f0-9]{64}')
    ->name('attendance.check-out-qr.complete');
Route::get('/attendance/scan/{token}', [DynamicQrSessionController::class, 'scan'])
    ->where('token', '[A-Fa-f0-9]{64}')
    ->name('attendance.check-in-qr.scan');
Route::post('/attendance/scan/{token}/check-in', [DynamicQrSessionController::class, 'checkIn'])
    ->where('token', '[A-Fa-f0-9]{64}')
    ->name('attendance.check-in-qr.check-in');
Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
Route::post('/attendance/{hearing_registration_id}/check-in', [AttendanceController::class, 'checkin'])->name('attendance.checkin');
Route::post('/attendance/{hearing_registration_id}/check-out', [AttendanceController::class, 'checkout'])->name('attendance.checkout');
Route::get('/attendance/{hearing_registration_id}/info', [AttendanceController::class, 'info'])->name('attendance.info');

// Welcome Route (for guests)
Route::get('/welcome', function () {
    return view('welcome');
})->name('welcome');

// Public Hearing Registration Routes
Route::get('/public/hearings/{hearing}/register', [HearingRegistrationController::class, 'create'])->name('public.hearing.registration.create');
Route::post('/public/hearings/{hearing}/register', [HearingRegistrationController::class, 'store'])->name('public.hearing.registration.store');
Route::post('/public/hearings/{hearing}/register/resend-otp', [HearingRegistrationController::class, 'resendOtp'])
    ->name('public.hearing.registration.resend-otp');

// Public Hearing Registration OTP Verification Routes
Route::get('/public/hearings/{hearing}/register/verify', [HearingRegistrationController::class, 'showVerificationForm'])->name('public.hearing.registration.verify');
Route::post('/public/hearings/{hearing}/register/verify', [HearingRegistrationController::class, 'verifyOtpAndRegister'])->name('public.hearing.registration.verify.store');

// Public Invitation Verification Routes
Route::get('/invitations/{token}', [PublicInvitationController::class, 'show'])->name('public.invitation.show');
Route::post('/invitations/{token}/request-otp', [PublicInvitationController::class, 'requestOtp'])
    ->name('public.invitation.request-otp');
Route::get('/invitations/{token}/verify', [PublicInvitationController::class, 'show'])
    ->name('public.invitation.verify.show');
Route::post('/invitations/{token}/verify', [PublicInvitationController::class, 'verifyOtp'])->name('public.invitation.verify');

// Public Invitation Acceptance Routes
Route::get('/invitations/{token}/accept', [PublicInvitationController::class, 'acceptForm'])->name('public.invitation.accept');
Route::post('/invitations/{token}/accept', [PublicInvitationController::class, 'accept'])->name('public.invitation.accept.store');

//public feedback routes

Route::middleware(['auth'])->group(function () {

    // Existing Public Feedback routes
    Route::get('/public-feedback', [PublicFeedbackController::class, 'index'])
        ->name('public-feedback.index');

    Route::get('/public-feedback/create', [PublicFeedbackController::class, 'create'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('public-feedback.create');

    Route::get('/public-feedback/participants', [PublicFeedbackController::class, 'participants'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('public-feedback.participants');

    Route::post('/public-feedback', [PublicFeedbackController::class, 'store'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('public-feedback.store');


    // =========================================================
    // MODIFY FEEDBACK
    // =========================================================

    Route::get('/public-feedback/modify', [PublicFeedbackController::class, 'modifyIndex'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('public-feedback.modify');

    Route::get('/public-feedback/{feedback}/edit', [PublicFeedbackController::class, 'edit'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('public-feedback.edit');

    Route::put('/public-feedback/{feedback}', [PublicFeedbackController::class, 'update'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('public-feedback.update');


    // =========================================================
    // DELETE / DISCARD FEEDBACK
    // =========================================================

    Route::get('/public-feedback/delete', [PublicFeedbackController::class, 'deleteIndex'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('public-feedback.delete');

    Route::delete('/public-feedback/delete', [PublicFeedbackController::class, 'destroy'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('public-feedback.destroy');

    Route::get('/public-feedback/view-all', [PublicFeedbackController::class, 'viewAll'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('public-feedback.view-all');

    Route::post('/public-feedback/escalate', [PublicFeedbackController::class, 'escalate'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('public-feedback.escalate');
});


Route::middleware(['auth'])->group(function () {

    Route::post(
        '/public-feedback/issues/{issue}/approve',
        [PublicFeedbackController::class, 'approveEscalation']
    )
    ->middleware(['role:super_admin,legislative_officer'])
    ->name('public-feedback.issue.approve');


    Route::post(
        '/public-feedback/issues/{issue}/reject',
        [PublicFeedbackController::class, 'rejectEscalation']
    )
    ->middleware(['role:super_admin,legislative_officer'])
    ->name('public-feedback.issue.reject');
    });

Route::middleware(['auth'])->group(function () {
    Route::get('/issue-logging', [IssueLoggingController::class, 'index'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('issue-logging.index');

    Route::get('/issue-logging/create', [IssueLoggingController::class, 'create'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('issue-logging.create');

    Route::post('/issue-logging', [IssueLoggingController::class, 'store'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('issue-logging.store');

    Route::get('/issue-logging/view-all', [IssueLoggingController::class, 'viewAll'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('issue-logging.view-all');

    Route::get('/issue-logging/modify', [IssueLoggingController::class, 'modify'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('issue-logging.modify');

    Route::get('/issue-logging/{issue}/edit', [IssueLoggingController::class, 'edit'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('issue-logging.edit');

    Route::put('/issue-logging/{issue}', [IssueLoggingController::class, 'update'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('issue-logging.update');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/response-actions', [ResponseActionTrackingController::class, 'index'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('response-actions.index');

    Route::get('/response-actions/view-all', [ResponseActionTrackingController::class, 'viewAll'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('response-actions.view-all');

    Route::get('/response-actions/{responseAction}/history', [ResponseActionTrackingController::class, 'history'])
        ->middleware(['role:super_admin,legislative_officer,staff_member'])
        ->name('response-actions.history');

    Route::get('/response-actions/{responseAction}/edit', [ResponseActionTrackingController::class, 'edit'])
        ->middleware(['role:super_admin,legislative_officer'])
        ->name('response-actions.edit');

    Route::put('/response-actions/{responseAction}', [ResponseActionTrackingController::class, 'update'])
        ->middleware(['role:super_admin,legislative_officer'])
        ->name('response-actions.update');

    Route::post('/response-actions/{responseAction}/finalize', [ResponseActionTrackingController::class, 'finalize'])
        ->middleware(['role:super_admin,legislative_officer'])
        ->name('response-actions.finalize');
});

// Documents Archive Routes (Module 08)
Route::middleware(['auth'])->group(function () {
    Route::get('/documents', [\App\Http\Controllers\DocumentController::class, 'index'])
        ->name('documents.index');

    Route::middleware(['role:super_admin,legislative_officer'])->group(function () {
        Route::get('/documents/create', [\App\Http\Controllers\DocumentController::class, 'create'])
            ->name('documents.create');
        Route::post('/documents', [\App\Http\Controllers\DocumentController::class, 'store'])
            ->name('documents.store');
        Route::delete('/documents/{document}', [\App\Http\Controllers\DocumentController::class, 'destroy'])
            ->name('documents.destroy');
    });

    Route::get('/documents/{document}/download', [\App\Http\Controllers\DocumentController::class, 'download'])
        ->name('documents.download');
});
