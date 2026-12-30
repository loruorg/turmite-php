<?php

use App\Http\Controllers\TurmiteController;
use Illuminate\Support\Facades\Route;

Route::post('/orders/{order}/pay', [TurmiteController::class, 'pay']);

// Turmite sends no session and no CSRF token, so this route is outside the web group.
Route::post('/turmite/ipn', [TurmiteController::class, 'ipn'])->withoutMiddleware('web')->name('turmite.ipn');
