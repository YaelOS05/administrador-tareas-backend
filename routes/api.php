<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TestController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    // Rutas públicas
    Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('auth.login');

    // Rutas protegidas
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
    });
});

Route::prefix('test')->group(function () {
    // Rutas públicas
    Route::get('/', [TestController::class, 'index']);
});

Route::prefix('tasks')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [TaskController::class, 'getAll'])->name('tasks.index');
    Route::post('/', [TaskController::class, 'create'])->name('tasks.store');
    Route::get('/{task}', [TaskController::class, 'find'])->name('tasks.show');
    Route::match(['put', 'patch'], '/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('/{task}', [TaskController::class, 'delete'])->name('tasks.destroy');
});
