<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\InvitationAcceptController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketActionController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TrialController;
use Illuminate\Support\Facades\Route;

// Trial
Route::middleware('guest')->group(function () {
    Route::get('/trial', fn () => view('trial'))->name('trial');
    Route::post('/trial', [TrialController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('trial.store');
});
// --- RUTE UTAMA ---
Route::get('/', LandingController::class)->name('home');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale')->middleware('throttle:30,1');

/* ---------------------------------------------------------------- Guests */
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:20,1'); // + per-account limiter in LoginRequest
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'store'])->middleware('throttle:10,1')->name('password.update');

    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
});

// Technician invitation links work for anyone holding the (single-use, expiring) token.
Route::get('/invitations/{token}', [InvitationAcceptController::class, 'show'])->name('invitations.show');
Route::post('/invitations/{token}', [InvitationAcceptController::class, 'store'])->middleware('throttle:10,1')->name('invitations.accept');

/* ------------------------------------------------- Authenticated (any state) */
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verify', [EmailVerificationController::class, 'verify'])->middleware('throttle:10,1')->name('verification.verify');
    Route::post('/email/verify/resend', [EmailVerificationController::class, 'resend'])->middleware('throttle:6,1')->name('verification.resend');
});

/* ----------------------------------------------- Authenticated + verified */
Route::middleware(['auth', 'active', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->middleware('throttle:20,1')->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');

    Route::prefix('/tickets/{ticket}')->name('tickets.')->controller(TicketActionController::class)->group(function () {
        Route::post('/comments', 'comment')->middleware('throttle:30,1')->name('comment');
        Route::post('/assign', 'assign')->name('assign');
        Route::post('/priority', 'priority')->name('priority');
        Route::post('/start', 'startWork')->name('start');
        Route::post('/resolve', 'resolve')->name('resolve');
        Route::post('/close', 'close')->name('close');
        Route::post('/reopen', 'reopen')->name('reopen');
        Route::get('/attachments/{attachment}', 'download')->scopeBindings()->name('attachments.download');
    });

    /* ------------------------------------------------------------- Admin */
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}/edit', [Admin\UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');

        Route::get('/invitations', [Admin\InvitationController::class, 'index'])->name('invitations.index');
        Route::post('/invitations', [Admin\InvitationController::class, 'store'])->middleware('throttle:20,1')->name('invitations.store');
        Route::post('/invitations/{invitation}/resend', [Admin\InvitationController::class, 'resend'])->name('invitations.resend');
        Route::delete('/invitations/{invitation}', [Admin\InvitationController::class, 'destroy'])->name('invitations.destroy');

        Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [Admin\ReportController::class, 'export'])->name('reports.export');
        Route::get('/audit-logs', [Admin\AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
    });
});

// Unknown URLs: handled inside the web group so the 404 page uses the visitor's language.
Route::fallback(fn () => abort(404));