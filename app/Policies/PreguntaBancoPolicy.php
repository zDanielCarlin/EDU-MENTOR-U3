<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Curso;
use App\Models\PreguntaBanco;
use App\Models\Usuario;
use Illuminate\Auth\Access\Response;

class PreguntaBancoPolicy
{
    public function viewAny(Usuario $user, Curso $curso): Response
    {
        return $this->esTitular($user, $curso)
            ? Response::allow()
            : Response::deny('El curso pertenece a otro docente.');
    }

    public function view(Usuario $user, PreguntaBanco $pregunta): Response
    {
        $pregunta->loadMissing('curso');

        return $this->esTitular($user, $pregunta->curso)
            ? Response::allow()
            : Response::deny('El curso pertenece a otro docente.');
    }

    public function create(Usuario $user, Curso $curso): Response
    {
        return $this->viewAny($user, $curso);
    }

    public function update(Usuario $user, PreguntaBanco $pregunta): Response
    {
        return $this->view($user, $pregunta);
    }

    public function archive(Usuario $user, PreguntaBanco $pregunta): Response
    {
        return $this->view($user, $pregunta);
    }

    public function restore(Usuario $user, PreguntaBanco $pregunta): Response
    {
        return $this->view($user, $pregunta);
    }

    private function esTitular(Usuario $user, Curso $curso): bool
    {
        return $user->rol === 'docente' && $curso->docente_id === $user->id;
    }
}
