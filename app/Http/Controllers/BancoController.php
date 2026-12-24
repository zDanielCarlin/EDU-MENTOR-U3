<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Banco\ImportPreguntaBancoRequest;
use App\Http\Requests\Banco\IndexPreguntaBancoRequest;
use App\Http\Requests\Banco\StorePreguntaBancoRequest;
use App\Http\Requests\Banco\UpdatePreguntaBancoRequest;
use App\Models\Curso;
use App\Models\PreguntaBanco;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BancoController extends Controller
{
    private function asegurarCursoActivo(Curso $curso): void
    {
        abort_unless($curso->estado === 'activo', 409, 'Reactiva el curso antes de modificar el banco.');
    }

    private function preguntaDelCurso(Curso $curso, int $id): PreguntaBanco
    {
        return PreguntaBanco::where('curso_id', $curso->id)->findOrFail($id);
    }

    public function index(IndexPreguntaBancoRequest $request, Curso $curso): View|JsonResponse
    {
        $this->authorize('manageBanco', $curso);

        $filtros = $request->validated();
        $buscar = $filtros['buscar'] ?? '';
        $estado = $filtros['estado'] ?? 'todas';

        $banco = PreguntaBanco::where('curso_id', $curso->id);
        $preguntas = (clone $banco)
            ->when($estado !== 'todas', fn ($q) => $q->where('estado', $estado))
            ->when($buscar !== '', fn ($q) => $q->where('enunciado', 'like', "%{$buscar}%"))
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(compact('buscar', 'estado'));

        if ($request->routeIs('api.banco.*')) {
            return response()->json($preguntas);
        }

        $totales = $banco->selectRaw('estado, count(*) as cantidad')
            ->groupBy('estado')
            ->pluck('cantidad', 'estado');

        return view('banco.index', compact('curso', 'preguntas', 'totales', 'buscar', 'estado'));
    }

    public function show(Curso $curso, int $pregunta): JsonResponse
    {
        $this->authorize('manageBanco', $curso);

        return response()->json(['data' => $this->preguntaDelCurso($curso, $pregunta)]);
    }

    public function create(Curso $curso): View
    {
        $this->authorize('manageBanco', $curso);
        $this->asegurarCursoActivo($curso);

        return view('banco.form', ['curso' => $curso, 'pregunta' => new PreguntaBanco()]);
    }

    public function store(StorePreguntaBancoRequest $request, Curso $curso): RedirectResponse|JsonResponse
    {
        $this->authorize('manageBanco', $curso);
        $this->asegurarCursoActivo($curso);

        $datos = $request->validated() + ['respuesta_referencia' => null];
        $pregunta = new PreguntaBanco($datos);
        $pregunta->curso_id = $curso->id;
        $pregunta->creado_por = $request->user()->id;
        $pregunta->save();

        if ($request->routeIs('api.banco.*')) {
            return response()->json(['data' => $pregunta], 201)
                ->header('Location', route('api.banco.show', [$curso, $pregunta]));
        }

        return to_route('banco.index', $curso)->with('success', 'Pregunta agregada al banco del curso.');
    }

    public function edit(Curso $curso, int $pregunta): View
    {
        $this->authorize('manageBanco', $curso);
        $this->asegurarCursoActivo($curso);

        $registro = $this->preguntaDelCurso($curso, $pregunta);
        $this->authorize('update', $registro);
        abort_unless($registro->estado === 'activa', 409, 'Restaura la pregunta antes de editarla.');

        return view('banco.form', ['curso' => $curso, 'pregunta' => $registro]);
    }

    public function update(UpdatePreguntaBancoRequest $request, Curso $curso, int $pregunta): RedirectResponse|JsonResponse
    {
        $this->authorize('manageBanco', $curso);
        $this->asegurarCursoActivo($curso);

        $registro = $this->preguntaDelCurso($curso, $pregunta);
        $this->authorize('update', $registro);
        abort_unless($registro->estado === 'activa', 409, 'Restaura la pregunta antes de editarla.');

        $registro->update($request->validated() + ['respuesta_referencia' => null]);

        return $this->resultado($request, $curso, $registro, 'Se guardaron los cambios.');
    }

    public function destroy(Request $request, Curso $curso, int $pregunta): RedirectResponse|JsonResponse
    {
        return $this->cambiarEstado($request, $curso, $pregunta, 'archivada');
    }

    public function restore(Request $request, Curso $curso, int $pregunta): RedirectResponse|JsonResponse
    {
        return $this->cambiarEstado($request, $curso, $pregunta, 'activa');
    }

    public function exportCsv(Curso $curso): StreamedResponse
    {
        $this->authorize('manageBanco', $curso);

        $preguntas = PreguntaBanco::where('curso_id', $curso->id)
            ->orderBy('id')
            ->get(['id', 'estado', 'enunciado', 'respuesta_referencia', 'creado_en']);

        $filename = 'banco_preguntas_'.preg_replace('/[^a-zA-Z0-9_-]/', '_', $curso->codigo).'.csv';

        return response()->streamDownload(function () use ($preguntas): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Estado', 'Enunciado', 'Respuesta de referencia', 'Creado en']);
            foreach ($preguntas as $p) {
                fputcsv($out, [
                    $p->id,
                    $p->estado,
                    $p->enunciado,
                    $p->respuesta_referencia ?? '',
                    (string) $p->creado_en,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(ImportPreguntaBancoRequest $request, Curso $curso): RedirectResponse
    {
        $this->authorize('manageBanco', $curso);
        $this->asegurarCursoActivo($curso);

        $file = $request->file('archivo');
        $ext = mb_strtolower($file->getClientOriginalExtension());
        $raw = file_get_contents($file->getRealPath());
        if ($raw === false || trim($raw) === '') {
            return back()->withErrors(['archivo' => 'El archivo está vacío o no pudo leerse.']);
        }

        $items = [];
        if ($ext === 'json') {
            $decoded = json_decode($raw, true);
            if (! is_array($decoded)) {
                return back()->withErrors(['archivo' => 'El JSON no tiene un formato válido de lista de preguntas.']);
            }
            foreach ($decoded as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $enunciado = trim((string) ($row['enunciado'] ?? $row['pregunta'] ?? ''));
                $ref = trim((string) ($row['respuesta_referencia'] ?? $row['referencia'] ?? ''));
                if (isset($row['pasaje']) && $ref !== '' && is_string($row['pasaje'])) {
                    $ref .= ' ('.trim($row['pasaje']).')';
                }
                if (mb_strlen($enunciado) >= 10) {
                    $items[] = [
                        'enunciado' => mb_substr($enunciado, 0, 1500),
                        'respuesta_referencia' => $ref !== '' ? mb_substr($ref, 0, 6000) : null,
                    ];
                }
            }
        } else {
            $handle = fopen($file->getRealPath(), 'r');
            if ($handle !== false) {
                $first = true;
                while (($cols = fgetcsv($handle)) !== false) {
                    if ($first) {
                        $first = false;
                        $header = mb_strtolower(trim((string) ($cols[0] ?? '')));
                        if (str_contains($header, 'enunciado') || str_contains($header, 'pregunta') || str_contains($header, 'id')) {
                            continue;
                        }
                    }
                    $enunciado = trim((string) ($cols[0] ?? ''));
                    $ref = trim((string) ($cols[1] ?? ''));
                    if (mb_strlen($enunciado) >= 10) {
                        $items[] = [
                            'enunciado' => mb_substr($enunciado, 0, 1500),
                            'respuesta_referencia' => $ref !== '' ? mb_substr($ref, 0, 6000) : null,
                        ];
                    }
                }
                fclose($handle);
            }
        }

        if ($items === []) {
            return back()->withErrors(['archivo' => 'No se encontraron preguntas válidas (mínimo 10 caracteres por enunciado).']);
        }

        $creadas = 0;
        $omitidas = 0;
        foreach (array_slice($items, 0, 100) as $item) {
            $existe = PreguntaBanco::where('curso_id', $curso->id)
                ->where('enunciado', $item['enunciado'])
                ->exists();
            if ($existe) {
                $omitidas++;
                continue;
            }
            $nueva = new PreguntaBanco($item);
            $nueva->curso_id = $curso->id;
            $nueva->creado_por = $request->user()->id;
            $nueva->save();
            $creadas++;
        }

        return to_route('banco.index', $curso)->with(
            'success',
            "Importación completada: {$creadas} pregunta(s) agregada(s)".($omitidas > 0 ? ", {$omitidas} duplicada(s) omitida(s)." : '.')
        );
    }

    private function cambiarEstado(Request $request, Curso $curso, int $id, string $estado): RedirectResponse|JsonResponse
    {
        $this->authorize('manageBanco', $curso);
        $this->asegurarCursoActivo($curso);

        $registro = $this->preguntaDelCurso($curso, $id);
        $this->authorize($estado === 'activa' ? 'restore' : 'archive', $registro);

        $registro->estado = $estado;
        $registro->save();

        $mensaje = $estado === 'activa'
            ? 'Pregunta restaurada.'
            : 'Pregunta archivada. Puedes restaurarla cuando lo necesites.';

        return $this->resultado($request, $curso, $registro, $mensaje);
    }

    private function resultado(Request $request, Curso $curso, PreguntaBanco $registro, string $mensaje): RedirectResponse|JsonResponse
    {
        if ($request->routeIs('api.banco.*')) {
            return response()->json(['data' => $registro]);
        }

        return to_route('banco.index', $curso)->with('success', $mensaje);
    }
}
