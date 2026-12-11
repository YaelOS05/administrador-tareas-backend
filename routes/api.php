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

Route::prefix('tasks')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [TaskController::class, 'getAll'])->name('tasks.index');
    Route::post('/', [TaskController::class, 'create'])->name('tasks.store');
    Route::get('/{task}', [TaskController::class, 'find'])->name('tasks.show');
    Route::match(['put', 'patch'], '/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('/{task}', [TaskController::class, 'delete'])->name('tasks.destroy');
});
