<?php

// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Route;

// Route::get('/user', function (Request $request) {
    // return $request->user();
// })->middleware('auth:sanctum');


use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\DeviceController;

// Públicas
Route::middleware('throttle:auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
});

// Protegidas con token Sanctum
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('tickets', TicketController::class);

    Route::post('/devices/assign', [AssignmentController::class, 'assign']);
    Route::post('/devices/{device}/return', [AssignmentController::class, 'returnDevice']);
    Route::get('/devices/{device}/assignments', [AssignmentController::class, 'history']);

    Route::apiResource('devices', DeviceController::class);
});