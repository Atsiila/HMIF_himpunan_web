<?php

use App\Http\Controllers\Member\MemberAspirationController;
use App\Http\Controllers\Member\MemberEventController;
use App\Http\Controllers\Member\MemberHomeController;
use App\Http\Controllers\Member\MemberMeetingController;
use App\Http\Controllers\Member\MemberTaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Member area (self-service)
|--------------------------------------------------------------------------
| Available to every authenticated account, scoped to the person themselves.
*/

Route::middleware(['auth', 'active'])->prefix('member')->name('member.')->group(function () {
    Route::get('/', [MemberHomeController::class, 'index'])->name('dashboard');
    Route::get('/organisasi-saya', [MemberHomeController::class, 'organization'])->name('organization');
    Route::get('/pengumuman', [MemberHomeController::class, 'announcements'])->name('announcements');
    Route::patch('/pengumuman/{announcement}/baca', [MemberHomeController::class, 'markRead'])->name('announcements.read');

    Route::get('/kegiatan', [MemberEventController::class, 'index'])->name('events');
    Route::get('/kegiatan/{event:slug}', [MemberEventController::class, 'show'])->name('events.show');
    Route::post('/kegiatan/{event:slug}/daftar', [MemberEventController::class, 'register'])->name('events.register');
    Route::delete('/kegiatan/{event:slug}/batal', [MemberEventController::class, 'cancelRegistration'])->name('events.cancel');

    Route::get('/tugas', [MemberTaskController::class, 'index'])->name('tasks');
    Route::patch('/tugas/{task}/status', [MemberTaskController::class, 'updateStatus'])->name('tasks.status');

    Route::get('/rapat', [MemberMeetingController::class, 'index'])->name('meetings');
    Route::patch('/rapat/{meeting}/konfirmasi', [MemberMeetingController::class, 'confirm'])->name('meetings.confirm');

    Route::get('/aspirasi', [MemberAspirationController::class, 'index'])->name('aspirations');
    Route::post('/aspirasi', [MemberAspirationController::class, 'store'])->name('aspirations.store');
    Route::get('/aspirasi/{aspiration}', [MemberAspirationController::class, 'show'])->name('aspirations.show');

    Route::get('/iuran', [MemberAspirationController::class, 'dues'])->name('dues');
});
