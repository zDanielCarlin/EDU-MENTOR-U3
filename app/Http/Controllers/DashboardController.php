<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Consulta;
use App\Models\Curso;
use App\Models\Material;
use App\Services\RealAiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, RealAiClient $ai): View
    {
        $user = $request->user();
        $cursos = $user->rol === 'docente'
            ? Curso::where('docente_id', $user->id)
            : Curso::where('estado', 'activo')->whereIn(
                'id',
                $user->cursosInscritos()->wherePivot('estado', 'activa')->pluck('cursos.id')
            );

        $ids = (clone $cursos)->pluck('id');

        $stats = [
            'cursos' => (clone $cursos)->count(),
            'materiales' => Material::whereIn('curso_id', $ids)->where('estado', 'publicado')->count(),
            'consultas' => Consulta::whereIn('curso_id', $ids)
                ->when($user->rol === 'estudiante', fn ($q) => $q->where('estudiante_id', $user->id))
                ->count(),
            'estudiantes' => $user->rol === 'docente'
                ? DB::table('inscripciones')->whereIn('curso_id', $ids)->where('estado', 'activa')->count()
                : null,
            'reportes_pendientes' => $user->rol === 'docente'
                ? DB::table('reportes as r')
                    ->join('consultas as c', 'c.id', '=', 'r.consulta_id')
                    ->whereIn('c.curso_id', $ids)
                    ->where('r.estado', 'pendiente')
                    ->count()
                : null,
        ];

        $recientes = (clone $cursos)
            ->withCount([
                'materiales' => fn ($q) => $q->when($user->rol === 'estudiante', fn ($m) => $m->where('estado', 'publicado')),
                'preguntasBanco' => fn ($q) => $q->where('estado', 'activa'),
            ])
            ->latest('creado_en')
            ->limit(6)
            ->get();

        $aiStatus = $ai->status();

        return view('dashboard', compact('user', 'stats', 'recientes', 'aiStatus'));
    }
}
