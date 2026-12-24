<?php

namespace App\View\Components;

use App\Http\Controllers\SeguimientoController;
use App\Models\Consulta;
use Illuminate\Support\Facades\DB;
use Illuminate\View\Component;
use Illuminate\View\View;

class Retroalimentacion extends Component
{
    public function __construct(public Consulta $consulta) {}

    public function shouldRender(): bool
    {
        $usuario = auth()->user();
        return $usuario?->rol === 'estudiante' && $usuario->estado === 'activo'
            && $usuario->id === $this->consulta->estudiante_id
            && $this->consulta->estado === 'respondida' && filled($this->consulta->respuesta)
            && $this->consulta->curso->estado === 'activo'
            && $this->consulta->curso->estudiantes()->where('usuarios.id', $usuario->id)
                ->wherePivot('estado', 'activa')->exists();
    }

    public function render(): View
    {
        return view('seguimiento.retroalimentacion', [
            'valoracion' => DB::table('valoraciones')->where('consulta_id', $this->consulta->id)->first(),
            'reportes' => DB::table('reportes')->where('consulta_id', $this->consulta->id)
                ->orderByDesc('id')->get(['motivo', 'estado']),
            'utilidades' => SeguimientoController::UTILIDADES,
            'motivos' => SeguimientoController::MOTIVOS,
        ]);
    }
}
