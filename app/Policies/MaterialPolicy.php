<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Material;
use App\Models\Usuario;
use Illuminate\Auth\Access\Response;

class MaterialPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return $user->estado === 'activo';
    }

    public function view(Usuario $user, Material $material): Response
    {
        $material->loadMissing('curso');

        if ($user->rol === 'docente' && $material->curso->docente_id === $user->id) {
            return Response::allow();
        }

        $permitido = $material->estado === 'publicado'
            && $material->curso->estado === 'activo'
            && $material->curso->estudiantes()
                ->where('usuarios.id', $user->id)
                ->wherePivot('estado', 'activa')
                ->exists();

        return $permitido
            ? Response::allow()
            : Response::deny('No tienes acceso a este material.');
    }

    public function create(Usuario $user): Response
    {
        return $user->rol === 'docente'
            ? Response::allow()
            : Response::deny('Solo un docente puede registrar materiales.');
    }

    public function update(Usuario $user, Material $material): Response
    {
        $material->loadMissing('curso');

        return $user->rol === 'docente' && $material->curso->docente_id === $user->id
            ? Response::allow()
            : Response::deny('Solo el docente titular puede modificar este material.');
    }

    public function delete(Usuario $user, Material $material): Response
    {
        return $this->update($user, $material);
    }

    public function uploadDocument(Usuario $user, Material $material): Response
    {
        return $this->update($user, $material);
    }

    public function downloadDocument(Usuario $user, Material $material): Response
    {
        return $this->view($user, $material);
    }
}
