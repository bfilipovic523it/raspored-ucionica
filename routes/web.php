<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RasporedController;
use App\Http\Controllers\PrijavaController;
use App\Http\Controllers\GooglePrijavaController;
use App\Http\Controllers\RasporedNastavnikaController;
use App\Http\Controllers\RasporedUcioniceController;
use App\Http\Controllers\RasporediController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\NaCekanjuController;

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return auth()->user()->jeAdmin()
            ? redirect()->route('admin.na-cekanju')
            : redirect()->route('raspored.kalendar');
    })->name('home');

    Route::get('/raspored', [RasporedController::class, 'kalendar'])->name('raspored.kalendar');
    Route::get('/raspored/termini', [RasporedController::class, 'termini'])->name('raspored.termini');
    Route::post('/raspored/termini', [RasporedController::class, 'sacuvaj'])->name('raspored.sacuvaj');
    Route::patch('/raspored/termini/{termin}/status', [RasporedController::class, 'promeniStatus'])->name('raspored.status');

    Route::get('/raspored-ucionice', [RasporedUcioniceController::class, 'index'])->name('raspored.ucionica');
    Route::get('/raspored-ucionice/termini', [RasporedUcioniceController::class, 'termini'])->name('raspored.ucionica.termini');

    Route::get('/raspored-nastavnika', [RasporedNastavnikaController::class, 'index'])->name('raspored.nastavnik');
    Route::get('/raspored-nastavnika/termini', [RasporedNastavnikaController::class, 'termini'])->name('raspored.nastavnik.termini');

    Route::get('/nedeljni-raspored-nastavnika', [RasporedNastavnikaController::class, 'nedelja'])->name('raspored.nastavnik.nedelja');
    Route::get('/nedeljni-raspored-nastavnika/termini', [RasporedNastavnikaController::class, 'terminiNedelje'])->name('raspored.nastavnik.nedelja.termini');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::resource('rasporedi', RasporediController::class)
        ->only(['index', 'create', 'store', 'destroy'])
        ->parameters(['rasporedi' => 'raspored']);

    Route::get('/raspored/termini/{termin}/pojave', [RasporedController::class, 'brojPojava'])->name('raspored.pojave');
    Route::delete('/raspored/termini/{termin}', [RasporedController::class, 'obrisi'])->name('raspored.obrisi');
    Route::put('/raspored/termini/{termin}', [RasporedController::class, 'izmeni'])->name('raspored.izmeni');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('na-cekanju', [NaCekanjuController::class, 'index'])->name('na-cekanju');
        Route::resource('user', AdminUserController::class);
    });
});

Route::get('/login', [PrijavaController::class, 'forma'])->name('login');
Route::get('/auth/google', [GooglePrijavaController::class, 'preusmeri'])->name('auth.google');
Route::get('/auth/google/callback', [GooglePrijavaController::class, 'povratak'])->name('auth.google.callback');
Route::post('/logout', [PrijavaController::class, 'odjava'])->name('logout');

