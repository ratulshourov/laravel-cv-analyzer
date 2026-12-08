<?php

use App\Http\Controllers\CVController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\JobController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/health', HealthController::class)->name('health');

Route::resource('jobs', JobController::class)->except(['edit', 'update']);

Route::get('/cvs', [CVController::class, 'index'])->name('cvs.index');
Route::get('/cvs/upload', [CVController::class, 'create'])->name('cvs.create');
Route::post('/cvs', [CVController::class, 'store'])->name('cvs.store');
Route::get('/cvs/{cv}', [CVController::class, 'show'])->name('cvs.show');
Route::post('/cvs/{cv}/rescore', [CVController::class, 'rescore'])->name('cvs.rescore');
Route::delete('/cvs/{cv}', [CVController::class, 'destroy'])->name('cvs.destroy');
