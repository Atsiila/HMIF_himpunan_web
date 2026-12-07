<?php

use App\Http\Controllers\Public\AchievementController;
use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\DepartmentController;
use App\Http\Controllers\Public\EventController;
use App\Http\Controllers\Public\GalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\OrganizationController;
use App\Http\Controllers\Public\ProfileController as PublicProfileController;
use App\Http\Controllers\Public\ProgramController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website (no authentication)
|--------------------------------------------------------------------------
| Only published data reaches these routes; internal records stay private.
*/

Route::name('public.')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');

    Route::get('profil', [PublicProfileController::class, 'index'])->name('profile');

    Route::get('struktur-organisasi', [OrganizationController::class, 'structure'])->name('structure');
    Route::get('arsip-kepengurusan', [OrganizationController::class, 'archive'])->name('archive');

    Route::get('departemen', [DepartmentController::class, 'index'])->name('departments');
    Route::get('departemen/{department:slug}', [DepartmentController::class, 'show'])->name('departments.show');

    Route::get('program-kerja', [ProgramController::class, 'index'])->name('programs');
    Route::get('program-kerja/{program:slug}', [ProgramController::class, 'show'])->name('programs.show');

    Route::get('kegiatan', [EventController::class, 'index'])->name('events');
    Route::get('kegiatan/{event:slug}', [EventController::class, 'show'])->name('events.show');
    Route::post('kegiatan/{event:slug}/daftar', [EventController::class, 'register'])
        ->middleware('throttle:20,1')
        ->name('events.register');

    Route::get('berita', [ArticleController::class, 'index'])->name('articles');
    Route::get('berita/{article:slug}', [ArticleController::class, 'show'])->name('articles.show');

    Route::get('galeri', [GalleryController::class, 'index'])->name('gallery');
    Route::get('galeri/{album:slug}', [GalleryController::class, 'show'])->name('gallery.show');

    Route::get('prestasi', [AchievementController::class, 'index'])->name('achievements');

    Route::get('kontak', [ContactController::class, 'index'])->name('contact');
    Route::post('kontak', [ContactController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('contact.store');

    Route::get('aspirasi', [ContactController::class, 'aspirationForm'])->name('aspiration');
    Route::post('aspirasi', [ContactController::class, 'aspirationStore'])
        ->middleware('throttle:5,1')
        ->name('aspiration.store');
});
