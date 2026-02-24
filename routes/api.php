<?php

use Core\Auth\Infrastructure\Http\Controllers\AuthController;
use App\Framework\Route;

// Todas las rutas definidas aquí tendrán automáticamente el prefijo /api

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::get('/logout', [AuthController::class, 'logout']);
Route::get('/me', [AuthController::class, 'me']);