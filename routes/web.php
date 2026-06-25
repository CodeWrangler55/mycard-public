<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EncounterController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\LocationLookupController;
use App\Http\Controllers\PublicLandingController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
});

Route::middleware('admin')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::post('/show-qr', [DashboardController::class, 'createQrEncounter'])->name('dashboard.qr');
    Route::get('/encounters/{encounterId}/presence', [DashboardController::class, 'presence'])->name('encounters.presence');
    Route::get('/location/lookup', LocationLookupController::class)->name('location.lookup');
    Route::post('/encounters/card', [EncounterController::class, 'storeCard'])->name('encounters.card');
    Route::post('/encounters/manual', [EncounterController::class, 'storeManual'])->name('encounters.manual');
    Route::post('/encounters/{encounterId}/follow-up/{channel}', [EncounterController::class, 'handoff'])->name('encounters.followup');
    Route::post('/encounters/{encounterId}/mark-sent', [EncounterController::class, 'markSent'])->name('encounters.mark-sent');
    Route::get('/review-cards', [ReviewController::class, 'index'])->name('review.index');
    Route::get('/review-cards/{encounterId}', [ReviewController::class, 'show'])->name('review.show');
    Route::get('/review-cards/{encounterId}/card-image', [ReviewController::class, 'image'])->name('review.image');
    Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
});

Route::get('/j/{token}', [PublicLandingController::class, 'show'])->name('public.show');
Route::get('/j/{token}/contact.json', [PublicLandingController::class, 'contact'])->name('public.contact');
