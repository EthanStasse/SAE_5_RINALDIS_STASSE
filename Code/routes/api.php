<?php

use App\Http\Controllers\Api\V1\BoitierCourantController;
use App\Http\Controllers\Api\V1\Comptes\CompteController;
use App\Http\Controllers\Api\V1\MesureController;
use App\Http\Controllers\Api\V1\MoiController;
use App\Http\Controllers\Api\V1\Paniers\CompositionController;
use App\Http\Controllers\Api\V1\Paniers\LegumeController;
use App\Http\Controllers\Api\V1\Paniers\PeriodeController;
use App\Http\Controllers\Api\V1\Paniers\StockBesoinsController;
use App\Http\Controllers\Api\V1\Paniers\TypePanierController;
use App\Http\Controllers\Api\V1\Securite\JournalConnexionController;
use App\Http\Controllers\Api\V1\Serres\AlerteController;
use App\Http\Controllers\Api\V1\Serres\BoitierController;
use App\Http\Controllers\Api\V1\Serres\MesureSerreController;
use App\Http\Controllers\Api\V1\Serres\SerreController;
use App\Http\Controllers\Api\V1\Serres\SeuilController;
use App\Http\Controllers\Api\V1\Structures\StructureController;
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

        // Module C : serres, boîtiers, seuils, mesures, alertes.
        Route::apiResource('serres', SerreController::class);
        Route::get('/serres/{serre}/seuils', [SeuilController::class, 'show'])->name('serres.seuils.show');
        Route::put('/serres/{serre}/seuils', [SeuilController::class, 'update'])->name('serres.seuils.update');
        // scopeBindings : un boîtier ou une mesure d'une autre serre répond 404.
        Route::scopeBindings()->group(function () {
            Route::apiResource('serres.boitiers', BoitierController::class);
            Route::post('/serres/{serre}/boitiers/{boitier}/regenerer-jeton', [BoitierController::class, 'regenererJeton'])
                ->name('serres.boitiers.regenerer-jeton');
            Route::post('/serres/{serre}/boitiers/{boitier}/revoquer', [BoitierController::class, 'revoquer'])
                ->name('serres.boitiers.revoquer');
            // Pas de POST ni de PUT : une mesure ne vient que d'un boîtier, et ne se modifie jamais.
            Route::get('/serres/{serre}/mesures', [MesureSerreController::class, 'index'])->name('serres.mesures.index');
            Route::delete('/serres/{serre}/mesures/{mesure}', [MesureSerreController::class, 'destroy'])
                ->name('serres.mesures.destroy');
        });
        Route::get('/alertes', [AlerteController::class, 'index'])->name('alertes.index');
        Route::get('/alertes/{alerte}', [AlerteController::class, 'show'])->name('alertes.show');

        // Module A : légumes, types de paniers, périodes, stock, besoins, compositions.
        Route::apiResource('legumes', LegumeController::class);
        Route::apiResource('types-paniers', TypePanierController::class)->parameters(['types-paniers' => 'type']);
        Route::apiResource('periodes', PeriodeController::class);
        Route::get('/periodes/{periode}/stock', [StockBesoinsController::class, 'stock'])->name('periodes.stock.show');
        Route::put('/periodes/{periode}/stock', [StockBesoinsController::class, 'enregistrerStock'])->name('periodes.stock.update');
        Route::get('/periodes/{periode}/besoins', [StockBesoinsController::class, 'besoins'])->name('periodes.besoins.show');
        Route::put('/periodes/{periode}/besoins', [StockBesoinsController::class, 'enregistrerBesoins'])->name('periodes.besoins.update');
        Route::post('/periodes/{periode}/calculer', [CompositionController::class, 'calculer'])->name('periodes.calculer');
        Route::post('/periodes/{periode}/valider', [CompositionController::class, 'valider'])->name('periodes.valider');
        // Pas de POST : une composition naît de la validation d'une période.
        Route::apiResource('compositions', CompositionController::class)->except(['store']);

        // Module D : comptes du Jardin courant (gerer-comptes) et Jardins du réseau (gerer-structures).
        Route::get('/comptes', [CompteController::class, 'index'])->name('comptes.index');
        Route::post('/comptes', [CompteController::class, 'store'])->name('comptes.store');
        Route::get('/comptes/{compte}', [CompteController::class, 'show'])->name('comptes.show');
        Route::patch('/comptes/{compte}', [CompteController::class, 'update'])->name('comptes.update');
        Route::put('/comptes/{compte}/roles', [CompteController::class, 'roles'])->name('comptes.roles');
        Route::delete('/comptes/{compte}', [CompteController::class, 'destroy'])->name('comptes.destroy');
        Route::apiResource('structures', StructureController::class);
        // EF-D-11 : journal des connexions (voir-audit), en lecture seule : aucune route d'écriture.
        Route::get('/journal-connexions', [JournalConnexionController::class, 'index'])->name('journal-connexions.index');
        Route::get('/journal-connexions/{ligne}', [JournalConnexionController::class, 'show'])->name('journal-connexions.show');
    });
