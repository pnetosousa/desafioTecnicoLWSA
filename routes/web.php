<?php

use App\Http\Controllers\ReportsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/reports');

Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
Route::get('/reports/download/{filename}', [ReportsController::class, 'download'])->name('reports.download');
