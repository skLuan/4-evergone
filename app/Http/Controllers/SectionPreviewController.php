<?php

namespace App\Http\Controllers;

use App\Filament\Blocks\BlockRegistry;
use App\Filament\Blocks\HtmlBlock;
use App\Models\Page;
use App\Support\SectionCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Preview de una sección sin guardar (ADR-0019), con las mismas vistas del sitio.
 *
 * Devuelve JSON, no una página: el HTML puede traer JS de un borrador y solo debe abrirse en el
 * iframe aislado de resources/views/filament/section-workspace.blade.php.
 */
class SectionPreviewController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user() && Gate::allows('viewAny', Page::class), 403);

        $request->validate([
            'type' => ['required', Rule::in(BlockRegistry::types())],
            'data' => ['present', 'array'],
        ]);

        $type = $request->string('type')->toString();
        $data = $request->input('data');
        $warnings = [];

        try {
            $content = view("blocks.{$type}", ['data' => $data, 'sectionId' => 's1'])->render();

            if ($type === HtmlBlock::TYPE) {
                $code = SectionCode::parse($data['html'] ?? null);
                $warnings = $code->warnings;

                if ($code->js !== '' && (! config('sections.js_enabled') || ($data['js_off'] ?? false))) {
                    $warnings[] = 'The script of this section is turned off.';
                }
            }
        } catch (Throwable $exception) {
            // Se dibuja mientras se escribe: datos a medias no son un fallo del sitio.
            report($exception);
            $content = '';
            $warnings = ['This section can’t be shown yet. Fill in its fields.'];
        }

        return response()->json([
            'html' => view('preview.section', ['content' => $content])->render(),
            'warnings' => $warnings,
        ]);
    }
}
