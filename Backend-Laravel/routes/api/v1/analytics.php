<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Analytics\AnalyticsController;
use Illuminate\Support\Facades\Route;

Route::prefix('analytics')->name('analytics.')->group(function (): void {
    Route::middleware(['auth.api', 'role:admin'])->group(function (): void {
        Route::get('/kpis', [AnalyticsController::class, 'kpis'])->name('kpis');
        Route::get('/snapshots', [AnalyticsController::class, 'snapshots'])->name('snapshots');
    });
});
