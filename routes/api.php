<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1');
Route::post('/carte/identifier', [AuthController::class, 'identifierCarte'])->middleware('throttle:20,1');
Route::post('/mot-de-passe-oublie', [AuthController::class, 'motDePasseOublie'])->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', 'mot-de-passe.definitif'])->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    Route::get('/etablissement', \App\Http\Controllers\Api\EtablissementController::class);
    Route::get('/cours/{cours}/fichier', [\App\Http\Controllers\CoursController::class, 'fichier'])->whereNumber('cours');

    // Notifications
    Route::get('/notifications', [\App\Http\Controllers\Api\NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [\App\Http\Controllers\Api\NotificationController::class, 'markAllAsRead']);
    Route::get('/notifications/count', [\App\Http\Controllers\Api\NotificationController::class, 'unreadCount']);
    Route::delete('/notifications', [\App\Http\Controllers\Api\NotificationController::class, 'destroyRead']);
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\Api\NotificationController::class, 'markAsRead']);
    Route::delete('/notifications/{id}', [\App\Http\Controllers\Api\NotificationController::class, 'destroy']);

    // -------------------------------------------------------
    // Parent APIs
    // -------------------------------------------------------
    Route::prefix('parent')->middleware(['role:parent', 'enfant.du.parent'])->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Api\Parent\DashboardController::class, 'index']);
        Route::get('/enfants', [\App\Http\Controllers\Api\Parent\EnfantsController::class, 'index']);

        Route::prefix('eleve/{eleve_id}')->group(function () {
            Route::get('/bulletins', [\App\Http\Controllers\Api\Parent\BulletinController::class, 'index']);
            Route::get('/bulletins/{bulletin_id}', [\App\Http\Controllers\Api\Parent\BulletinController::class, 'show']);
            Route::get('/bulletins/{bulletin_id}/pdf', [\App\Http\Controllers\Api\Parent\BulletinController::class, 'pdf'])->whereNumber('bulletin_id');
            Route::get('/notes', [\App\Http\Controllers\Api\Parent\NoteController::class, 'index']);
            Route::get('/absences', [\App\Http\Controllers\Api\Parent\AbsenceController::class, 'index']);
            Route::post('/absences/{absence_id}/justifier', [\App\Http\Controllers\Api\Parent\AbsenceController::class, 'justifier']);
            Route::get('/cours', [\App\Http\Controllers\CoursController::class, 'apiEnfant'])->whereNumber('eleve_id');
            Route::get('/paiements', [\App\Http\Controllers\SituationFinanciereController::class, 'apiEnfant'])->whereNumber('eleve_id');
            Route::get('/paiements/{paiement}/recu', [\App\Http\Controllers\SituationFinanciereController::class, 'apiRecuEnfant'])->whereNumber(['eleve_id', 'paiement']);
            Route::get('/emploi-du-temps', [\App\Http\Controllers\Api\Parent\EmploiController::class, 'show']);
            Route::get('/parcours', [\App\Http\Controllers\Api\Parent\EnfantsController::class, 'parcoursEnfant']);
            Route::get('/parcours/{annee_scolaire_id}/certificat', [\App\Http\Controllers\Api\Parent\EnfantsController::class, 'certificat'])->whereNumber('annee_scolaire_id');
            Route::get('/parcours/livret', [\App\Http\Controllers\Api\Parent\EnfantsController::class, 'livret']);
            Route::get('/matieres', [\App\Http\Controllers\Api\ScolariteController::class, 'matieres'])->whereNumber('eleve_id');
            Route::get('/examens', [\App\Http\Controllers\Api\ScolariteController::class, 'examens'])->whereNumber('eleve_id');
            Route::get('/programme', [\App\Http\Controllers\Api\ScolariteController::class, 'programme'])->whereNumber('eleve_id');
        });
    });

    // -------------------------------------------------------
    // Eleve APIs
    // -------------------------------------------------------
    Route::prefix('eleve')->middleware('role:eleve')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Api\Eleve\DashboardController::class, 'index']);
        Route::get('/notes', [\App\Http\Controllers\Api\Eleve\NoteController::class, 'index']);
        Route::get('/absences', [\App\Http\Controllers\Api\Eleve\AbsenceController::class, 'index']);
        Route::get('/bulletins', [\App\Http\Controllers\Api\Eleve\BulletinController::class, 'index']);
        Route::get('/bulletins/{bulletin_id}', [\App\Http\Controllers\Api\Eleve\BulletinController::class, 'show']);
        Route::get('/bulletins/{bulletin_id}/pdf', [\App\Http\Controllers\Api\Eleve\BulletinController::class, 'pdf'])->whereNumber('bulletin_id');
        Route::get('/cours', [\App\Http\Controllers\CoursController::class, 'apiEleve']);
        Route::get('/paiements', [\App\Http\Controllers\SituationFinanciereController::class, 'apiEleve']);
        Route::get('/paiements/{paiement}/recu', [\App\Http\Controllers\SituationFinanciereController::class, 'recuEleve'])->whereNumber('paiement');
        Route::get('/emploi-du-temps', [\App\Http\Controllers\Api\Eleve\EmploiController::class, 'index']);
        Route::get('/matieres', [\App\Http\Controllers\Api\ScolariteController::class, 'matieres']);
        Route::get('/examens', [\App\Http\Controllers\Api\ScolariteController::class, 'examens']);
        Route::get('/programme', [\App\Http\Controllers\Api\ScolariteController::class, 'programme']);
        Route::get('/parcours', [\App\Http\Controllers\Api\Eleve\DashboardController::class, 'parcours']);
        Route::get('/parcours/{annee_scolaire_id}/certificat', [\App\Http\Controllers\Api\Eleve\DashboardController::class, 'certificat'])->whereNumber('annee_scolaire_id');
        Route::get('/parcours/livret', [\App\Http\Controllers\Api\Eleve\DashboardController::class, 'livret']);
    });

    // -------------------------------------------------------
    // Enseignant APIs
    // -------------------------------------------------------
    Route::prefix('enseignant')->middleware('role:enseignant')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Api\Enseignant\DashboardController::class, 'index']);
        Route::get('/emploi-du-temps', [\App\Http\Controllers\Api\Enseignant\EmploiController::class, 'index']);

        Route::get('/cours', [\App\Http\Controllers\Enseignant\CoursController::class, 'apiIndex']);
        Route::post('/cours', [\App\Http\Controllers\Enseignant\CoursController::class, 'apiStore']);

        Route::prefix('evaluations')->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\Enseignant\EvaluationController::class, 'index']);
            Route::post('/', [\App\Http\Controllers\Api\Enseignant\EvaluationController::class, 'store']);
            Route::get('/{id}', [\App\Http\Controllers\Api\Enseignant\EvaluationController::class, 'show']);
            Route::put('/{id}', [\App\Http\Controllers\Api\Enseignant\EvaluationController::class, 'update']);
            Route::delete('/{id}', [\App\Http\Controllers\Api\Enseignant\EvaluationController::class, 'destroy']);
        });

        Route::prefix('notes')->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\Enseignant\NoteController::class, 'index']);
            Route::post('/', [\App\Http\Controllers\Api\Enseignant\NoteController::class, 'store']);
            Route::post('/bulk', [\App\Http\Controllers\Api\Enseignant\NoteController::class, 'bulkStore']);
        });

        Route::prefix('absences')->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\Enseignant\AbsenceController::class, 'index']);
            Route::post('/', [\App\Http\Controllers\Api\Enseignant\AbsenceController::class, 'store']);
            Route::post('/bulk', [\App\Http\Controllers\Api\Enseignant\AbsenceController::class, 'bulkStore']);
            Route::delete('/{id}', [\App\Http\Controllers\Api\Enseignant\AbsenceController::class, 'destroy']);
        });

        Route::prefix('classes')->group(function () {
            Route::get('/{id}/eleves', [\App\Http\Controllers\Api\Enseignant\ClasseController::class, 'eleves']);
        });
    });

    // -------------------------------------------------------
    // Admin APIs
    // -------------------------------------------------------
    Route::prefix('admin')->middleware('role:administrateur')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Api\Admin\DashboardController::class, 'index']);

        Route::prefix('users')->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\Admin\UserController::class, 'index']);
            Route::post('/', [\App\Http\Controllers\Api\Admin\UserController::class, 'store']);
            Route::get('/{id}', [\App\Http\Controllers\Api\Admin\UserController::class, 'show']);
            Route::put('/{id}', [\App\Http\Controllers\Api\Admin\UserController::class, 'update']);
            Route::delete('/{id}', [\App\Http\Controllers\Api\Admin\UserController::class, 'destroy']);
        });
    });
});