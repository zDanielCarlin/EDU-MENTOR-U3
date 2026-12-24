<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\LaboratorioAbController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\PerfilController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth')->name('login.store');
    Route::get('/registro', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:auth')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/panel', DashboardController::class)->name('dashboard');

    Route::get('/perfil', [PerfilController::class, 'show'])->name('perfil.show');
    Route::put('/perfil', [PerfilController::class, 'update'])->name('perfil.update');
    Route::put('/perfil/password', [PerfilController::class, 'updatePassword'])->middleware('throttle:perfil-password')->name('perfil.password');

    Route::get('/cursos', [CursoController::class, 'index'])->name('cursos.index');
    Route::get('/cursos/{curso}', [CursoController::class, 'show'])->whereNumber('curso')->name('cursos.show');
    Route::get('/materiales', [MaterialController::class, 'index'])->name('materiales.index');
    Route::get('/materiales/{material}', [MaterialController::class, 'show'])->whereNumber('material')->name('materiales.show');
    Route::get('/documentos/{version}/descargar', [DocumentoController::class, 'download'])->whereNumber('version')->name('documentos.download');

    Route::get('/consultas', [ConsultaController::class, 'index'])->name('consultas.index');
    Route::post('/consultas', [ConsultaController::class, 'store'])->middleware('throttle:consultas')->name('consultas.store');
    Route::get('/consultas/{consulta}', [ConsultaController::class, 'show'])->whereNumber('consulta')->name('consultas.show');

    Route::middleware('role:docente')->group(function () {
        Route::get('/cursos/nuevo', [CursoController::class, 'create'])->name('cursos.create');
        Route::post('/cursos', [CursoController::class, 'store'])->name('cursos.store');
        Route::get('/cursos/{curso}/editar', [CursoController::class, 'edit'])->whereNumber('curso')->name('cursos.edit');
        Route::put('/cursos/{curso}', [CursoController::class, 'update'])->whereNumber('curso')->name('cursos.update');
        Route::delete('/cursos/{curso}', [CursoController::class, 'destroy'])->whereNumber('curso')->name('cursos.destroy');
        Route::post('/cursos/{curso}/inscripciones', [CursoController::class, 'enroll'])->whereNumber('curso')->name('cursos.enroll');
        Route::delete('/cursos/{curso}/inscripciones/{estudiante}', [CursoController::class, 'unenroll'])->whereNumber(['curso', 'estudiante'])->name('cursos.unenroll');
        Route::patch('/cursos/{curso}/inscripciones/{estudiante}/reactivar', [CursoController::class, 'reenroll'])->whereNumber(['curso', 'estudiante'])->name('cursos.reenroll');

        Route::get('/materiales/nuevo', [MaterialController::class, 'create'])->name('materiales.create');
        Route::post('/materiales', [MaterialController::class, 'store'])->name('materiales.store');
        Route::get('/materiales/{material}/editar', [MaterialController::class, 'edit'])->whereNumber('material')->name('materiales.edit');
        Route::put('/materiales/{material}', [MaterialController::class, 'update'])->whereNumber('material')->name('materiales.update');
        Route::patch('/materiales/{material}/estado', [MaterialController::class, 'updateEstado'])->whereNumber('material')->name('materiales.estado');
        Route::delete('/materiales/{material}', [MaterialController::class, 'destroy'])->whereNumber('material')->name('materiales.destroy');
        Route::post('/materiales/{material}/documentos', [DocumentoController::class, 'store'])->whereNumber('material')->name('documentos.store');

        Route::get('/cursos/{curso}/laboratorio-ab', [LaboratorioAbController::class, 'index'])->whereNumber('curso')->name('laboratorio.index');
        Route::post('/cursos/{curso}/laboratorio-ab', [LaboratorioAbController::class, 'compare'])->whereNumber('curso')->middleware('throttle:laboratorio-ab')->name('laboratorio.compare');

        Route::get('/diagnostico-ia', [LaboratorioAbController::class, 'diagnostico'])->name('ia.diagnostico');
        Route::post('/diagnostico-ia/probar', [LaboratorioAbController::class, 'probarConexion'])->middleware('throttle:diagnostico-ia')->name('ia.probar');
    });
});

require __DIR__.'/banco.php';
require __DIR__.'/seguimiento.php';
