<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InvoiceController;
use App\Livewire\Agent\CopilotAssistant;
use App\Livewire\Approvals\ApprovalCenter;
use App\Livewire\Chat\ClientChatPortal;
use App\Livewire\Chat\ProjectChatWorkspace;
use App\Livewire\Dashboard\Overview;
use App\Livewire\Profile\RateCardSettings;
use App\Livewire\Projects\ProjectIndex;
use App\Livewire\Projects\ProjectIntake;
use App\Livewire\Projects\ProjectShow;
use App\Livewire\Projects\ScopeCreepRadar;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Portal Klien E2EE (dilindungi 1x OTP Gmail + Trusted Device Cookie)
Route::get('/c/{token}', ClientChatPortal::class)->name('client.portal');
Route::get('/c/{token}/invoices/{action}/download', [InvoiceController::class, 'downloadForClient'])
    ->name('client.invoices.download');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', Overview::class)->name('dashboard');
    Route::get('/settings/rate-card', RateCardSettings::class)->name('settings.rate-card');

    // Fase 2: CRUD proyek, intake, dan Smart Brief Audit
    Route::get('/projects', ProjectIndex::class)->name('projects.index');
    Route::get('/projects/intake', ProjectIntake::class)->name('projects.intake');
    Route::get('/projects/{project}', ProjectShow::class)->name('projects.show');

    // Fase 3: Scope Creep Radar + Real Tool Calling + Live Agent Trace
    Route::get('/projects/{project}/radar', ScopeCreepRadar::class)->name('projects.radar');

    // Fase 4: Approval Center (HITL) + DomPDF Invoice + Laravel Mail
    Route::get('/approvals', ApprovalCenter::class)->name('approvals.index');
    Route::get('/approvals/{action}/preview-pdf', [InvoiceController::class, 'preview'])->name('approvals.preview-pdf');
    Route::get('/approvals/{action}/download-pdf', [InvoiceController::class, 'download'])->name('approvals.download-pdf');

    // Chat Klien E2EE & Asisten AI SONEX Interaktif
    Route::get('/chat', ProjectChatWorkspace::class)->name('chat.index');
    Route::get('/assistant', CopilotAssistant::class)->name('assistant.index');
});
