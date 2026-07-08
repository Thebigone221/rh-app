<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\EmployeController;
use App\Http\Controllers\API\CongeController;
use App\Http\Controllers\API\RecrutementController;
use App\Http\Controllers\API\IAController;
use App\Http\Controllers\API\RapportController;

// Routes publiques
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// Routes protégées
Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', [AuthController::class, 'user']);

    // Employés
    Route::apiResource('employes', EmployeController::class);
    Route::get('employes/{employe}/evaluations', [EmployeController::class, 'evaluations']);
    Route::post('employes/{employe}/evaluation', [EmployeController::class, 'storeEvaluation']);
    Route::get('employes/{employe}/conges', [EmployeController::class, 'conges']);

    // Congés
    Route::apiResource('conges', CongeController::class);
    Route::put('conges/{conge}/status', [CongeController::class, 'updateStatus']);

    // Recrutement
    Route::apiResource('offres', RecrutementController::class);
    Route::post('offres/{offre}/candidats', [RecrutementController::class, 'storeCandidat']);
    Route::post('offres/{offre}/analyze', [RecrutementController::class, 'analyzeOffre']);
    Route::get('candidats', [RecrutementController::class, 'indexCandidats']);
    Route::get('candidats/{candidat}', [RecrutementController::class, 'showCandidat']);

    // IA
    Route::prefix('ia')->group(function () {
        Route::post('predict/turnover', [IAController::class, 'predictTurnover']);
        Route::post('predict/performance', [IAController::class, 'predictPerformance']);
        Route::post('match/cv', [IAController::class, 'matchCV']);
        Route::post('chatbot', [IAController::class, 'chatbot']);
        Route::get('analytics/dashboard', [IAController::class, 'dashboard']);
    });

    // Rapports
    Route::prefix('reports')->group(function () {
        Route::get('employes', [RapportController::class, 'employes']);
        Route::get('performance', [RapportController::class, 'performance']);
        Route::get('turnover', [RapportController::class, 'turnover']);
        Route::get('conges', [RapportController::class, 'conges']);
    });

    // Export / Import
    Route::prefix('export')->group(function () {
        Route::get('employes/csv', [RapportController::class, 'exportEmployesCSV']);
        Route::get('employes/{employe}/pdf', [RapportController::class, 'exportFicheEmployePDF']);
        Route::get('employes/pdf', [RapportController::class, 'exportListeEmployesPDF']);
    });
    Route::post('import/employes', [RapportController::class, 'importEmployesCSV']);
});
