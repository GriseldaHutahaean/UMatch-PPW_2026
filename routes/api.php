<?php

use App\Http\Controllers\Api\MidtransController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/midtrans/notification', MidtransController::class)->name('midtrans.notification');
