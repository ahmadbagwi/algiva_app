<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\ActiveSession;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\RoleMiddleware;

Route::prefix('v1')->group(function () {
    Route::post('forgot-password', [SessionController::class, 'forgot'])->middleware('throttle:account');
    Route::post('reset-password', [SessionController::class, 'reset'])->middleware('throttle:account');
    Route::post('login', [SessionController::class, 'login'])->middleware('throttle:account');
    Route::middleware(['auth:sanctum', ActiveSession::class])->group(function () {
        Route::prefix('master/{resource}')->group(function () {
            Route::get('/', [MasterController::class, 'index']);
            Route::get('{id}', [MasterController::class, 'show'])->whereUuid('id');
            Route::post('/', [MasterController::class, 'write']);
            Route::put('{id}', [MasterController::class, 'write'])->whereUuid('id');
            Route::delete('{id}', [MasterController::class, 'write'])->whereUuid('id');
        });
        Route::get('me', [SessionController::class, 'me']);
        Route::put('profile', [SessionController::class, 'profile']);
        Route::put('password', [SessionController::class, 'password'])->middleware('throttle:10,1');
        Route::post('logout', [SessionController::class, 'logout']);
        Route::middleware('can:administer,'.User::class)->group(function () {
            Route::get('users', [AccountController::class, 'index']);
            Route::post('users', [AccountController::class, 'save']);
            Route::put('users/{user}', [AccountController::class, 'save'])->whereUuid('user');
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
require __DIR__.'/psb.php';

Route::prefix('v1/assessments')->middleware(['auth:sanctum', ActiveSession::class, RoleMiddleware::class.':Superadmin', 'can:assessment.manage'])->controller(AssessmentController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'create');
    Route::get('{version}', 'show')->whereUuid('version');
    Route::post('{version}/{action}', 'change')->whereUuid('version')->whereIn('action', ['save', 'copy', 'publish', 'archive', 'toggle', 'discard']);
});
