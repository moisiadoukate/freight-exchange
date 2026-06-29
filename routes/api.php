<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register',       [AuthController::class, 'register']);
Route::post('/login',          [AuthController::class, 'login']);
Route::post('/forgot-password',[PasswordResetController::class, 'forgotPassword']);
Route::post('/reset-password', [PasswordResetController::class, 'resetPassword']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Shipments
    Route::get('/shipments',         [ShipmentController::class, 'index']);
    Route::post('/shipments',        [ShipmentController::class, 'store']);
    Route::get('/shipments/{id}',    [ShipmentController::class, 'show']);
    Route::put('/shipments/{id}',    [ShipmentController::class, 'update']);
    Route::delete('/shipments/{id}', [ShipmentController::class, 'destroy']);

    // Offers
    Route::post('/shipments/{id}/offers', [OfferController::class, 'store']);
    Route::put('/offers/{id}/accept',     [OfferController::class, 'accept']);
    Route::put('/offers/{id}/reject',     [OfferController::class, 'reject']);

    // Ratings
    Route::post('/shipments/{id}/rate',      [RatingController::class, 'store']);
    Route::get('/carriers/{id}/ratings',     [RatingController::class, 'carrierRatings']);

    // Profile
    Route::get('/profile',                   [ProfileController::class, 'show']);
    Route::put('/profile',                   [ProfileController::class, 'update']);
    Route::put('/profile/password',          [ProfileController::class, 'changePassword']);

    // Carrier active shipments, status update, and offers
    Route::get('/carrier/active-shipments',  [ShipmentController::class, 'carrierActive']);
    Route::put('/shipments/{id}/status',     [ShipmentController::class, 'updateStatus']);
    Route::get('/carrier/offers',            [OfferController::class, 'myOffers']);

    // Messages / Chat
    Route::get('/shipments/{id}/messages',   [MessageController::class, 'index']);
    Route::post('/shipments/{id}/messages',  [MessageController::class, 'store']);
    Route::get('/messages/unread',           [MessageController::class, 'unreadCount']);

    // Public carrier profile (also accessible authenticated)
    Route::get('/carriers/{id}/profile',     [ProfileController::class, 'carrierPublic']);

    // Notifications
    Route::get('/notifications',             [NotificationController::class, 'index']);
    Route::post('/notifications/read-all',   [NotificationController::class, 'markAllRead']);
    Route::post('/notifications/{id}/read',  [NotificationController::class, 'markRead']);
});