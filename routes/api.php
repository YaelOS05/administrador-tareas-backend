<?php

use App\Http\Controllers\TaskController;
use App\Http\Controllers\TestController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('test')->group(function () {
    // Rutas públicas
    Route::get('/', [TestController::class, 'index']);
});

Route::apiResource('tasks', TaskController::class)->middleware('auth:sanctum');
