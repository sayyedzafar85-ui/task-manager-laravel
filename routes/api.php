<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\UserController;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Route;

// So opening /api in a browser shows something useful instead of a 404
Route::get('/', fn () => ApiResponse::success([
    'name' => config('app.name'),
    'health' => url('/up'),
    'docs' => 'https://github.com/sayyedzafar85-ui/task-manager-laravel#readme',
    'endpoints' => [
        'POST /api/auth/register',
        'POST /api/auth/login',
        'GET /api/auth/me',
        'POST /api/auth/logout',
        'PUT /api/profile',
        'PUT /api/profile/password',
        'GET /api/projects',
        'GET /api/tasks',
        'admin only: /api/users, and POST/PUT/DELETE on /api/projects and /api/tasks',
    ],
]));

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::put('profile', [ProfileController::class, 'update']);
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1');

    Route::apiResource('projects', ProjectController::class)->only(['index', 'show']);
    Route::apiResource('tasks', TaskController::class)->only(['index', 'show']);

    Route::middleware('role:ADMIN')->group(function () {
        Route::apiResource('users', UserController::class)->only(['index', 'store']);
        Route::apiResource('projects', ProjectController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('tasks', TaskController::class)->only(['store', 'update', 'destroy']);
    });
});
