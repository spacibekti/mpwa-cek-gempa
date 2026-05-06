<?php

use Illuminate\Support\Facades\Route;
use Plugins\CekGempa\Controllers\CekGempaController;
use Plugins\CekGempa\Controllers\CekGempaTargetController;
use Plugins\CekGempa\Controllers\CekGempaStateController;

Route::middleware(['auth', '2fa', 'permissions'])->group(function () {

    // Main page
    Route::get('/cek-gempa', [CekGempaController::class, 'index'])->name('cek-gempa');

    // AJAX: fetch latest earthquake data
    Route::get('/cek-gempa/refresh', [CekGempaController::class, 'refresh'])->name('cek-gempa.refresh');

    // AJAX: proxy groups from Node
    Route::get('/cek-gempa/groups', [CekGempaController::class, 'groups'])->name('cek-gempa.groups');

    // Targets CRUD
    Route::post('/cek-gempa/targets', [CekGempaTargetController::class, 'store'])->name('cek-gempa.targets.store');
    Route::patch('/cek-gempa/targets/{id}/toggle', [CekGempaTargetController::class, 'toggle'])->name('cek-gempa.targets.toggle');
    Route::delete('/cek-gempa/targets/{id}', [CekGempaTargetController::class, 'destroy'])->name('cek-gempa.targets.destroy');

    // State (auto-send settings)
    Route::post('/cek-gempa/state', [CekGempaStateController::class, 'update'])->name('cek-gempa.state.update');
});
