<?php

use Core\Auth\Infrastructure\Http\Controllers\AuthController;
use Core\Task\Infrastructure\Http\Controllers\TaskController;
use Core\GoogleClassroom\Infrastructure\Http\Controllers\GoogleClassroomController;
use App\Framework\Route;

// Todas las rutas definidas aquí tendrán automáticamente el prefijo /api

// --- Auth ---
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::get('/logout', [AuthController::class, 'logout']);
Route::get('/me', [AuthController::class, 'me']);

// --- Tasks ---
Route::get('/tasks', [TaskController::class, 'index']);
Route::post('/tasks', [TaskController::class, 'store']);
Route::get('/tasks/{id}', [TaskController::class, 'show']);
Route::put('/tasks/{id}', [TaskController::class, 'update']);
Route::delete('/tasks/{id}', [TaskController::class, 'destroy']);

// --- Google Classroom ---
Route::get('/google/auth', [GoogleClassroomController::class, 'auth']);
Route::get('/google/callback', [GoogleClassroomController::class, 'callback']);
Route::post('/google/sync', [GoogleClassroomController::class, 'sync']);
Route::post('/google/unsync', [GoogleClassroomController::class, 'unsync']);
Route::get('/google/status', [GoogleClassroomController::class, 'status']);
Route::get('/google/courses', [GoogleClassroomController::class, 'courses']);
Route::post('/google/disconnect', [GoogleClassroomController::class, 'disconnect']);
