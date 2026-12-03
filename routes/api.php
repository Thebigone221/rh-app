<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Broadcast;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\EmployeController;
use App\Http\Controllers\API\CongeController;
use App\Http\Controllers\API\RecrutementController;
use App\Http\Controllers\API\IAController;
use App\Http\Controllers\API\RapportController;
use App\Http\Controllers\API\BulletinPaieController;
use App\Http\Controllers\API\AuditLogController;
use App\Http\Controllers\API\NotificationController;
use App\Http\Controllers\API\DocumentController;
use App\Http\Controllers\API\OnboardingTemplateController;
use App\Http\Controllers\API\OnboardingController;
use App\Http\Controllers\API\OffboardingController;
use App\Http\Controllers\API\DashboardController;
use App\Http\Controllers\API\DepartementController;
use App\Http\Controllers\API\AdminUserController;
use App\Http\Controllers\API\EvaluationCycleController;
use App\Http\Controllers\API\FormationController;
use App\Http\Controllers\API\ObjectifController;
use App\Http\Controllers\API\SignatureController;
use App\Http\Controllers\API\AnalyticsController;
use App\Http\Controllers\API\AttendanceController;
use App\Http\Controllers\API\CalendarController;
use App\Http\Controllers\API\CommunicationController;
use App\Http\Controllers\API\ContratController;
use App\Http\Controllers\API\DisciplineController;
use App\Http\Controllers\API\CandidatureController;
use App\Http\Controllers\API\EvaluationListController;
use App\Http\Controllers\API\PositionController;
use App\Http\Controllers\API\ReferentielController;
use App\Http\Controllers\API\EnqueteController;
use App\Http\Controllers\API\TalentController;
use App\Http\Controllers\API\TacheController;
use App\Http\Controllers\API\ReconnaissanceController;
use App\Http\Controllers\API\SkillController;
use App\Http\Controllers\API\PulseSurveyController;
use App\Http\Controllers\API\FeedbackController;
use App\Http\Controllers\API\SecurityController;
use App\Http\Controllers\API\MeetingController;

Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

