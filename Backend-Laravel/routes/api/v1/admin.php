<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Admin\AdminBookingController;
use App\Http\Controllers\Api\V1\Admin\AdminReportController;
use App\Http\Controllers\Api\V1\Admin\AdminSettingsController;
use App\Http\Controllers\Api\V1\Admin\AdminSystemHealthController;
use App\Http\Controllers\Api\V1\Admin\AuditLogController;
use App\Http\Controllers\Api\V1\Admin\MentorApprovalController;
use App\Http\Controllers\Api\V1\Admin\UserAdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware(['auth.api', 'role:admin'])->group(function (): void {

        // ── Users ─────────────────────────────────────────────────────────
        Route::get('/users', [UserAdminController::class, 'index'])->name('users.index');
        Route::put('/users/{user}', [UserAdminController::class, 'update'])->whereNumber('user')->name('users.update');
        Route::delete('/users/{user}', [UserAdminController::class, 'destroy'])->whereNumber('user')->name('users.destroy');
        Route::put('/users/{user}/role', [UserAdminController::class, 'updateRole'])->whereNumber('user')->name('users.role');
        Route::put('/users/{user}/status', [UserAdminController::class, 'toggleStatus'])->whereNumber('user')->name('users.status');

        // ── Mentors ───────────────────────────────────────────────────────
        Route::get('/mentors', [MentorApprovalController::class, 'index'])->name('mentors.index');
        Route::get('/mentors/pending', [MentorApprovalController::class, 'pending'])->name('mentors.pending');
        Route::put('/mentors/{user}/approval', [MentorApprovalController::class, 'update'])->whereNumber('user')->name('mentors.approval.update');
        Route::put('/mentors/{user}/verify', [MentorApprovalController::class, 'verify'])->whereNumber('user')->name('mentors.verify');

        // ── Bookings ──────────────────────────────────────────────────────
        Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');

        // ── Reports ───────────────────────────────────────────────────────
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::post('/reports/export', [AdminReportController::class, 'export'])->name('reports.export');

        // ── System Health ─────────────────────────────────────────────────
        Route::get('/system/health', [AdminSystemHealthController::class, 'index'])->name('system.health');
        Route::post('/system/clear-cache', [AdminSettingsController::class, 'clearCache'])->name('system.clear-cache');
        Route::post('/system/clear-logs', [AdminSettingsController::class, 'clearLogs'])->name('system.clear-logs');

        // ── Settings ──────────────────────────────────────────────────────
        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
        Route::get('/settings/notifications', [AdminSettingsController::class, 'getNotifications'])->name('settings.notifications.index');
        Route::put('/settings/notifications', [AdminSettingsController::class, 'updateNotifications'])->name('settings.notifications.update');

        // ── Audit Logs ────────────────────────────────────────────────────
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
