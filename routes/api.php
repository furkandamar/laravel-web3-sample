<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\CarWashController;

Route::get('/price',            [CarWashController::class, 'price']);
Route::get('/total',            [CarWashController::class, 'total']);
Route::get('/washes',           [CarWashController::class, 'washes']);           // ?offset=0&limit=20
Route::get('/washes/{address}', [CarWashController::class, 'washesByAddress']);  // ?offset=0&limit=20
Route::post('/wash',            [CarWashController::class, 'wash']);             // { from: "0x..." }
Route::get('/events',           [CarWashController::class, 'events']);           // ?fromBlock=0&toBlock=latest
