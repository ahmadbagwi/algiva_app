<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

use App\Http\Controllers\AccessController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\ActiveSession;
use Spatie\Permission\Middleware\RoleMiddleware;

Route::prefix('api/v1')->group(function () {
    Route::post('login', [SessionController::class, 'login'])->middleware('throttle:10,1');
    Route::middleware(['auth:sanctum', ActiveSession::class])->group(function () {
        Route::get('me', [SessionController::class, 'me']);
        Route::put('profile', [SessionController::class, 'profile']);
        Route::put('password', [SessionController::class, 'password'])->middleware('throttle:10,1');
        Route::post('logout', [SessionController::class, 'logout']);
        Route::middleware(RoleMiddleware::class.':Superadmin')->group(function () {
            Route::get('users', [AccountController::class, 'index']);
            Route::post('users', [AccountController::class, 'save']);
            Route::put('users/{user}', [AccountController::class, 'save']);
            Route::delete('users/{user}', [AccountController::class, 'destroy']);
            Route::get('roles', [AccessController::class, 'roles']);
            Route::post('roles', [AccessController::class, 'saveRole']);
            Route::put('roles/{role}', [AccessController::class, 'saveRole']);
            Route::delete('roles/{role}', [AccessController::class, 'deleteRole']);
            Route::get('permissions', [AccessController::class, 'permissions']);
            Route::post('permissions', [AccessController::class, 'savePermission']);
            Route::put('permissions/{permission}', [AccessController::class, 'savePermission']);
            Route::delete('permissions/{permission}', [AccessController::class, 'deletePermission']);
        });
    });
});
