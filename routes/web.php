<?php

use App\Http\Controllers\CalculatorController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');
Route::view('/about', 'about')->name('about');

Route::controller(CalculatorController::class)->group(function () {
    Route::get('/calculator', 'choose')->name('calculator.choose');
    Route::get('/calculator/form', 'form')->name('calculator.form');
    Route::post('/calculator', 'store')->middleware('throttle:20,1')->name('calculator.store');
    Route::get('/results/{calculation}', 'results')->whereUuid('calculation')->name('results');
    Route::get('/results/{calculation}/recommendations', 'recommendations')->whereUuid('calculation')->name('recommendations');
    Route::get('/history', 'history')->name('history');
});

// Optional accounts: the calculator works without them, an account only keeps history across devices.
Route::controller(AuthController::class)->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', 'showLogin')->name('login');
        Route::post('/login', 'login')->middleware('throttle:10,1');
        Route::get('/register', 'showRegister')->name('register');
        Route::post('/register', 'register')->middleware('throttle:10,1');
    });
    Route::post('/logout', 'logout')->middleware('auth')->name('logout');
});
