<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CalendarFeedController;
use App\Http\Controllers\CandidateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\FairnessController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InterviewController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\CandidatePortalController;
use App\Http\Controllers\Public\CareerController;
use App\Http\Controllers\Public\PortalController;
use App\Http\Controllers\Public\ShareController;
use App\Http\Controllers\ScorecardController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SkillController;
use App\Http\Controllers\TalentListController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/langue/{locale}', [HomeController::class, 'locale'])->name('locale.switch');

// Authentification
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/connexion', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
    Route::get('/inscription', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/inscription', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
});
Route::post('/deconnexion', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Site carrière public (l'entreprise vient de l'adresse)
Route::prefix('c/{slug}')->middleware('public.tenant')->group(function () {
    Route::get('/', [CareerController::class, 'index'])->name('career.index');
    Route::get('/offres/{offerSlug}', [CareerController::class, 'show'])->name('career.show');
    Route::post('/offres/{offerSlug}/postuler', [CareerController::class, 'apply'])->middleware('throttle:apply')->name('career.apply');
    Route::get('/flux.json', [CareerController::class, 'feedJson'])->name('career.feed.json');
    Route::get('/flux.xml', [CareerController::class, 'feedXml'])->name('career.feed.xml');
    Route::get('/sitemap.xml', [CareerController::class, 'sitemap'])->name('career.sitemap');
    Route::get('/logo', [CareerController::class, 'logo'])->name('career.logo');
});

// Portail candidat : sans compte, par lien de suivi
Route::prefix('suivi/{token}')->middleware('portal')->group(function () {
    Route::get('/', [PortalController::class, 'show'])->name('portal.show');
    Route::post('/creneau', [PortalController::class, 'chooseSlot'])->name('portal.slot');
    Route::get('/entretien.ics', [PortalController::class, 'ics'])->name('portal.ics');
    Route::get('/test/{attemptId}', [PortalController::class, 'test'])->name('portal.test');
    Route::post('/test/{attemptId}/demarrer', [PortalController::class, 'startTest'])->name('portal.test.start');
    Route::post('/test/{attemptId}/envoyer', [PortalController::class, 'submitTest'])->name('portal.test.submit');
    Route::post('/offre/signer', [PortalController::class, 'signOffer'])->name('portal.sign');
    Route::post('/retirer', [PortalController::class, 'withdraw'])->name('portal.withdraw');
    Route::post('/message', [PortalController::class, 'message'])->name('portal.message');
    Route::put('/profil', [PortalController::class, 'profile'])->name('portal.profile');
    Route::get('/donnees', [PortalController::class, 'exportData'])->name('portal.export');
    Route::post('/supprimer', [PortalController::class, 'erase'])->name('portal.erase');
});
Route::get('/mes-candidatures/{token}', [CandidatePortalController::class, 'show'])->middleware('candidate.portal')->name('candidate.portal');
Route::get('/partage/{token}', [ShareController::class, 'show'])->name('share.show');
Route::post('/partage/{token}', [ShareController::class, 'answer'])->name('share.answer');
Route::get('/agenda/{token}.ics', [CalendarFeedController::class, 'feed'])->where('token', '[A-Za-z0-9]+')->name('calendar.feed');

// Console du service
Route::middleware(['auth', 'role:service_admin'])->prefix('console')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.index');
    Route::post('/{id}/plan', [AdminController::class, 'plan'])->name('admin.plan');
    Route::post('/{id}/statut', [AdminController::class, 'status'])->name('admin.status');
    Route::post('/{id}/support', [AdminController::class, 'support'])->name('admin.support');
    Route::post('/support/quitter', [AdminController::class, 'supportExit'])->name('admin.support.exit');
    Route::get('/factures', [AdminController::class, 'invoices'])->name('admin.invoices');
    Route::post('/factures/{id}/payee', [AdminController::class, 'markPaid'])->name('admin.invoices.paid');
});

