<?php

use App\Http\Controllers\AttachmentDownloadController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'throttle:30,1'])->group(function () {
    Route::get('attachments/{attachment}/download', AttachmentDownloadController::class)
        ->name('attachments.download');
});

Route::middleware(['throttle:30,1'])->group(function () {
    Route::get('documents/{document}/download', DocumentDownloadController::class)
        ->name('documents.download');
});

Route::middleware(['throttle:120,1'])->group(function () {
    Route::get('media/{type}/{id}', MediaController::class)
        ->whereIn('type', ['officer', 'post', 'event', 'gallery'])
        ->whereNumber('id')
        ->name('media.show');
});

require __DIR__.'/settings.php';
