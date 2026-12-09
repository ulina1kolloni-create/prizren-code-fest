<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminAssistantController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminInsightsController;
use App\Http\Controllers\AdminManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CaseManagementController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\LegalChatController;
use App\Http\Controllers\LegalDocumentAnalysisController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PagesController;
use App\Http\Controllers\ProfileImprovementController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DirectoryController::class, 'home'])->name('home');
Route::get('/specializations', [PagesController::class, 'specializations'])->name('specializations');
Route::get('/about', [PagesController::class, 'about'])->name('about');
Route::get('/how-it-works', fn () => redirect()->to(route('about').'#how-it-works'))->name('how-it-works');
Route::get('/contact', [PagesController::class, 'contact'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:3,1')->name('contact.store');
Route::post('/language', [LocaleController::class, 'switch'])->name('language.switch');
Route::post('/ai-assistant/message', [LegalChatController::class, 'message'])->middleware('throttle:20,1')->name('ai-assistant.message');
Route::post('/ai-assistant/reset', [LegalChatController::class, 'reset'])->middleware('throttle:20,1')->name('ai-assistant.reset');

Route::middleware('guest')->group(function () {
    Route::get('/admin/sign-in', [AuthController::class, 'adminLoginForm'])->name('admin.login');
    Route::get('/register/{role?}', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
    Route::get('/login/{role?}', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active.account'])->group(function () {
    Route::get('/lawyers', [DirectoryController::class, 'index'])->name('lawyers.index');
    Route::get('/lawyers/{lawyer:slug}', [DirectoryController::class, 'show'])->name('lawyers.show');
    Route::get('/questionnaire', [PagesController::class, 'questionnaire'])->name('questionnaire');
    Route::post('/questionnaire', [PagesController::class, 'questionnaireResults'])->name('questionnaire.results');
    Route::get('/lawyer/cases', [CaseManagementController::class, 'index'])->name('lawyer.cases.index');
    Route::get('/lawyer/cases/{consultationRequest}', [CaseManagementController::class, 'show'])->whereNumber('consultationRequest')->name('lawyer.cases.show');
    Route::post('/lawyer/cases/{consultationRequest}/summary', [CaseManagementController::class, 'generateSummary'])->whereNumber('consultationRequest')->middleware('throttle:10,1')->name('lawyer.cases.summary');
    Route::post('/lawyer/cases/{consultationRequest}/summary/save', [CaseManagementController::class, 'saveSummary'])->whereNumber('consultationRequest')->name('lawyer.cases.summary.save');
    Route::post('/lawyer/cases/{consultationRequest}/chat', [CaseManagementController::class, 'chat'])->whereNumber('consultationRequest')->middleware('throttle:20,1')->name('lawyer.cases.chat');
    Route::post('/lawyer/cases/{consultationRequest}/tasks', [CaseManagementController::class, 'approveTasks'])->whereNumber('consultationRequest')->name('lawyer.cases.tasks.approve');
    Route::patch('/lawyer/cases/{consultationRequest}/tasks/{task}/complete', [CaseManagementController::class, 'completeTask'])->whereNumber('consultationRequest')->whereNumber('task')->name('lawyer.cases.tasks.complete');
    Route::get('/document-analyzer', [LegalDocumentAnalysisController::class, 'index'])->name('document-analyzer');
    Route::post('/document-analyzer', [LegalDocumentAnalysisController::class, 'analyze'])->middleware('throttle:3,1')->name('document-analyzer.analyze');
    Route::post('/document-analyzer/{analysis}/translate', [LegalDocumentAnalysisController::class, 'translate'])->whereNumber('analysis')->middleware('throttle:3,1')->name('document-analyzer.translate');
    Route::delete('/document-analyzer/{analysis}', [LegalDocumentAnalysisController::class, 'destroy'])->whereNumber('analysis')->name('document-analyzer.destroy');
    Route::get('/lawyers/{lawyer:slug}/consultation', [AccountController::class, 'consultationForm'])->name('consultations.create');
    Route::post('/lawyers/{lawyer:slug}/consultation', [AccountController::class, 'storeConsultation'])->name('consultations.store');
    Route::get('/lawyers/{lawyer:slug}/save', [AccountController::class, 'saveConfirmation'])->name('lawyers.save.confirm');
    Route::post('/lawyers/{lawyer:slug}/save', [AccountController::class, 'saveLawyer'])->name('lawyers.save');
    Route::get('/saved-lawyers', [AccountController::class, 'savedLawyers'])->name('lawyers.saved');
    Route::get('/saved-lawyers/compare', [AccountController::class, 'compareSavedLawyers'])->name('lawyers.compare');
    Route::get('/dashboard', [AccountController::class, 'clientDashboard'])->name('client.dashboard');
    Route::get('/lawyer/dashboard', [AccountController::class, 'dashboard'])->name('lawyer.dashboard');
    Route::get('/lawyer/profile/edit', [AccountController::class, 'editProfile'])->name('lawyer.profile.edit');
    Route::put('/lawyer/profile', [AccountController::class, 'updateProfile'])->name('lawyer.profile.update');
    Route::post('/lawyer/profile-assistant/analyze', [ProfileImprovementController::class, 'analyze'])->middleware('throttle:5,1')->name('lawyer.profile-assistant.analyze');
    Route::post('/lawyer/profile-assistant/write', [ProfileImprovementController::class, 'write'])->middleware('throttle:10,1')->name('lawyer.profile-assistant.write');
    Route::patch('/lawyer/profile-assistant/save', [ProfileImprovementController::class, 'save'])->name('lawyer.profile-assistant.save');
    Route::get('/lawyer/appointments', [AccountController::class, 'appointments'])->name('lawyer.appointments');
    Route::patch('/lawyer/appointments/{consultationRequest}/status', [AccountController::class, 'updateConsultationStatus'])->name('lawyer.appointments.status');
    Route::get('/lawyer/clients', [AccountController::class, 'clients'])->name('lawyer.clients');
    Route::get('/lawyer/messages', [AccountController::class, 'messages'])->name('lawyer.messages');
    Route::get('/lawyer/reviews', [AccountController::class, 'reviews'])->name('lawyer.reviews');
    Route::get('/lawyer/settings', [AccountController::class, 'settings'])->name('lawyer.settings');
    Route::put('/lawyer/settings', [AccountController::class, 'updateSettings'])->name('lawyer.settings.update');
    Route::get('/messages', [AccountController::class, 'clientMessages'])->name('client.messages');
    Route::get('/consultation-requests/{consultationRequest}/messages', [AccountController::class, 'conversation'])->name('consultations.messages');
    Route::post('/consultation-requests/{consultationRequest}/messages', [AccountController::class, 'sendMessage'])->middleware('throttle:30,1')->name('consultations.messages.store');
    Route::post('/consultation-requests/{consultationRequest}/review', [AccountController::class, 'storeReview'])->name('consultations.review.store');
});

Route::middleware(['auth', 'administrator'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::post('/assistant/ask', [AdminAssistantController::class, 'ask'])->middleware('throttle:20,1')->name('assistant.ask');
    Route::post('/assistant/confirm', [AdminAssistantController::class, 'confirm'])->middleware('throttle:10,1')->name('assistant.confirm');
    Route::post('/assistant/discard', [AdminAssistantController::class, 'discard'])->middleware('throttle:20,1')->name('assistant.discard');
    Route::get('/insights', [AdminInsightsController::class, 'insights'])->middleware('throttle:10,1')->name('insights');
    Route::post('/insights/chat', [AdminInsightsController::class, 'chat'])->middleware('throttle:12,1')->name('insights.chat');
    Route::get('/reports/insights.csv', [AdminInsightsController::class, 'export'])->name('reports.insights');
    Route::get('/lawyers', [AdminDashboardController::class, 'lawyers'])->name('lawyers.index');
    Route::get('/clients', [AdminDashboardController::class, 'clients'])->name('clients.index');
    Route::get('/appointments', [AdminDashboardController::class, 'appointments'])->name('appointments.index');
    Route::get('/verifications', [AdminDashboardController::class, 'verifications'])->name('verifications.index');
    Route::get('/specializations', [AdminDashboardController::class, 'specializations'])->name('specializations.index');
    Route::get('/administrators', [AdminDashboardController::class, 'administrators'])->name('administrators.index');
    Route::get('/activity', [AdminDashboardController::class, 'activity'])->name('activity.index');
    Route::get('/notifications', [AdminDashboardController::class, 'notifications'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [AdminDashboardController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [AdminDashboardController::class, 'markAllNotificationsRead'])->name('notifications.read-all');
    Route::get('/reports/export/{type}', [AdminDashboardController::class, 'export'])->name('reports.export');
    Route::get('/lawyers/{lawyer}/credentials/{document}', [AdminManagementController::class, 'credential'])->name('lawyers.credential');
    Route::post('/lawyers/{lawyer}/credentials', [AdminManagementController::class, 'storeCredential'])->name('lawyers.credentials.store');

    Route::post('/lawyers', [AdminManagementController::class, 'storeLawyer'])->name('lawyers.store');
    Route::put('/lawyers/{lawyer}', [AdminManagementController::class, 'updateLawyer'])->name('lawyers.update');
    Route::delete('/lawyers/{lawyer}', [AdminManagementController::class, 'deleteLawyer'])->name('lawyers.destroy');
    Route::patch('/lawyers/{lawyer}/verification', [AdminManagementController::class, 'verifyLawyer'])->name('lawyers.verification');
    Route::post('/clients', [AdminManagementController::class, 'storeClient'])->name('clients.store');
    Route::put('/clients/{user}', [AdminManagementController::class, 'updateClient'])->name('clients.update');
    Route::delete('/clients/{user}', [AdminManagementController::class, 'deleteClient'])->name('clients.destroy');
    Route::patch('/appointments/{consultationRequest}', [AdminManagementController::class, 'updateAppointment'])->name('appointments.update');
    Route::delete('/appointments/{consultationRequest}', [AdminManagementController::class, 'deleteAppointment'])->name('appointments.destroy');
    Route::post('/specializations', [AdminManagementController::class, 'storeSpecialization'])->name('specializations.store');
    Route::put('/specializations/{specialization}', [AdminManagementController::class, 'updateSpecialization'])->name('specializations.update');
    Route::delete('/specializations/{specialization}', [AdminManagementController::class, 'deleteSpecialization'])->name('specializations.destroy');
    Route::post('/administrators', [AdminManagementController::class, 'storeAdministrator'])->name('administrators.store');
    Route::put('/administrators/{user}', [AdminManagementController::class, 'updateAdministrator'])->name('administrators.update');
    Route::patch('/administrators/{user}/status', [AdminManagementController::class, 'toggleAdministrator'])->name('administrators.status');
});