// Espace recruteur
Route::middleware(['auth', 'tenant', 'role:company_admin,recruiter,manager,agency'])->group(function () {
    Route::get('/tableau-de-bord', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/mon-profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/mon-profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/mon-profil/jeton', [ProfileController::class, 'token'])->name('profile.token');

    // Offres
    Route::get('/offres', [OfferController::class, 'index'])->name('offers.index');
    Route::get('/offres/nouvelle', [OfferController::class, 'create'])->name('offers.create');
    Route::post('/offres', [OfferController::class, 'store'])->name('offers.store');
    Route::get('/offres/{id}', [OfferController::class, 'show'])->whereNumber('id')->name('offers.show');
    Route::get('/offres/{id}/modifier', [OfferController::class, 'edit'])->name('offers.edit');
    Route::put('/offres/{id}', [OfferController::class, 'update'])->name('offers.update');
    Route::post('/offres/{id}/statut', [OfferController::class, 'status'])->name('offers.status');

    // Candidatures (lecture et évaluation)
    Route::get('/offres/{offerId}/candidatures', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/candidatures/{id}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::post('/candidatures/{applicationId}/evaluation', [EvaluationController::class, 'store'])->name('evaluations.store');
    Route::post('/candidatures/{id}/notes', [ApplicationController::class, 'note'])->name('applications.note');

    Route::get('/fichiers/cv/{id}', [FileController::class, 'cv'])->middleware('signed')->name('files.cv');
    Route::get('/fichiers/note/{id}', [FileController::class, 'note'])->middleware('signed')->name('files.note');

    Route::get('/entretiens', [InterviewController::class, 'index'])->name('interviews.index');

    // Actions de recrutement
    Route::middleware('role:company_admin,recruiter,agency')->group(function () {
        Route::post('/offres/{id}/dupliquer', [OfferController::class, 'duplicate'])->name('offers.duplicate');
        Route::put('/offres/{offerId}/etapes', [SettingsController::class, 'stages'])->name('offers.stages');

        Route::post('/candidatures/actions', [ApplicationController::class, 'bulk'])->name('applications.bulk');
        Route::post('/candidatures/{id}/deplacer', [ApplicationController::class, 'move'])->name('applications.move');
        Route::post('/candidatures/{id}/ecarter', [ApplicationController::class, 'reject'])->name('applications.reject');
        Route::post('/candidatures/{id}/score', [ApplicationController::class, 'adjust'])->name('applications.adjust');
        Route::post('/candidatures/{id}/recalculer', [ApplicationController::class, 'rescore'])->name('applications.rescore');
        Route::post('/candidatures/{id}/message', [ApplicationController::class, 'message'])->name('applications.message');
        Route::post('/candidatures/{id}/proposition', [ApplicationController::class, 'offerLetter'])->name('applications.offer');
        Route::post('/candidatures/{id}/decision', [ApplicationController::class, 'decide'])->name('applications.decide');
        Route::post('/candidatures/{applicationId}/entretien', [InterviewController::class, 'store'])->name('interviews.store');
        Route::post('/entretiens/{id}/reproposer', [InterviewController::class, 'repropose'])->name('interviews.repropose');
        Route::post('/entretiens/{id}/annuler', [InterviewController::class, 'cancel'])->name('interviews.cancel');

        Route::get('/candidats', [CandidateController::class, 'index'])->name('candidates.index');
        Route::get('/candidats/{id}', [CandidateController::class, 'show'])->name('candidates.show');
        Route::put('/candidats/{id}', [CandidateController::class, 'update'])->name('candidates.update');
        Route::get('/candidats/{id}/export', [CandidateController::class, 'export'])->name('candidates.export');
        Route::post('/candidats/{id}/anonymiser', [CandidateController::class, 'anonymize'])->name('candidates.anonymize');
        Route::post('/candidats/{id}/partager', [CandidateController::class, 'share'])->name('candidates.share');
        Route::post('/fusions', [CandidateController::class, 'merge'])->name('candidates.merge');
        Route::post('/fusions/{logId}/annuler', [CandidateController::class, 'unmerge'])->name('candidates.unmerge');

        Route::get('/viviers', [TalentListController::class, 'index'])->name('lists.index');
        Route::post('/viviers', [TalentListController::class, 'store'])->name('lists.store');
        Route::post('/viviers/ajouter', [TalentListController::class, 'add'])->name('lists.add');
        Route::delete('/viviers/{id}', [TalentListController::class, 'destroy'])->name('lists.destroy');
        Route::delete('/viviers/{id}/candidats/{candidateId}', [TalentListController::class, 'remove'])->name('lists.remove');
        Route::post('/viviers/{id}/relance', [TalentListController::class, 'nurture'])->name('lists.nurture');

        Route::get('/tests', [AssessmentController::class, 'index'])->name('tests.index');
        Route::get('/tests/nouveau', [AssessmentController::class, 'create'])->name('tests.create');
        Route::post('/tests', [AssessmentController::class, 'store'])->name('tests.store');
        Route::get('/tests/{id}/modifier', [AssessmentController::class, 'edit'])->name('tests.edit');
        Route::put('/tests/{id}', [AssessmentController::class, 'update'])->name('tests.update');
        Route::post('/tests/tentatives/{attemptId}/note', [AssessmentController::class, 'grade'])->name('tests.grade');

        Route::get('/modeles', [TemplateController::class, 'index'])->name('templates.index');
        Route::post('/modeles', [TemplateController::class, 'store'])->name('templates.store');
        Route::put('/modeles/{id}', [TemplateController::class, 'update'])->name('templates.update');
        Route::delete('/modeles/{id}', [TemplateController::class, 'destroy'])->name('templates.destroy');

        Route::get('/grilles', [ScorecardController::class, 'index'])->name('scorecards.index');
        Route::post('/grilles', [ScorecardController::class, 'store'])->name('scorecards.store');
        Route::put('/grilles/{id}', [ScorecardController::class, 'update'])->name('scorecards.update');
        Route::delete('/grilles/{id}', [ScorecardController::class, 'destroy'])->name('scorecards.destroy');

        Route::get('/equite', [FairnessController::class, 'index'])->name('fairness.index');
    });

    // Cabinets : espaces clients
    Route::get('/espaces', [WorkspaceController::class, 'index'])->name('workspaces.index');
    Route::post('/espaces', [WorkspaceController::class, 'store'])->name('workspaces.store');
    Route::post('/espaces/changer', [WorkspaceController::class, 'switch'])->name('workspaces.switch');

    // Administration de l'entreprise
    Route::middleware('role:company_admin')->group(function () {
        Route::get('/parametres', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/parametres', [SettingsController::class, 'update'])->name('settings.update');
        Route::put('/parametres/etapes', [SettingsController::class, 'stages'])->name('settings.stages');
        Route::post('/parametres/domaine', [SettingsController::class, 'domainCheck'])->name('settings.domain');
        Route::get('/competences', [SkillController::class, 'index'])->name('skills.index');
        Route::post('/competences', [SkillController::class, 'store'])->name('skills.store');
        Route::put('/competences/{id}', [SkillController::class, 'update'])->name('skills.update');
        Route::delete('/competences/{id}', [SkillController::class, 'destroy'])->name('skills.destroy');
        Route::get('/facturation', [BillingController::class, 'index'])->name('billing.index');
        Route::get('/facturation/{id}', [BillingController::class, 'show'])->name('billing.show');
        Route::get('/equipe', [TeamController::class, 'index'])->name('team.index');
        Route::post('/equipe', [TeamController::class, 'store'])->name('team.store');
        Route::put('/equipe/{id}', [TeamController::class, 'update'])->name('team.update');
        Route::delete('/equipe/{id}', [TeamController::class, 'destroy'])->name('team.destroy');
        Route::get('/journal', [AuditController::class, 'index'])->name('audit.index');
    });
});
