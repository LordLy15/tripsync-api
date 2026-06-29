<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BalanceController;
use App\Http\Controllers\Api\BudgetController;
use App\Http\Controllers\Api\CurrencyController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\SettlementController;
use App\Http\Controllers\Api\TripController;

// Public routes - NO middleware
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Currencies (public)
Route::get('/currencies', [CurrencyController::class, 'index']);

// Protected routes - using auth:sanctum middleware
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    // Trips
    Route::prefix('trips')->group(function () {
        Route::get('/', [TripController::class, 'index']);
        Route::post('/', [TripController::class, 'store']);
        Route::post('/join', [TripController::class, 'join']);
        Route::get('/{id}', [TripController::class, 'show']);
        Route::put('/{id}', [TripController::class, 'update']);
        Route::delete('/{id}', [TripController::class, 'destroy']);
        Route::get('/{id}/members', [TripController::class, 'members']);
        Route::delete('/{id}/members/{userId}', [TripController::class, 'removeMember']);

        // Trip expenses
        Route::get('/{tripId}/expenses', [ExpenseController::class, 'index']);
        Route::post('/{tripId}/expenses', [ExpenseController::class, 'store']);

        // Trip balances
        Route::get('/{id}/balances', [BalanceController::class, 'show']);
        Route::get('/{id}/balances/simplified', [BalanceController::class, 'simplified']);

        // Trip currencies
        Route::get('/{id}/currencies', [CurrencyController::class, 'tripCurrencies']);
        Route::put('/{id}/currencies/{code}', [CurrencyController::class, 'setCustomRate']);
        Route::delete('/{id}/currencies/{code}', [CurrencyController::class, 'removeCustomRate']);

        // Trip export
        Route::get('/{id}/export/csv', [ExportController::class, 'csv']);

        // Trip budget
        Route::get('/{id}/budget', [BudgetController::class, 'show']);
        Route::post('/{id}/budget', [BudgetController::class, 'store']);
        Route::get('/{id}/budget-vs-real', [BudgetController::class, 'budgetVsReal']);

        // Trip schedules (itinerary)
        Route::get('/{tripId}/schedules', [ScheduleController::class, 'index']);
        Route::post('/{tripId}/schedules', [ScheduleController::class, 'store']);
        Route::get('/{tripId}/schedules/{scheduleId}', [ScheduleController::class, 'show']);
        Route::put('/{tripId}/schedules/{scheduleId}', [ScheduleController::class, 'update']);
        Route::delete('/{tripId}/schedules/{scheduleId}', [ScheduleController::class, 'destroy']);

        // Trip settlements
        Route::get('/{tripId}/settlements', [SettlementController::class, 'index']);
        Route::get('/{tripId}/settlements/history', [SettlementController::class, 'history']);
        Route::post('/{tripId}/settlements', [SettlementController::class, 'store']);
    });

    // Expenses
    Route::prefix('expenses')->group(function () {
        Route::get('/{id}', [ExpenseController::class, 'show']);
        Route::put('/{id}', [ExpenseController::class, 'update']);
        Route::delete('/{id}', [ExpenseController::class, 'destroy']);
        Route::post('/{id}/receipt', [ExpenseController::class, 'uploadReceipt']);
    });

    // Expense splits
    Route::prefix('expense-splits')->group(function () {
        Route::post('/{id}/settle', [BalanceController::class, 'settle']);
    });

    // Settlements (single resource)
    Route::prefix('settlements')->group(function () {
        Route::put('/{id}/confirm', [SettlementController::class, 'confirm']);
        Route::delete('/{id}', [SettlementController::class, 'cancel']);
    });

    // Activities (schedule items)
    Route::prefix('activities')->group(function () {
        Route::post('/schedule/{scheduleId}', [ActivityController::class, 'store']);
        Route::get('/{id}', [ActivityController::class, 'show']);
        Route::put('/{id}', [ActivityController::class, 'update']);
        Route::put('/{id}/actual', [ActivityController::class, 'updateActual']);
        Route::post('/{id}/done', [ActivityController::class, 'markDone']);
        Route::delete('/{id}', [ActivityController::class, 'destroy']);
    });
});
