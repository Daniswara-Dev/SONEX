<?php

use App\Http\Controllers\AuthController;
use App\Livewire\Dashboard\Overview;
use App\Livewire\Profile\RateCardSettings;
use App\Livewire\Projects\ScopeCreepRadar;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', Overview::class)->name('dashboard');
    Route::get('/settings/rate-card', RateCardSettings::class)->name('settings.rate-card');

    // Placeholder navigasi yang akan diimplementasikan pada Fase 2 & Fase 4
    Route::get('/projects', fn () => view('phase-placeholder', [
        'phaseLabel' => 'Dijadwalkan pada Fase 2',
        'pageTitle' => 'Manajemen Proyek & Brief',
        'description' => 'Daftar proyek, pengelolaan baseline scope items, dan pelacakan revisi akan diaktifkan pada Fase 2.',
    ]))->name('projects.index');

    Route::get('/projects/intake', fn () => view('phase-placeholder', [
        'phaseLabel' => 'Dijadwalkan pada Fase 2',
        'pageTitle' => 'Smart Project Intake & Red-Flag Auditor',
        'description' => 'Paste chat kesepakatan awal atau unggah PDF kontrak untuk diekstrak dan diaudit secara otomatis menggunakan Gemini 2.5 Flash pada Fase 2.',
    ]))->name('projects.intake');

    Route::get('/projects/{project}/radar', ScopeCreepRadar::class)->name('projects.radar');

    Route::get('/approvals', fn () => view('phase-placeholder', [
        'phaseLabel' => 'Dijadwalkan pada Fase 4',
        'pageTitle' => 'Approval Center (Human-in-the-Loop)',
        'description' => 'Antrean eksekusi PENDING_APPROVAL, editor gaya bahasa email, preview PDF Invoice DomPDF, dan eksekusi pengiriman email akan diaktifkan pada Fase 4.',
    ]))->name('approvals.index');
});
