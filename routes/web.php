<?php

use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::view('dashboard', 'dashboard')->name('dashboard');

        Route::livewire('users', 'pages::ethicsguard.users')
            ->middleware('permission:users.manage')
            ->name('ethicsguard.users');

        Route::livewire('consents', 'pages::ethicsguard.consents')
            ->middleware('permission:consents.manage_own')
            ->name('ethicsguard.consents');

        Route::livewire('data-governance', 'pages::ethicsguard.data-governance')
            ->middleware('permission:data_governance.view')
            ->name('ethicsguard.data-governance');

        Route::livewire('ai-fairness', 'pages::ethicsguard.ai-fairness')
            ->middleware('permission:ai_fairness.view')
            ->name('ethicsguard.ai-fairness');

        Route::livewire('intellectual-property', 'pages::ethicsguard.intellectual-property')
            ->middleware('permission:ip.view')
            ->name('ethicsguard.ip');

        Route::livewire('incidents', 'pages::ethicsguard.incidents')
            ->middleware('permission:incidents.submit')
            ->name('ethicsguard.incidents');

        Route::livewire('reports', 'pages::ethicsguard.reports')
            ->middleware('permission:reports.view')
            ->name('ethicsguard.reports');
    });

require __DIR__.'/settings.php';
