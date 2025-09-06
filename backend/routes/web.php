<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderController;

Route::get('/vnpay-return', [OrderController::class, 'vnpayReturn'])->name('vnpay.return');


Route::get('/', function () {
    return view('welcome');
});
