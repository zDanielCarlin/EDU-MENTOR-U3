<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Consulta\StoreConsultaRequest;
use App\Models\Consulta;
use App\Models\Curso;
use App\Services\LexicalRetriever;
use App\Services\RagService;
use App\Services\RealAiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConsultaController extends Controller
{
    public function index(Request $request, RealAiClient $ai): View
    {
        $u = $request->user();
        $cursos = $u->rol === 'docente'
            ? Curso::where('docente_id', $u->id)->where('estado', 'activo')->orderBy('nombre')->get()
            : $u->cursosInscritos()->where('cursos.estado', 'activo')->wherePivot('estado', 'activa')->orderBy('nombre')->get();

        $buscar = trim((string) $request->query('buscar', ''));
        $filtroEstado = (string) $request->query('estado', '');
        $filtroCurso = (int) $request->query('filtro_curso', 0);

        $historialQuery = Consulta::where('estudiante_id', $u->id)
            ->whereIn('curso_id', $cursos->pluck('id'))
            ->with('curso')
            ->when($buscar !== '', fn ($q) => $q->where('pregunta', 'like', "%{$buscar}%"))
            ->when(in_array($filtroEstado, ['respondida', 'sin_evidencia', 'error'], true), fn ($q) => $q->where('estado', $filtroEstado))
            ->when($filtroCurso > 0, fn ($q) => $q->where('curso_id', $filtroCurso));

        $historial = $historialQuery->orderByDesc('consultado_en')->paginate(8)->withQueryString();

        $prefillCurso = $request->query('curso_id');
        $prefillPregunta = $request->query('pregunta');
        $aiStatus = $ai->status();

        return view('consultas.index', compact(
            'cursos',
            'historial',
            'buscar',
            'filtroEstado',
            'filtroCurso',
            'prefillCurso',
            'prefillPregunta',
            'aiStatus'
        ));
    }

    public function store(StoreConsultaRequest $request, RagService $rag): RedirectResponse
    {
        $data = $request->validated();
        $curso = Curso::findOrFail($data['curso_id']);

        $this->authorize('askQuestion', $curso);

        $consulta = $rag->ask($curso, $request->user(), $data['pregunta']);

        return redirect()->route('consultas.show', $consulta);
    }

    public function show(Consulta $consulta, LexicalRetriever $retriever): View
    {
        $this->authorize('view', $consulta);

        $consulta->load('fuentes.fragmento.version.material', 'curso');

        $extractosResaltados = [];
        foreach ($consulta->fuentes as $f) {
            $resumen = \Illuminate\Support\Str::limit($f->extracto_utilizado, 340);
            $extractosResaltados[$f->id] = $retriever->highlightEvidence($resumen, $consulta->pregunta);
        }

        // Formatea la respuesta convirtiendo citas [1], [2] en enlaces interactivos seguros (HTML escapado primero)
        $respuestaHtml = null;
        if ($consulta->estado === 'respondida' && filled($consulta->respuesta)) {
            $safe = nl2br(e($consulta->respuesta));
            $respuestaHtml = preg_replace_callback('/\[(\d+)\]/', function (array $m): string {
                $n = (int) $m[1];

                return '<a class="cite-chip" href="#fuente-'.$n.'" data-cite="'.$n.'" title="Ir a la fuente '.$n.'">['.$n.']</a>';
            }, $safe) ?? $safe;
        }

        return view('consultas.show', compact('consulta', 'extractosResaltados', 'respuestaHtml'));
    }
}
