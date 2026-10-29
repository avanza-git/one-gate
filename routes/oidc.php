<?php

use App\Http\Controllers\Oidc\DiscoveryController;
use App\Http\Controllers\Oidc\EndSessionController;
use App\Http\Controllers\Oidc\JwksController;
use App\Http\Controllers\Oidc\RevokeTokenController;
use App\Http\Controllers\Oidc\UserInfoController;
use Illuminate\Support\Facades\Route;

Route::get('.well-known/openid-configuration', DiscoveryController::class)->name('oidc.discovery');

Route::prefix('oauth')->name('oidc.')->group(function () {
    Route::get('jwks', JwksController::class)->name('jwks');

    Route::match(['get', 'post'], 'userinfo', UserInfoController::class)
        ->middleware('auth:api')
        ->name('userinfo');

    Route::post('revoke', RevokeTokenController::class)
        ->middleware('throttle')
        ->name('revoke');

    Route::get('logout', EndSessionController::class)
        ->middleware('web')
        ->name('logout');
});
