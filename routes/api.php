<?php

use App\Http\Controllers\FinancialReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('financial-reports')->name('financial-reports.')->group(function () {
    Route::get('/', [FinancialReportController::class, 'index'])->name('index');
    Route::post('/', [FinancialReportController::class, 'store'])->name('store');
    Route::get('/{financialReport}', [FinancialReportController::class, 'show'])->name('show');
    Route::patch('/{financialReport}/retry', [FinancialReportController::class, 'retry'])->name('retry');
    Route::get('/{financialReport}/export', [FinancialReportController::class, 'export'])->name('export');
    Route::delete('/{financialReport}', [FinancialReportController::class, 'destroy'])->name('destroy');
});
