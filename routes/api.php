<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WaterTrapController;

Route::post('/water-trap', [WaterTrapController::class, 'calculate']);
