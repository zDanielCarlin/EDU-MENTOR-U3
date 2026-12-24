<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Consulta;
use App\Models\Usuario;
use Illuminate\Auth\Access\Response;

class ConsultaPolicy
{
    public function view(Usuario $user, Consulta $consulta): Response
    {
        if ($consulta->estudiante_id !== $user->id) {
            return Response::deny('No tienes acceso a esta consulta.');
        }

        $consulta->loadMissing('curso', 'fuentes.fragmento.version.material');
        $curso = $consulta->curso;

        if ($curso->estado !== 'activo') {
            return Response::deny('El curso ya no está activo.');
        }

        if ($user->rol === 'docente') {
            return $curso->docente_id === $user->id
                ? Response::allow()
                : Response::deny('No tienes acceso a esta consulta.');
        }

        $inscrito = $curso->estudiantes()
            ->where('usuarios.id', $user->id)
            ->wherePivot('estado', 'activa')
            ->exists();

        if (! $inscrito) {
            return Response::deny('Tu inscripción en este curso no está activa.');
        }

        $fuenteInvalida = $consulta->fuentes->contains(
            fn ($f) => $f->fragmento->version->material->estado !== 'publicado'
                || $f->fragmento->version->material->curso_id !== $consulta->curso_id
        );

        if ($fuenteInvalida) {
            return Response::deny('Una fuente dejó de estar disponible para este curso.');
        }

        return Response::allow();
    }

    public function feedback(Usuario $user, Consulta $consulta): Response
    {
        if ($user->rol !== 'estudiante' || $consulta->estudiante_id !== $user->id) {
            return Response::deny('Solo el estudiante autor puede opinar sobre esta consulta.');
        }

        $consulta->loadMissing('curso');

        $vigente = $consulta->curso->estado === 'activo'
            && $consulta->curso->estudiantes()
                ->where('usuarios.id', $user->id)
                ->wherePivot('estado', 'activa')
                ->exists();

        return $vigente
            ? Response::allow()
            : Response::deny('Tu matrícula en este curso no está vigente.');
    }
}
