<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Batches\GnreBatchController;
use App\Http\Controllers\CompanyContextController;
use App\Http\Controllers\Documents\ImportedDocumentController;
use App\Livewire\BatchesPage;
use App\Livewire\CompaniesPage;
use App\Livewire\DashboardPage;
use App\Livewire\GnreEditorPage;
use App\Livewire\GnresPage;
use App\Livewire\ImportedDocumentsPage;
use App\Livewire\RulesPage;
use App\Livewire\UsersPage;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
});

Route::middleware(['auth', 'company.context'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::post('/company/switch', [CompanyContextController::class, 'switch'])->name('company.switch');

    Route::get('/dashboard', DashboardPage::class)->name('dashboard');
    Route::get('/documentos', ImportedDocumentsPage::class)->name('documents.index');
    Route::get('/documentos/{document}/xml', [ImportedDocumentController::class, 'showXml'])->name('documents.xml');
    Route::get('/gnres', GnresPage::class)->name('gnres.index');
    Route::get('/gnres/editor/{draftId?}', GnreEditorPage::class)->name('gnres.editor');
    Route::get('/lotes', BatchesPage::class)->name('batches.index');
    Route::get('/lotes/{batch}/download', [GnreBatchController::class, 'download'])->name('batches.download');

    Route::middleware('company.role:admin')->group(function (): void {
        Route::get('/empresas', CompaniesPage::class)->name('companies.index');
        Route::get('/usuarios', UsersPage::class)->name('users.index');
        Route::get('/regras', RulesPage::class)->name('rules.index');
    });
});
