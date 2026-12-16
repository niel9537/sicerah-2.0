<?php

use App\Http\Controllers\RadPgbpsdlController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('dashboard/rad-pgbpsdl')->name('rad.')->controller(RadPgbpsdlController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/template', 'template')->name('template');
    Route::get('/ekspor', 'export')->name('export');
    Route::post('/impor/pratinjau', 'preview')->block(10, 10)->name('preview');
    Route::post('/impor/simpan', 'commit')->block(10, 10)->name('commit');
    Route::post('/', 'store')->name('store');
    Route::get('/{indicator}', 'show')->whereNumber('indicator')->name('show');
    Route::post('/{indicator}/bukti', 'uploadEvidence')->whereNumber('indicator')->name('evidence.upload');
    Route::get('/{indicator}/bukti/{evidence}', 'downloadEvidence')->whereNumber('indicator')->whereNumber('evidence')->name('evidence.download');
    Route::put('/{indicator}', 'update')->whereNumber('indicator')->name('update');
    Route::delete('/{indicator}', 'destroy')->whereNumber('indicator')->name('destroy');
});