Broadcast::routes(['middleware' => ['auth:sanctum']]);

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', [AuthController::class, 'user']);
    Route::put('user', [AuthController::class, 'updateProfile']);
    Route::put('user/password', [AuthController::class, 'updatePassword']);
    Route::post('user/avatar', [AuthController::class, 'uploadAvatar']);
    Route::put('user/notifications', [AuthController::class, 'updatePreferences']);

    // Audit Logs - Admin, RH seulement
    Route::middleware('role:Admin,RH')->group(function () {
        Route::get('audit-logs', [AuditLogController::class, 'index']);
        Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show']);
    });

    // Onboarding / Offboarding - Admin, RH seulement
    Route::middleware('role:Admin,RH')->group(function () {
        Route::apiResource('onboarding-templates', OnboardingTemplateController::class);
        Route::apiResource('onboardings', OnboardingController::class);
        Route::apiResource('offboardings', OffboardingController::class);
    });

    // Cycles d'évaluation - Admin, RH, Manager
    Route::middleware('role:Admin,RH,Manager')->group(function () {
        Route::get('evaluation-cycles/{evaluationCycle}/employees', [EvaluationCycleController::class, 'employees']);
    });
    Route::middleware('role:Admin,RH')->group(function () {
        Route::apiResource('evaluation-cycles', EvaluationCycleController::class);
    });

    // Départements
    Route::middleware('role:Admin,RH')->group(function () {
        Route::get('departements', [DepartementController::class, 'index']);
        Route::get('departements/organigramme', [DepartementController::class, 'organigramme']);
        Route::post('departements', [DepartementController::class, 'store']);
        Route::put('departements/{departement}', [DepartementController::class, 'update']);
        Route::delete('departements/{departement}', [DepartementController::class, 'destroy']);
    });

    // Formations - Admin, RH, Manager, Employe
    Route::middleware('role:Admin,RH,Manager,Employe')->group(function () {
        Route::apiResource('formations', FormationController::class);
    });

    // Objectifs (OKRs) - Admin, RH, Manager
    Route::middleware('role:Admin,RH,Manager')->group(function () {
        Route::apiResource('objectifs', ObjectifController::class);
        Route::patch('key-results/{keyResult}', [ObjectifController::class, 'updateKeyResult']);
    });

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::put('notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::put('notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // Employés - Admin, RH, Manager
    Route::middleware('role:Admin,RH,Manager')->group(function () {
        Route::get('employes', [EmployeController::class, 'index']);
        Route::post('employes', [EmployeController::class, 'store']);
        Route::get('employes/{employe}', [EmployeController::class, 'show']);
        Route::match(['put', 'patch'], 'employes/{employe}', [EmployeController::class, 'update']);
        Route::get('employes/{employe}/evaluations', [EmployeController::class, 'evaluations']);
        Route::post('employes/{employe}/evaluation', [EmployeController::class, 'storeEvaluation']);
        Route::get('employes/{employe}/conges', [EmployeController::class, 'conges']);
    });

    // Supprimer / Inviter un employé - Admin, RH seulement
    Route::delete('employes/{employe}', [EmployeController::class, 'destroy'])
        ->middleware('role:Admin,RH');
    Route::post('employes/{employe}/invite', [EmployeController::class, 'invite'])
        ->middleware('role:Admin,RH');

    // Congés - tous les utilisateurs authentifiés (scoping dans le controller)
    Route::get('conges/balance', [CongeController::class, 'balance']);
    Route::get('conges', [CongeController::class, 'index']);
    Route::post('conges', [CongeController::class, 'store']);
    Route::get('conges/{conge}', [CongeController::class, 'show']);
    Route::put('conges/{conge}', [CongeController::class, 'update']);
    Route::delete('conges/{conge}', [CongeController::class, 'destroy']);
    Route::put('conges/{conge}/status', [CongeController::class, 'updateStatus']);
    Route::patch('conges/balance/enfant', [CongeController::class, 'updateEnfant']);

    // Recrutement - Admin, RH seulement
    Route::middleware('role:Admin,RH')->group(function () {
        Route::apiResource('offres', RecrutementController::class);
        Route::post('offres/{offre}/candidats', [RecrutementController::class, 'storeCandidat']);
        Route::post('offres/{offre}/analyze', [RecrutementController::class, 'analyzeOffre']);
        Route::get('candidats', [RecrutementController::class, 'indexCandidats']);
        Route::get('candidats/{candidat}', [RecrutementController::class, 'showCandidat']);
    });

    // Bulletins de paie - tous les utilisateurs (scoping dans le controller)
    Route::get('bulletins', [BulletinPaieController::class, 'index']);
    Route::get('bulletins/{bulletin}', [BulletinPaieController::class, 'show']);
    Route::get('bulletins/{bulletin}/pdf', [BulletinPaieController::class, 'downloadPdf']);
    Route::middleware('role:Admin,RH')->group(function () {
        Route::post('bulletins', [BulletinPaieController::class, 'store']);
        Route::put('bulletins/{bulletin}', [BulletinPaieController::class, 'update']);
        Route::delete('bulletins/{bulletin}', [BulletinPaieController::class, 'destroy']);
    });

    // Signatures
    Route::match(['get', 'put'], 'signatures/mine', [SignatureController::class, 'maSignature']);
    Route::get('signatures/demandes', [SignatureController::class, 'demandes']);
    Route::post('signatures/demandes', [SignatureController::class, 'storeDemande']);
    Route::post('signatures/demandes/{demandeSignature}/signer', [SignatureController::class, 'signer']);
    Route::post('signatures/demandes/{demandeSignature}/refuser', [SignatureController::class, 'refuser']);

    // Dashboard - tous les utilisateurs authentifiés
    Route::get('ia/dashboard', [DashboardController::class, 'index']);

    // IA - Admin, RH seulement
    Route::middleware(['role:Admin,RH', 'throttle:ia'])->prefix('ia')->group(function () {
        Route::post('predict/turnover', [IAController::class, 'predictTurnover']);
        Route::post('predict/performance', [IAController::class, 'predictPerformance']);
        Route::post('match/cv', [IAController::class, 'matchCV']);
        Route::post('chatbot', [IAController::class, 'chatbot']);
        Route::post('voice', [IAController::class, 'voice']);
    });

    // Analytics
    Route::middleware('role:Admin,RH')->group(function () {
        Route::get('analytics', [AnalyticsController::class, 'index']);
    });

    // Présences (tous les utilisateurs)
    Route::get('attendances', [AttendanceController::class, 'index']);

    // Tâches
    Route::middleware('role:Admin,RH,Manager,Employe')->group(function () {
        Route::get('taches', [TacheController::class, 'index']);
        Route::post('taches', [TacheController::class, 'store']);
        Route::get('taches/{tache}', [TacheController::class, 'show']);
        Route::put('taches/{tache}', [TacheController::class, 'update']);
        Route::delete('taches/{tache}', [TacheController::class, 'destroy']);
        Route::patch('taches/{tache}/statut', [TacheController::class, 'updateStatut']);
    });

    // Calendrier (tous les utilisateurs)
    Route::get('calendar/events', [CalendarController::class, 'events']);

    // Meetings (tous les utilisateurs)
    Route::get('meetings', [MeetingController::class, 'index']);
    Route::post('meetings', [MeetingController::class, 'store']);
    Route::get('meetings/{meeting}', [MeetingController::class, 'show']);
    Route::put('meetings/{meeting}', [MeetingController::class, 'update']);
    Route::delete('meetings/{meeting}', [MeetingController::class, 'destroy']);

    // Communications
    Route::middleware('role:Admin,RH,Manager,Employe')->group(function () {
        Route::get('communications', [CommunicationController::class, 'index']);
        Route::post('communications', [CommunicationController::class, 'store']);
        Route::get('communications/{communication}', [CommunicationController::class, 'show']);
        Route::put('communications/{communication}', [CommunicationController::class, 'update']);
        Route::delete('communications/{communication}', [CommunicationController::class, 'destroy']);
    });

    // Contrats
    Route::middleware('role:Admin,RH,Manager')->group(function () {
        Route::get('contrats', [ContratController::class, 'index']);
        Route::post('contrats', [ContratController::class, 'store']);
        Route::get('contrats/{contrat}', [ContratController::class, 'show']);
        Route::put('contrats/{contrat}', [ContratController::class, 'update']);
        Route::delete('contrats/{contrat}', [ContratController::class, 'destroy']);
    });
    Route::get('referentiels/types-contrat', [ContratController::class, 'typesContrat']);

    // Référentiels CRUD (Admin/RH)
    Route::middleware('role:Admin,RH')->group(function () {
        Route::get('referentiels/{type}', [ReferentielController::class, 'index']);
        Route::post('referentiels/{type}', [ReferentielController::class, 'store']);
        Route::put('referentiels/{type}/{referentiel}', [ReferentielController::class, 'update']);
        Route::delete('referentiels/{type}/{referentiel}', [ReferentielController::class, 'destroy']);
    });

    // Discipline
    Route::middleware('role:Admin,RH,Manager,Employe')->group(function () {
        Route::get('discipline', [DisciplineController::class, 'index']);
        Route::post('discipline', [DisciplineController::class, 'store']);
        Route::get('discipline/{discipline}', [DisciplineController::class, 'show']);
        Route::put('discipline/{discipline}', [DisciplineController::class, 'update']);
        Route::delete('discipline/{discipline}', [DisciplineController::class, 'destroy']);
    });

    // Mes candidatures (tous les utilisateurs)
    Route::get('mes-candidatures', [CandidatureController::class, 'mesCandidatures']);

    // Évaluations
    Route::middleware('role:Admin,RH,Manager,Employe')->group(function () {
        Route::get('evaluations', [EvaluationListController::class, 'index']);
        Route::post('evaluations', [EvaluationListController::class, 'store']);
        Route::delete('evaluations/{evaluation}', [EvaluationListController::class, 'destroy']);
    });

    // Postes
    Route::middleware('role:Admin,RH')->group(function () {
        Route::get('positions', [PositionController::class, 'index']);
        Route::post('positions', [PositionController::class, 'store']);
        Route::put('positions/{position}', [PositionController::class, 'update']);
        Route::delete('positions/{position}', [PositionController::class, 'destroy']);
    });

    // Enquêtes
    Route::middleware('role:Admin,RH')->group(function () {
        Route::get('enquetes', [EnqueteController::class, 'index']);
        Route::post('enquetes', [EnqueteController::class, 'store']);
        Route::get('enquetes/{enquete}', [EnqueteController::class, 'show']);
        Route::put('enquetes/{enquete}', [EnqueteController::class, 'update']);
        Route::delete('enquetes/{enquete}', [EnqueteController::class, 'destroy']);
    });

    // Talents & Career Plans
    Route::middleware('role:Admin,RH')->group(function () {
        Route::get('talents', [TalentController::class, 'index']);
        Route::get('career-plans', [TalentController::class, 'careerPlans']);
        Route::post('career-plans', [TalentController::class, 'storeCareerPlan']);
        Route::get('career-plans/{careerPlan}', [TalentController::class, 'showCareerPlan']);
        Route::put('career-plans/{careerPlan}', [TalentController::class, 'updateCareerPlan']);
        Route::delete('career-plans/{careerPlan}', [TalentController::class, 'destroyCareerPlan']);
    });

    // Rapports - Admin, RH, Manager
    Route::middleware('role:Admin,RH,Manager')->prefix('reports')->group(function () {
        Route::get('employes', [RapportController::class, 'employes']);
        Route::get('performance', [RapportController::class, 'performance']);
        Route::get('turnover', [RapportController::class, 'turnover']);
        Route::get('conges', [RapportController::class, 'conges']);
    });

    // Export / Import - Admin, RH seulement
    Route::middleware(['role:Admin,RH', 'throttle:exports'])->group(function () {
        Route::prefix('export')->group(function () {
            Route::get('employes/csv', [RapportController::class, 'exportEmployesCSV']);
            Route::get('employes/{employe}/pdf', [RapportController::class, 'exportFicheEmployePDF']);
            Route::get('employes/pdf', [RapportController::class, 'exportListeEmployesPDF']);
        });
        Route::get('import/employes/template', [RapportController::class, 'downloadImportTemplate']);
        Route::post('import/employes', [RapportController::class, 'importEmployesCSV']);

        // Documents administratifs PDF
        Route::get('employes/{employe}/documents/{type}', [DocumentController::class, 'generate']);
        Route::post('employes/{employe}/documents/{type}', [DocumentController::class, 'generate']);
    });

    // Documents CRUD (tous les utilisateurs authentifiés)
    Route::middleware('role:Admin,RH,Manager,Employe')->group(function () {
        Route::get('documents', [DocumentController::class, 'index']);
        Route::post('documents', [DocumentController::class, 'store']);
        Route::get('documents/{document}', [DocumentController::class, 'show']);
        Route::put('documents/{document}', [DocumentController::class, 'update']);
        Route::delete('documents/{document}', [DocumentController::class, 'destroy']);
    });

    // Reconnaissance (peer-to-peer)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('reconnaissances', [ReconnaissanceController::class, 'index']);
        Route::post('reconnaissances', [ReconnaissanceController::class, 'store']);
        Route::delete('reconnaissances/{reconnaissance}', [ReconnaissanceController::class, 'destroy']);
        Route::get('reconnaissances/badges', [ReconnaissanceController::class, 'badges']);
    });

    // Skills
    Route::middleware('role:Admin,RH')->group(function () {
        Route::get('skills', [SkillController::class, 'index']);
        Route::post('skills', [SkillController::class, 'store']);
        Route::put('skills/{skill}', [SkillController::class, 'update']);
        Route::delete('skills/{skill}', [SkillController::class, 'destroy']);
        Route::get('skills/categories', [SkillController::class, 'categories']);
        Route::post('skills/attach', [SkillController::class, 'attach']);
        Route::post('skills/detach', [SkillController::class, 'detach']);
    });

    // Pulse Surveys
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('pulse-surveys/actifs', [PulseSurveyController::class, 'actifs']);
        Route::post('pulse-surveys/{pulseSurvey}/respond', [PulseSurveyController::class, 'respond']);
    });
    Route::middleware('role:Admin,RH')->group(function () {
        Route::get('pulse-surveys', [PulseSurveyController::class, 'index']);
        Route::post('pulse-surveys', [PulseSurveyController::class, 'store']);
        Route::get('pulse-surveys/{pulseSurvey}', [PulseSurveyController::class, 'show']);
        Route::put('pulse-surveys/{pulseSurvey}', [PulseSurveyController::class, 'update']);
        Route::delete('pulse-surveys/{pulseSurvey}', [PulseSurveyController::class, 'destroy']);
        Route::get('pulse-surveys/{pulseSurvey}/results', [PulseSurveyController::class, 'results']);
    });

    // Feedback continu (Admin, RH, Manager seulement)
    Route::middleware(['auth:sanctum', 'role:Admin,RH,Manager'])->group(function () {
        Route::get('feedbacks', [FeedbackController::class, 'index']);
        Route::post('feedbacks', [FeedbackController::class, 'store']);
        Route::delete('feedbacks/{feedback}', [FeedbackController::class, 'destroy']);
        Route::get('feedbacks/stats', [FeedbackController::class, 'stats']);
        Route::get('employes/{employe}/feedbacks', [FeedbackController::class, 'employeStats']);
    });

    // Admin - Gestion utilisateurs
    Route::middleware('role:Admin')->prefix('admin')->group(function () {
        Route::get('users', [AdminUserController::class, 'index']);
        Route::post('users', [AdminUserController::class, 'store']);
        Route::put('users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus']);
        Route::post('users/{user}/reset-password', [AdminUserController::class, 'resetPassword']);
        Route::delete('users/{user}', [AdminUserController::class, 'destroy']);
    });

    // Sécurité - Admin, RH seulement
    Route::middleware('role:Admin,RH')->prefix('security')->group(function () {
        Route::get('login-history', [SecurityController::class, 'loginHistory']);
        Route::get('active-sessions', [SecurityController::class, 'activeSessions']);
        Route::delete('sessions/{session}', [SecurityController::class, 'revokeSession']);
        Route::post('password-policy', [SecurityController::class, 'updatePasswordPolicy']);
    });
});
