<?php

use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyDirectoryController;
use App\Http\Controllers\Api\EnquiryController;
use App\Http\Controllers\Api\JobController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\SavedJobController;
use App\Http\Controllers\Api\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/settings', [SettingsController::class, 'show']);
Route::get('/pages', [PageController::class, 'index']);
Route::get('/pages/{slug}', [PageController::class, 'show']);
Route::post('/enquiries', [EnquiryController::class, 'store']);
Route::get('/reviews', [ReviewController::class, 'index']);

Route::get('/companies', [CompanyDirectoryController::class, 'index']);
Route::get('/companies/{slug}', [CompanyDirectoryController::class, 'show']);

Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'registerUser']);
    Route::post('/register/company', [AuthController::class, 'registerCompany']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
    Route::post('/resend-verification', [AuthController::class, 'resendVerification']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::get('/jobs', [JobController::class, 'index']);
Route::get('/jobs/{slug}', [JobController::class, 'show']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/applications', [ApplicationController::class, 'index']);
    Route::post('/jobs/{slug}/apply', [ApplicationController::class, 'store']);
    Route::post('/applications/{id}/archive', [ApplicationController::class, 'archive']);
    Route::post('/applications/{id}/unarchive', [ApplicationController::class, 'unarchive']);
    Route::post('/applications/{id}/withdraw', [ApplicationController::class, 'withdraw']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'changePassword']);
    Route::post('/profile/resume', [ProfileController::class, 'uploadResume']);

    Route::get('/saved-jobs', [SavedJobController::class, 'index']);
    Route::get('/saved-jobs/ids', [SavedJobController::class, 'check']);
    Route::post('/saved-jobs/{slug}', [SavedJobController::class, 'toggle']);

    Route::get('/messages', [MessageController::class, 'conversations']);
    Route::post('/messages/start', [MessageController::class, 'startConversation']);
    Route::get('/messages/unread-count', [MessageController::class, 'unreadCount']);
    Route::get('/messages/{conversationId}', [MessageController::class, 'messages']);
    Route::post('/messages/{conversationId}', [MessageController::class, 'send']);
    Route::post('/messages/{conversationId}/archive', [MessageController::class, 'archive']);
    Route::post('/messages/{conversationId}/spam', [MessageController::class, 'spam']);
    Route::post('/messages/{conversationId}/inbox', [MessageController::class, 'moveToInbox']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
});
