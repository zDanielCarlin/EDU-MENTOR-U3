<?php

use App\Http\Controllers\SeguimientoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:estudiante', 'throttle:seguimiento'])->group(function () {
    Route::put('/consultas/{consulta}/valoracion', [SeguimientoController::class, 'valorar'])
        ->whereNumber('consulta')->name('consultas.valorar');
    Route::post('/consultas/{consulta}/reportes', [SeguimientoController::class, 'reportar'])
        ->whereNumber('consulta')->name('consultas.reportar');
});

Route::middleware(['auth', 'role:docente'])->group(function () {
    Route::get('/cursos/{curso}/seguimiento', [SeguimientoController::class, 'index'])
        ->whereNumber('curso')->name('seguimiento.index');
    Route::get('/cursos/{curso}/seguimiento/exportar', [SeguimientoController::class, 'exportCsv'])
        ->whereNumber('curso')->name('seguimiento.export');
    Route::patch('/cursos/{curso}/reportes/{reporte}', [SeguimientoController::class, 'revisar'])
        ->whereNumber(['curso', 'reporte'])->name('seguimiento.revisar');
});
