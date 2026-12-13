<?php

use App\Http\Controllers\Api\PrintAgentController;
use Illuminate\Support\Facades\Route;

Route::prefix('print-agent')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/jobs/next', [PrintAgentController::class, 'nextJob']);
    Route::get('/jobs/{job}/file', [PrintAgentController::class, 'file']);
    Route::post('/jobs/{job}/result', [PrintAgentController::class, 'result']);
});
