<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Consulta\CompareAbRequest;
use App\Models\Curso;
use App\Models\PreguntaBanco;
use App\Services\RagService;
use App\Services\RealAiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LaboratorioAbController extends Controller
{
    public function index(Curso $curso, RagService $rag, RealAiClient $ai): View
    {
        $this->authorize('accessLaboratorioAb', $curso);

        $preguntasBanco = PreguntaBanco::where('curso_id', $curso->id)
            ->where('estado', 'activa')
            ->orderBy('id')
            ->get();

        $prefillPregunta = request()->query('pregunta', '');
        $prefillBancoId = request()->query('banco_id');
        $benchmark = $rag->benchmarkSummary();
        $aiStatus = $ai->status();
        $resultado = null;
        $referencia = null;

        if ($prefillBancoId && is_numeric($prefillBancoId)) {
            $sel = $preguntasBanco->firstWhere('id', (int) $prefillBancoId);
            if ($sel) {
                $prefillPregunta = $sel->enunciado;
                $referencia = $sel->respuesta_referencia;
            }
        }

        return view('laboratorio.index', compact(
            'curso',
            'preguntasBanco',
            'prefillPregunta',
            'prefillBancoId',
            'referencia',
            'benchmark',
            'aiStatus',
            'resultado'
        ));
    }

    public function compare(CompareAbRequest $request, Curso $curso, RagService $rag, RealAiClient $ai): View
    {
        $this->authorize('accessLaboratorioAb', $curso);

        $data = $request->validated();
        $soloRecuperacion = ($data['modo'] ?? 'completo') === 'solo_recuperacion';
        $resultado = $rag->compareAb($curso, $data['pregunta'], $soloRecuperacion);

        $preguntasBanco = PreguntaBanco::where('curso_id', $curso->id)
            ->where('estado', 'activa')
            ->orderBy('id')
            ->get();

        $referencia = null;
        $prefillBancoId = $data['pregunta_banco_id'] ?? null;
        if ($prefillBancoId) {
            $sel = $preguntasBanco->firstWhere('id', (int) $prefillBancoId);
            $referencia = $sel?->respuesta_referencia;
        }

        $prefillPregunta = $data['pregunta'];
        $benchmark = $rag->benchmarkSummary();
        $aiStatus = $ai->status();

        return view('laboratorio.index', compact(
            'curso',
            'preguntasBanco',
            'prefillPregunta',
            'prefillBancoId',
            'referencia',
            'benchmark',
            'aiStatus',
            'resultado'
        ));
    }

    public function diagnostico(RealAiClient $ai): View
    {
        $aiStatus = $ai->status();
        $prueba = session('diagnostico_ia');

        return view('laboratorio.diagnostico', compact('aiStatus', 'prueba'));
    }

    public function probarConexion(RealAiClient $ai): RedirectResponse
    {
        $resultado = $ai->testConnection();

        return to_route('ia.diagnostico')->with('diagnostico_ia', $resultado);
    }
}
