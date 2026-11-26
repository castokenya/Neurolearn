<?php

use App\Http\Controllers\ParentPortal\MpesaController;
use Illuminate\Support\Facades\Route;

Route::post('/mpesa/callback', [MpesaController::class, 'callback'])->name('mpesa.callback');
