<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'portal', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('can:'.Permission::ManageClients->value)->group(function () {
        Route::resource('clients', ClientController::class)->except('show');
        Route::post('clients/{client}/secret', [ClientController::class, 'regenerateSecret'])->name('clients.secret');
    });

    Route::middleware('can:'.Permission::ManageUsers->value)->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::delete('users/{user}/sessions', [UserController::class, 'destroySessions'])->name('users.sessions.destroy');
        Route::delete('users/{user}/tokens', [UserController::class, 'revokeTokens'])->name('users.tokens.destroy');
    });

    Route::resource('roles', RoleController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->middleware('can:'.Permission::ManageRoles->value);

    Route::resource('groups', GroupController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->middleware('can:'.Permission::ManageGroups->value);
});
