<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AssessmentHistoryController;
use App\Http\Controllers\AssessmentPeriodController;
use App\Http\Controllers\AssessmentResponseController;
use App\Http\Controllers\AssignmentController;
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

Route::prefix('v1/assignments')->middleware(['auth:sanctum', ActiveSession::class])->group(function () {
    Route::middleware('can:assessment.tasks')->group(function () {
        Route::get('mine', [AssignmentController::class, 'index'])->name('tasks.index');
        Route::get('mine/{id}', [AssignmentController::class, 'show'])->whereUuid('id')->name('tasks.show');
    });
    Route::middleware([RoleMiddleware::class.':Superadmin|Operator', 'can:assessment.assign'])->group(function () {
        Route::controller(AssessmentPeriodController::class)->group(function () {
            Route::get('periods', 'index');
            Route::post('periods', 'write');
            Route::put('periods/{period}', 'write')->whereUuid('period');
            Route::delete('periods/{period}', 'destroy')->whereUuid('period');
            Route::get('periods/{period}/candidates', 'candidates')->whereUuid('period');
        });
        Route::controller(AssignmentController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'create');
            Route::get('{id}', 'show')->whereUuid('id');
            Route::put('{assignment}', 'change')->whereUuid('assignment');
        });
    });
});

Route::prefix('v1/student-assessments')->middleware(['auth:sanctum', ActiveSession::class])->controller(AssessmentResponseController::class)->group(function () {
    Route::middleware([RoleMiddleware::class.':Guru', 'can:assessment.tasks'])->group(function () {
        Route::get('filters', 'filters');
        Route::get('{id}', 'show')->whereUuid('id');
        Route::put('{id}', 'save')->whereUuid('id');
    });
    Route::get('{id}/result', 'result')->whereUuid('id')->middleware([RoleMiddleware::class.':Superadmin|Operator', 'can:assessment.assign', 'can:assessment.results']);
});

Route::prefix('v1/staff-assessments')->middleware(['auth:sanctum', ActiveSession::class])->name('staff.')->controller(AssessmentResponseController::class)->group(function () {
    Route::middleware([RoleMiddleware::class.':SDM|Guru|Manager', 'can:assessment.tasks'])->group(function () {
        Route::get('{id}', 'show')->whereUuid('id')->name('show');
        Route::put('{id}', 'save')->whereUuid('id')->name('save');
    });
    Route::middleware([RoleMiddleware::class.':Superadmin|Operator', 'can:assessment.assign', 'can:assessment.results'])->group(function () {
        Route::get('monitor', 'monitor')->name('monitor');
        Route::get('{id}/result', 'result')->whereUuid('id')->name('result');
    });
});

Route::prefix('v1/history/{target}')->whereIn('target', ['student', 'staff'])->middleware(['auth:sanctum', ActiveSession::class])->controller(AssessmentHistoryController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('options', 'options');
    Route::get('{id}/{other?}', 'detail')->whereUuid('id')->whereUuid('other');
});
