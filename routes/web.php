<?php

use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

/*
| Páginas públicas (ADR-0002). La ruta catch-all va al final y excluye los
| prefijos reservados del framework y del panel. Si agregas rutas nuevas,
| decláralas ANTES de estas dos.
*/

// Squarespace servía la home en /home (ADR-0006). WP-05 mueve esto a la tabla redirects.
Route::permanentRedirect('/home', '/');

Route::get('/', [PageController::class, 'show'])->name('home');

Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '(?!admin$|up$|livewire|filament|storage|build)[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('page');
