<?php

use App\Http\Controllers\Api\PedidoViagemController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/cadastrar', [UserController::class, 'cadastrar']);
Route::post('/login', [UserController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/pedidos-viagem', [PedidoViagemController::class, 'index']);
    Route::get('/pedidos-viagem/{id}', [PedidoViagemController::class, 'show']);
    Route::post('/pedidos-viagem', [PedidoViagemController::class, 'store']);
    Route::patch('/pedidos-viagem/{id}/status', [PedidoViagemController::class, 'updateStatus']);
});
