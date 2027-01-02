<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatAttachmentController;
use App\Http\Controllers\CopilotAttachmentController;
use App\Http\Controllers\CopilotCancelController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\NotificationBadgeController;
use App\Http\Controllers\PasswordResetController;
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
Route::post('/c/{token}/attachments', [ChatAttachmentController::class, 'uploadForClient'])
    ->middleware('throttle:60,1')
    ->name('client.attachments.upload');
Route::get('/c/{token}/messages/{message}/attachment', [ChatAttachmentController::class, 'downloadForClient'])
    ->name('client.attachments.download');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');

    // Lupa & Atur Ulang Kata Sandi (tautan reset sekali pakai via email)
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', Overview::class)->name('dashboard');
    Route::get('/notifications/counts', NotificationBadgeController::class)
        ->middleware('throttle:120,1')
        ->name('notifications.counts');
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
    Route::post('/chat/projects/{project}/attachments', [ChatAttachmentController::class, 'uploadForFreelancer'])
        ->middleware('throttle:60,1')
        ->name('chat.attachments.upload');
    Route::get('/chat/messages/{message}/attachment', [ChatAttachmentController::class, 'downloadForFreelancer'])
        ->name('chat.attachments.download');
    Route::get('/assistant', CopilotAssistant::class)->name('assistant.index');
    Route::post('/assistant/attachments', [CopilotAttachmentController::class, 'upload'])
        ->middleware('throttle:60,1')
        ->name('assistant.attachments.upload');
    Route::post('/assistant/cancel', CopilotCancelController::class)
        ->middleware('throttle:60,1')
        ->name('assistant.cancel');
    Route::get('/assistant/messages/{message}/attachment', [CopilotAttachmentController::class, 'download'])
        ->name('assistant.attachments.download');
});
