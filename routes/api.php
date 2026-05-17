<?php

use App\Http\Controllers\Api\NotificationBulkController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\SubscriberNotificationsController;
use Illuminate\Support\Facades\Route;

Route::post('/notifications/bulk', [NotificationBulkController::class, 'store']);
Route::get('/subscribers/{recipient}/notifications', [SubscriberNotificationsController::class, 'index']);
Route::get('/notifications/{notification}', [NotificationController::class, 'show']);
