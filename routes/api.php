<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\PayrollController;

Route::middleware([
    'auth:sanctum',
    config('session.cookie'),
    \Illuminate\Http\Middleware\HandleCors::class,
])->group(function () {
    Route::get('/dashboard', function () {
        return response()->json([
            'success' => true,
            'message' => 'Dashboard API endpoint',
            'data' => [
                'user' => auth()->user(),
                'role' => auth()->user()->role
            ]
        ]);
    })->name('dashboard');
});

Route::middleware('auth')->group(function () {
    Route::prefix('absensi')->name('absensi.')->group(function () {
        Route::get('/', [AbsensiController::class, 'index'])->name('index');
        Route::post('/check-in', [AbsensiController::class, 'checkIn'])->name('check-in');
        Route::post('/check-out', [AbsensiController::class, 'checkOut'])->name('check-out');
        Route::get('/create', [AbsensiController::class, 'create'])->name('create');
        Route::post('/', [AbsensiController::class, 'store'])->name('store');
        Route::get('/{absensi}/edit', [AbsensiController::class, 'edit'])->name('edit');
        Route::put('/{absensi}', [AbsensiController::class, 'update'])->name('update');
        Route::delete('/{absensi}', [AbsensiController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('monitoring')->name('monitoring.')->middleware('role:hr,admin')->group(function () {
        Route::get('/', [MonitoringController::class, 'index'])->name('index');
        Route::get('/report', [MonitoringController::class, 'report'])->name('report');
        Route::get('/export', [MonitoringController::class, 'export'])->name('export');
    });

    Route::prefix('payroll')->name('payroll.')->group(function () {
        Route::get('/', [PayrollController::class, 'index'])->name('index')->middleware('role:hr,admin');
        Route::get('/daftar-absensi', [PayrollController::class, 'daftarAbsensi'])->name('daftar-absensi')->middleware('role:hr,admin');
        Route::match(['get', 'post'], '/generate', [PayrollController::class, 'generate'])->name('generate')->middleware('role:hr,admin');
        Route::get('/{payroll}', [PayrollController::class, 'show'])->name('show')->middleware('role:hr,admin');
        Route::get('/{payroll}/print', [PayrollController::class, 'print'])->name('print')->middleware('role:hr,admin');
        Route::delete('/{payroll}', [PayrollController::class, 'destroy'])->name('destroy')->middleware('role:hr,admin');
    });
});