<?php

use App\Http\Controllers\AssetFileController;
use App\Http\Controllers\StudioPlaceholderController;
use App\Livewire\Auth\AcceptInvitation;
use App\Livewire\Workspace\AssetDetail;
use App\Livewire\Workspace\AssetLibrary;
use App\Livewire\Workspace\BrandKitsIndex;
use App\Livewire\Workspace\Dashboard;
use App\Livewire\Workspace\InvitationsIndex;
use App\Livewire\Workspace\ProjectsIndex;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['guest', 'throttle:10,1'])->group(function (): void {
    Route::livewire('invite/{token}', AcceptInvitation::class)->name('invitations.accept');
});

Route::middleware(['auth', 'verified', 'active'])->group(function (): void {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');
    Route::livewire('creations', AssetLibrary::class)->name('creations.index');
    Route::livewire('creations/{asset}', AssetDetail::class)->name('creations.show');

    Route::get('creations/{asset}/download/{version?}', [AssetFileController::class, 'download'])
        ->name('assets.download');
    Route::get('creations/{asset}/preview/{version?}', [AssetFileController::class, 'preview'])
        ->name('assets.preview');

    Route::livewire('projects', ProjectsIndex::class)->name('projects.index');
    Route::livewire('brand-kits', BrandKitsIndex::class)->name('brand-kits.index');
    Route::livewire('invitations', InvitationsIndex::class)->name('invitations.index');

    Route::get('studios/{studio}', [StudioPlaceholderController::class, 'show'])
        ->middleware('feature')
        ->name('studios.show');
});

require __DIR__.'/settings.php';
