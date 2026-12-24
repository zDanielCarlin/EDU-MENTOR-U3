<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Curso;
use App\Models\Usuario;
use Illuminate\Auth\Access\Response;

class CursoPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return $user->estado === 'activo';
    }

    public function view(Usuario $user, Curso $curso): Response
    {
        if ($user->rol === 'docente') {
            return $curso->docente_id === $user->id
                ? Response::allow()
                : Response::deny('No tienes acceso a este curso.');
        }

        $inscrito = $curso->estado === 'activo'
            && $curso->estudiantes()
                ->where('usuarios.id', $user->id)
                ->wherePivot('estado', 'activa')
                ->exists();

        return $inscrito
            ? Response::allow()
            : Response::deny('No tienes acceso a este curso.');
    }

    public function create(Usuario $user): Response
    {
        return $user->rol === 'docente'
            ? Response::allow()
            : Response::deny('Solo un docente puede crear cursos.');
    }

    public function update(Usuario $user, Curso $curso): Response
    {
        return $this->esTitular($user, $curso)
            ? Response::allow()
            : Response::deny('El curso pertenece a otro docente.');
    }

    public function delete(Usuario $user, Curso $curso): Response
    {
        return $this->update($user, $curso);
    }

    public function manageEnrollments(Usuario $user, Curso $curso): Response
    {
        return $this->update($user, $curso);
    }

    public function manageBanco(Usuario $user, Curso $curso): Response
    {
        return $this->update($user, $curso);
    }

    public function viewSeguimiento(Usuario $user, Curso $curso): Response
    {
        return $this->update($user, $curso);
    }

    public function accessLaboratorioAb(Usuario $user, Curso $curso): Response
    {
        return $this->update($user, $curso);
    }

    public function askQuestion(Usuario $user, Curso $curso): Response
    {
        if ($curso->estado !== 'activo') {
            return Response::deny('El curso debe estar activo para realizar consultas.');
        }

        return $this->view($user, $curso);
    }

    private function esTitular(Usuario $user, Curso $curso): bool
    {
        return $user->rol === 'docente' && $curso->docente_id === $user->id;
    }
}
