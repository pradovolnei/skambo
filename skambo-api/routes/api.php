<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ItemController;

## Rotas Públicas (Acesso Livre)
// Permite que qualquer um se registre ou faça login para obter um token
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);
Route::get('items', [ItemController::class, 'index']);
Route::get('items/{item}', [ItemController::class, 'show']);

// ---------------------------------------------------------------------

## Rotas Protegidas (Exigem Autenticação JWT)
Route::middleware('auth:api')->group(function () {

    // Rotas de Autenticação (Uso do Token)
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::get('user', [AuthController::class, 'user']);

    // Rotas de CRUD de Usuários (Resource)
    Route::resource('users', UserController::class)->only([
        'index',
        'show',
        'store',
        'update',
        'destroy'
    ]);

    Route::post('items', [ItemController::class, 'store']);
    Route::put('items/{item}', [ItemController::class, 'update']);
    Route::delete('items/{item}', [ItemController::class, 'destroy']);
});
