<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Seguimiento\ReportarConsultaRequest;
use App\Http\Requests\Seguimiento\RevisarReporteRequest;
use App\Http\Requests\Seguimiento\ValorarConsultaRequest;
use App\Models\Consulta;
use App\Models\Curso;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SeguimientoController extends Controller
{
    public const UTILIDADES = [
        'util' => 'Útil',
        'parcialmente_util' => 'Parcialmente útil',
        'no_util' => 'No útil',
    ];

    public const MOTIVOS = [
        'informacion_incorrecta' => 'Información incorrecta',
        'informacion_incompleta' => 'Información incompleta',
        'fuente_no_relacionada' => 'Fuente no relacionada',
        'respuesta_no_sustentada' => 'Respuesta sin sustento',
    ];

    public function valorar(ValorarConsultaRequest $request, Consulta $consulta): RedirectResponse
    {
        $datos = $request->validated();

        DB::transaction(function () use ($request, $consulta, $datos): void {
            $this->autorizarRespuesta($request, $consulta);
            DB::table('valoraciones')->updateOrInsert(
                ['consulta_id' => $consulta->id],
                ['utilidad' => $datos['utilidad'], 'comentario' => $datos['comentario'] ?? null]
            );
        });

        return to_route('consultas.show', $consulta)->with('success', 'Tu valoración se guardó.');
    }

    public function reportar(ReportarConsultaRequest $request, Consulta $consulta): RedirectResponse
    {
        $datos = $request->validated();

        DB::transaction(function () use ($request, $consulta, $datos): void {
            $this->autorizarRespuesta($request, $consulta);
            $clave = ['consulta_id' => $consulta->id, 'motivo' => $datos['motivo']];
            if (DB::table('reportes')->where($clave)->whereIn('estado', ['pendiente', 'revisado'])->exists()) {
                throw ValidationException::withMessages([
                    'motivo' => 'Ya tienes un reporte abierto por ese motivo en esta respuesta.',
                ]);
            }
            DB::table('reportes')->insert($clave + ['detalle' => $datos['detalle'] ?? null]);
        });

        return to_route('consultas.show', $consulta)->with('success', 'El docente ya puede revisar tu reporte.');
    }

    /** Serializar los envíos de una misma respuesta, incluso si llegan desde dos pestañas. */
    private function autorizarRespuesta(Request $request, Consulta $consulta): void
    {
        $actual = Consulta::whereKey($consulta->id)->lockForUpdate()->firstOrFail();
        $usuario = $request->user()->id;
        abort_unless($actual->estudiante_id === $usuario, 403);

        $vigente = DB::table('inscripciones as i')
            ->join('cursos as c', 'c.id', '=', 'i.curso_id')
            ->where('i.curso_id', $actual->curso_id)
            ->where('i.estudiante_id', $usuario)
            ->where('i.estado', 'activa')
            ->where('c.estado', 'activo')
            ->sharedLock()
            ->first(['i.curso_id']);

        abort_unless($vigente, 403);
        abort_unless(
            $actual->estado === 'respondida' && filled($actual->respuesta),
            422,
            'Solo se puede opinar sobre una respuesta disponible.'
        );
    }

    /** El docente también puede consultar al asistente. Sus pruebas quedan fuera de los indicadores. */
    private function consultasEstudiantiles(Curso $curso): Builder
    {
        return DB::table('consultas as c')
            ->join('usuarios as u', 'u.id', '=', 'c.estudiante_id')
            ->where('c.curso_id', $curso->id)
            ->where('u.rol', 'estudiante');
    }

    private function anonimizar(?string $texto): ?string
    {
        if ($texto === null) {
            return null;
        }

        return preg_replace('/[^\s@]+@[^\s@]+|\b\d{8,}\b/u', '[dato omitido]', $texto);
    }

    public function index(Request $request, Curso $curso): View
    {
        $this->authorize('viewSeguimiento', $curso);

        $filtro = (string) $request->query('estado', 'todos');
        abort_unless(in_array($filtro, ['todos', 'pendiente', 'revisado', 'resuelto'], true), 422);

        $consultas = $this->consultasEstudiantiles($curso);
        $opiniones = (clone $consultas)->join('valoraciones as v', 'v.consulta_id', '=', 'c.id');
        $avisos = (clone $consultas)->join('reportes as r', 'r.consulta_id', '=', 'c.id');

        $estados = (clone $consultas)->selectRaw('c.estado, COUNT(*) AS total')
            ->groupBy('c.estado')->pluck('total', 'estado');
        $votos = (clone $opiniones)->selectRaw('v.utilidad, COUNT(*) AS total')
            ->groupBy('v.utilidad')->pluck('total', 'utilidad');
        $conteos = (clone $avisos)->selectRaw('r.estado, COUNT(*) AS total')
            ->groupBy('r.estado')->pluck('total', 'estado');

        $tiempos = (clone $consultas)->whereNotNull('c.duracion_ms')->pluck('c.duracion_ms')->map(fn ($v) => (int) $v)->sort()->values();
        $latencia = [
            'promedio_ms' => $tiempos->isNotEmpty() ? (int) round($tiempos->avg()) : null,
            'mediana_ms' => $tiempos->isNotEmpty()
                ? $tiempos[(int) floor(($tiempos->count() - 1) / 2)]
                : null,
            'muestras' => $tiempos->count(),
        ];

        $preguntas = (clone $consultas)->selectRaw('MIN(c.pregunta) AS pregunta, COUNT(*) AS frecuencia')
            ->groupByRaw('LOWER(TRIM(c.pregunta))')
            ->orderByDesc('frecuencia')
            ->orderBy('pregunta')
            ->simplePaginate(8, ['*'], 'preguntas')->withQueryString()->fragment('preguntas');

        $valoraciones = (clone $opiniones)->orderByDesc('v.id')
            ->simplePaginate(6, ['v.utilidad', 'v.comentario', 'c.pregunta'], 'valoraciones')
            ->withQueryString()->fragment('valoraciones');

        $reportes = (clone $avisos)->when($filtro !== 'todos', fn (Builder $q) => $q->where('r.estado', $filtro))
            ->orderByRaw("CASE r.estado WHEN 'pendiente' THEN 0 WHEN 'revisado' THEN 1 ELSE 2 END")
            ->orderByDesc('r.id')
            ->simplePaginate(6, ['r.id', 'r.motivo', 'r.detalle', 'r.estado', 'c.pregunta', 'c.respuesta'], 'reportes')
            ->withQueryString()->fragment('reportes');

        // Las proyecciones no incluyen identificadores del autor ni enlaces a su historial.
        foreach ([$preguntas, $valoraciones, $reportes] as $pagina) {
            foreach ($pagina as $fila) {
                foreach (['pregunta', 'respuesta', 'comentario', 'detalle'] as $campo) {
                    if (isset($fila->$campo)) {
                        $fila->$campo = $this->anonimizar((string) $fila->$campo);
                    }
                }
            }
        }

        return view('seguimiento.index', compact(
            'curso',
            'estados',
            'votos',
            'conteos',
            'latencia',
            'preguntas',
            'valoraciones',
            'reportes',
            'filtro'
        ) + ['utilidades' => self::UTILIDADES, 'motivos' => self::MOTIVOS]);
    }

    public function revisar(RevisarReporteRequest $request, Curso $curso, int $reporte): RedirectResponse
    {
        $this->authorize('viewSeguimiento', $curso);
        $datos = $request->validated();

        DB::transaction(function () use ($curso, $reporte, $datos): void {
            $registro = DB::table('reportes')
                ->where('id', $reporte)
                ->whereIn('consulta_id', $this->consultasEstudiantiles($curso)->select('c.id'))
                ->lockForUpdate()
                ->first(['id', 'estado']);

            abort_unless($registro, 404);
            if ($registro->estado === 'resuelto' && $datos['estado'] !== 'resuelto') {
                throw ValidationException::withMessages(['estado' => 'Este reporte ya está resuelto.']);
            }
            DB::table('reportes')->where('id', $registro->id)->update([
                'estado' => $datos['estado'],
                'actualizado_en' => now(),
            ]);
        });

        return to_route('seguimiento.index', $curso)
            ->with('success', 'El reporte se marcó como '.$datos['estado'].'.');
    }

    public function exportCsv(Curso $curso): StreamedResponse
    {
        $this->authorize('viewSeguimiento', $curso);

        $filas = $this->consultasEstudiantiles($curso)
            ->leftJoin('valoraciones as v', 'v.consulta_id', '=', 'c.id')
            ->orderByDesc('c.consultado_en')
            ->get([
                'c.consultado_en',
                'c.estado',
                'c.proveedor_ia',
                'c.modelo_ia',
                'c.duracion_ms',
                'c.pregunta',
                'v.utilidad',
                'v.comentario',
            ]);

        $filename = 'seguimiento_'.preg_replace('/[^a-zA-Z0-9_-]/', '_', $curso->codigo).'.csv';

        return response()->streamDownload(function () use ($filas): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Fecha', 'Estado', 'Proveedor IA', 'Modelo', 'Duración (ms)', 'Pregunta (anonimizada)', 'Utilidad', 'Comentario (anonimizado)']);
            foreach ($filas as $f) {
                fputcsv($out, [
                    $f->consultado_en,
                    $f->estado,
                    $f->proveedor_ia ?? 'Ninguno',
                    $f->modelo_ia ?? 'N/D',
                    $f->duracion_ms ?? '',
                    $this->anonimizar((string) $f->pregunta),
                    $f->utilidad ? (self::UTILIDADES[$f->utilidad] ?? $f->utilidad) : '',
                    $this->anonimizar($f->comentario !== null ? (string) $f->comentario : ''),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
