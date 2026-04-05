<?php

use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VerificationController;
use App\Http\Middleware\ForceHttps;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Authentication endpoints with rate limiting (5 attempts per minute)
    Route::middleware(['throttle:5,1'])->group(function () {
        Route::post('/users/login', [UserController::class, 'login']);
    });

    // Registration endpoint with rate limiting (10 attempts per minute)
    Route::middleware(['throttle:10,1'])->group(function () {
        Route::post('/users/register', [UserController::class, 'register']);
    });

    // Authentication check endpoint (requires valid auth)
    Route::get('/users/check-session', [UserController::class, 'checkSession'])
        ->middleware('auth:sanctum');

    // Logout endpoint (requires valid auth)
    Route::post('/users/logout', [UserController::class, 'logout'])
        ->middleware('auth:sanctum');

    // Public report status lookup endpoint (no authentication required)
    Route::get('/reports/status/{tracking_id}', [ReportController::class, 'getReportStatus'])
        ->where('tracking_id', '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}');

    Route::get('/reports/get-reports-firestore', [ReportController::class, 'getReportsFirestore']);

    // Protected routes requiring authentication
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
        Route::post('/send-notification', [NotificationController::class, 'send']);

        // Report endpoints (available to all authenticated users)
        Route::get('/reports/get-reports', [ReportController::class, 'getReports']);
        Route::post('/reports/add-report', [ReportController::class, 'addReport']);

        Route::post('/verification/send-email-code', [VerificationController::class, 'sendEmailCode']);
        Route::post('/verification/verify-email-code', [VerificationController::class, 'verifyEmailCode']);
        
        Route::post('/verification/send-phone-code', [VerificationController::class, 'sendPhoneCode']);
        Route::post('/verification/verify-phone-code', [VerificationController::class, 'verifyPhoneCode']);
    });

});