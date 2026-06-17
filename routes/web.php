<?php

use App\Http\Controllers\AuditTrailController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TaskActionItemController;
use App\Http\Controllers\TaskManagementController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware('auth')->get('approval-pending', function (Request $request) {
    if ($request->user()->isApproved()) {
        return redirect()->route('dashboard');
    }

    return Inertia::render('auth/pending-approval');
})->name('approval.pending');

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('audit-trails', AuditTrailController::class)->name('audit-trails.index');
    Route::get('users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('users/create', [UserManagementController::class, 'create'])->name('users.create');
    Route::post('users', [UserManagementController::class, 'store'])->name('users.store');
    Route::get('users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
    Route::patch('users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::patch('users/{user}/approval', [UserManagementController::class, 'approve'])->name('users.approve');
    Route::delete('users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    Route::get('tasks/create', [TaskManagementController::class, 'create'])->name('tasks.create');
    Route::post('tasks', [TaskManagementController::class, 'store'])->name('tasks.store');
    Route::patch('tasks/{task}/action-items/{actionItem}', [TaskActionItemController::class, 'update'])->name('tasks.action-items.update');
    Route::get('tasks/{task}/edit', [TaskManagementController::class, 'edit'])->name('tasks.edit');
    Route::patch('tasks/{task}', [TaskManagementController::class, 'update'])->name('tasks.update');
    Route::delete('tasks/{task}', [TaskManagementController::class, 'destroy'])->name('tasks.destroy');
    Route::get('tasks/{task}', [TaskManagementController::class, 'show'])->name('tasks.show');
    Route::get('tasks', [TaskManagementController::class, 'index'])->name('tasks.index');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
