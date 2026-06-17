<?php

use App\Http\Controllers\AddController;
use App\Http\Controllers\RecipientNotificationController;
use Illuminate\Support\Facades\Route;

Route::post('/add', [AddController::class, 'add']);

Route::get('/recipients/{recipient}/notifications', [RecipientNotificationController::class, 'notifications']);
