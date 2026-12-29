<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AI\AiController;
use Illuminate\Support\Facades\Route;

Route::prefix('ai')->name('ai.')->group(function (): void {
    Route::middleware('auth.api')->group(function (): void {
        Route::post('/infer',        [AiController::class, 'infer'])->name('infer');
        Route::post('/cv/pdf',       [AiController::class, 'downloadPdf'])->name('cv.pdf');
    });
});
