<?php

use App\Http\Controllers\InicioController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PersonaController;
use App\Http\Controllers\ProductoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return 'Hola mundo';
});

Route::get('/holaMundoCC', [InicioController::class, 'index']);

// Login con usuarios en JSON + captcha de suma.
Route::get('/login', [LoginController::class, 'mostrarFormulario'])
    ->name('login');

Route::post('/login', [LoginController::class, 'autenticar'])
    ->middleware('throttle:10,1') // máximo 10 intentos por minuto por IP
    ->name('login.intentar');

Route::post('/logout', [LoginController::class, 'cerrarSesion'])
    ->middleware('auth')
    ->name('logout');

Route::get('/panel', [LoginController::class, 'panel'])
    ->middleware('auth')
    ->name('panel');

// Todo el CRUD de productos queda protegido por la sesión.
Route::middleware('auth')->group(function () {
    Route::get('/productos_json', [ProductoController::class, 'index'])
        ->name('productos.listado');

    // Mostrar formulario
    Route::get('/productos/create', [ProductoController::class, 'formulario_crear'])
        ->name('productos.formulario_crear');

    // Guardar producto
    Route::post('/productos', [ProductoController::class, 'crear_registro'])
        ->name('productos.crear_registro');

    // Eliminar producto
    Route::delete('/productos/{id}', [ProductoController::class, 'eliminar_registro'])
        ->name('productos.eliminar_registro');

    // Mostrar formulario de edición
    Route::get('/productos/{id}/edit', [ProductoController::class, 'formulario_editar'])
        ->name('productos.formulario_editar');

    // Actualizar producto
    Route::put('/productos/{id}', [ProductoController::class, 'actualizar_registro'])
        ->name('productos.actualizar_registro');
});

// CRUD de Persona: Eloquent + MariaDB, independiente de los JSON existentes.
Route::resource('personas', PersonaController::class)->middleware('auth');

