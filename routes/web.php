<?php

use Illuminate\Support\Facades\Route;
use Pilot\Events\Http\PreviewController;
use Pilot\Events\Livewire\Calendar;

Route::middleware(['web', 'auth', 'permission:view content'])->prefix('admin/events')->name('admin.events.')->group(function () {
    Route::get('/', Calendar::class)->name('index');
    Route::get('/preview/{space}', PreviewController::class)->name('preview');
});
