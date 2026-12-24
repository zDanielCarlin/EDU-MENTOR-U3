<?php

use App\Http\Controllers\BancoController;
use Illuminate\Support\Facades\Route;

// Se incluye desde web.php para conservar la sesión y la protección CSRF.
Route::middleware(['auth', 'role:docente'])->controller(BancoController::class)
    ->where(['curso' => '[0-9]+', 'pregunta' => '[0-9]+'])
    ->group(function () {
        Route::prefix('cursos/{curso}/banco')->name('banco.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/crear', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/exportar', 'exportCsv')->name('export');
            Route::post('/importar', 'import')->name('import');
            Route::get('/{pregunta}/editar', 'edit')->name('edit');
            Route::put('/{pregunta}', 'update')->name('update');
            Route::delete('/{pregunta}', 'destroy')->name('destroy');
            Route::patch('/{pregunta}/restaurar', 'restore')->name('restore');
        });

        Route::prefix('api/cursos/{curso}/preguntas')->middleware('throttle:banco-api')->name('api.banco.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{pregunta}', 'show')->name('show');
            Route::put('/{pregunta}', 'update')->name('update');
            Route::delete('/{pregunta}', 'destroy')->name('destroy');
            Route::patch('/{pregunta}/restaurar', 'restore')->name('restore');
        });
    });
