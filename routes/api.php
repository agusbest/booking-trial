<?php

use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\TrialClassController;
use Illuminate\Support\Facades\Route;

Route::post('/bookings', [BookingController::class, 'store']);
Route::post('/bookings/{booking}/payment', [BookingController::class, 'payment']);
Route::get('/trial-classes/{trialClass}/roster', [TrialClassController::class, 'roster']);
