<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\PagePreviewController;
use App\Http\Controllers\PreviewFontsController;
use App\Http\Controllers\SectionPreviewController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

/*
| Páginas públicas (ADR-0002). La ruta catch-all va al final y excluye los
| prefijos reservados del framework y del panel. Si agregas rutas nuevas,
| decláralas ANTES de estas dos.
*/

// La tabla redirects ya cubre /home; esto evita que la home se sirva en dos URLs si alguien borra esa fila.
Route::permanentRedirect('/home', '/');

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

// Vista previa de borradores (WP-04). La URL firmada caduca y se puede compartir sin cuenta;
// /open exige sesión del panel y crea una nueva en cada clic. Firma relativa: no depende del host.
Route::get('/preview/pages/{page}', [PagePreviewController::class, 'show'])
    ->middleware('signed:relative')
    ->name('pages.preview');
Route::get('/preview/pages/{page}/open', [PagePreviewController::class, 'open'])->name('pages.preview.open');

// Preview de una sección dentro del editor (ADR-0019) y fuentes para las vistas aisladas (ADR-0015).
Route::post('/preview/section', SectionPreviewController::class)->name('sections.preview');
Route::get('/preview/fonts.css', PreviewFontsController::class)->name('preview.fonts');

// Guía de estilos de la librería fe-* (ADR-0010). Nunca en producción.
Route::get('/_styleguide', function () {
    abort_if(app()->isProduction(), 404);

    return view('styleguide');
})->name('styleguide');

Route::get('/', [PageController::class, 'show'])->name('home');

Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '(?!admin$|up$|livewire|filament|storage|build)[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('page');
