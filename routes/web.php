<?php

use App\Livewire\Onboarding\CreateCompany;
use App\Livewire\Projects\Index;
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
});

require __DIR__.'/settings.php';
