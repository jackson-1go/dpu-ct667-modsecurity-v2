<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UsersController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('ref')->group(function () {
    Route::get('/', [App\Http\Controllers\RefController::class, 'getAll']);
    Route::post('/', [App\Http\Controllers\RefController::class, 'create']);
    Route::put('/{id}', [App\Http\Controllers\RefController::class, 'update']);
    Route::delete('/{id}', [App\Http\Controllers\RefController::class, 'delete']);
});

Route::prefix('users')->group(function () {
    Route::get('/', [UsersController::class, 'getAll']);
    Route::get('/{id}', [UsersController::class, 'show']);
    Route::post('/', [UsersController::class, 'create']);
    Route::put('/{id}', [UsersController::class, 'update']);
    Route::delete('/{id}', [UsersController::class, 'delete']);
});
