<?php

use App\Http\Controllers\Api\V1\AuditTrailController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\TaskActionItemController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\TaskReportController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::middleware('approved')->group(function () {
            Route::get('user', [AuthController::class, 'user'])->name('user');

            Route::get('roles', [RoleController::class, 'index'])
                ->middleware('role:admin')
                ->name('roles.index');

            Route::get('reports/tasks', TaskReportController::class)->name('reports.tasks');
            Route::get('audit-trails', AuditTrailController::class)
                ->middleware('role:admin')
                ->name('audit-trails.index');

            Route::patch('users/{user}/approval', [UserController::class, 'approve'])->name('users.approve');
            Route::apiResource('users', UserController::class);

            Route::get('tasks/{task}/history', [TaskController::class, 'history'])->name('tasks.history');
            Route::patch('tasks/{task}/action-items/{actionItem}', [TaskActionItemController::class, 'update'])
                ->name('tasks.action-items.update');
            Route::apiResource('tasks', TaskController::class);
        });
    });
});
