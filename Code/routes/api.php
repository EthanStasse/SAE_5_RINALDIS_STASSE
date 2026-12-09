<?php

use App\Http\Controllers\Api\V1\BoitierCourantController;
use App\Http\Controllers\Api\V1\MesureController;
use App\Http\Controllers\Api\V1\MoiController;
use App\Http\Middleware\AuthentifierBoitier;
use App\Http\Middleware\DefinirStructureApi;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

/*
 * API des boîtiers capteurs (module C). Préfixe automatique : /api.
 * Ni session ni cookie : chaque requête porte le jeton de son boîtier.
 */
Route::prefix('v1')
    ->middleware(AuthentifierBoitier::class)
    ->group(function () {
        Route::get('/boitier', BoitierCourantController::class)->name('api.v1.boitier');
        // ENF-SEC-07 : 60 mesures par minute et par boîtier (limiteur « mesures »).
        Route::post('/mesures', [MesureController::class, 'store'])
            ->middleware('throttle:mesures')
            ->name('api.v1.mesures.store');
    });

/*
 * API des utilisateurs (jeton Sanctum créé par « php artisan api:jeton »).
 * Groupe séparé de celui des boîtiers : auth:sanctum ne s'applique jamais aux
 * routes des boîtiers, et AuthentifierBoitier jamais à celles-ci.
 * Le Jardin est choisi par l'en-tête X-Structure-Id (DefinirStructureApi).
 */
// 120 requêtes par minute et par compte.
RateLimiter::for('api-utilisateurs', function (Request $request) {
    return Limit::perMinute(120)->by('api-utilisateur:'.($request->user()?->getAuthIdentifier() ?? $request->ip()));
});

Route::prefix('v1')
    ->middleware(['auth:sanctum', DefinirStructureApi::class, 'throttle:api-utilisateurs'])
    ->name('api.v1.')
    ->group(function () {
        Route::get('/moi', [MoiController::class, 'show'])->name('moi');
        Route::delete('/moi/jeton', [MoiController::class, 'revoquerJeton'])->name('moi.jeton.revoquer');
    });
