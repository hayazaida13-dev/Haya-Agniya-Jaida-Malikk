<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\HaloController;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\KontakController;
use App\Http\Controllers\CatatanController;

// Halaman publik
Route::get('/', [BerandaController::class, 'index']);
Route::get('/halo', [HaloController::class, 'index']);
Route::get('/about', [AboutController::class, 'index']);
Route::get('/kontak', [KontakController::class, 'index']);

// Dipakai oleh controller bawaan Breeze (route('dashboard'))
Route::get('/dashboard', fn () => redirect('/catatan'))
    ->middleware('auth')
    ->name('dashboard');

// Halaman terlindungi (harus login)
Route::middleware(['auth'])->group(function () {
    // Route statis HARUS di atas /catatan/{id}
    Route::get('/catatan', [CatatanController::class, 'index']);
    Route::get('/catatan/tambah', [CatatanController::class, 'create']);
    Route::get('/catatan/arsip', [CatatanController::class, 'arsip']);
    Route::get('/catatan/export', [CatatanController::class, 'export']);
    Route::get('/catatan/import', [CatatanController::class, 'importForm']);
    Route::post('/catatan/import', [CatatanController::class, 'import']);

    Route::post('/catatan', [CatatanController::class, 'store']);
    Route::get('/catatan/{id}', [CatatanController::class, 'show']);
    Route::get('/catatan/{id}/edit', [CatatanController::class, 'edit']);
    Route::put('/catatan/{id}', [CatatanController::class, 'update']);
    Route::delete('/catatan/{id}', [CatatanController::class, 'destroy']);
    Route::post('/catatan/{id}/archive', [CatatanController::class, 'archive']);
    Route::post('/catatan/{id}/unarchive', [CatatanController::class, 'unarchive']);
});

require __DIR__ . '/auth.php';
