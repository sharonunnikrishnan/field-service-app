<?php

use App\Enums\SystemPermission;
use App\Http\Controllers\PrivateDocumentController;
use App\Livewire\Companies\Settings as CompanySettings;
use App\Livewire\Memberships\Index as MembershipsIndex;
use App\Livewire\Onboarding\CreateCompany;
use App\Livewire\Projects\Index;
use App\Livewire\Roles\Index as RolesIndex;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::view('/', 'welcome')->name('home');

/*
|--------------------------------------------------------------------------
| Authenticated & Verified Non-Tenant Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::livewire('onboarding/company', CreateCompany::class)->name('company.onboarding');

    // Reference implementation module
    Route::livewire('projects', Index::class)->name('projects');
});

/*
|--------------------------------------------------------------------------
| Tenant-Aware Application Routes (Active Company Context Required)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'company.context'])->group(function (): void {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::livewire('company/settings', CompanySettings::class)
        ->middleware('can:'.SystemPermission::CompanySettings->value)
        ->name('company.settings');
    Route::livewire('roles', RolesIndex::class)
        ->middleware('can:'.SystemPermission::RolesManage->value)
        ->name('roles.index');
    Route::livewire('members', MembershipsIndex::class)
        ->middleware('can:'.SystemPermission::RolesManage->value)
        ->name('members.index');
    Route::get('documents/{path}', PrivateDocumentController::class)
        ->where('path', '.*')
        ->name('tenant.documents.show');
});

require __DIR__.'/settings.php';
