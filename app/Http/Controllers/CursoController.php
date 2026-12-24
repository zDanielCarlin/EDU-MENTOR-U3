<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Curso\EnrollEstudianteRequest;
use App\Http\Requests\Curso\StoreCursoRequest;
use App\Http\Requests\Curso\UpdateCursoRequest;
use App\Models\Curso;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CursoController extends Controller
{
    public function index(Request $request): View
    {
        $u = $request->user();
        $query = Curso::query()
            ->with('docente')
            ->withCount([
                'materiales' => fn ($q) => $q->when($u->rol === 'estudiante', fn ($m) => $m->where('estado', 'publicado')),
                'estudiantes' => fn ($q) => $q->where('inscripciones.estado', 'activa'),
            ]);

        if ($u->rol === 'docente') {
            $query->where('docente_id', $u->id);
        } else {
            $query->where('estado', 'activo')
                ->whereHas('estudiantes', fn ($q) => $q->where('usuarios.id', $u->id)->where('inscripciones.estado', 'activa'));
        }

        if ($s = trim((string) $request->query('buscar', ''))) {
            $query->where(fn ($q) => $q->where('nombre', 'like', "%{$s}%")->orWhere('codigo', 'like', "%{$s}%"));
        }

        $cursos = $query->orderByDesc('creado_en')->paginate(9)->withQueryString();

        return view('cursos.index', compact('cursos'));
    }

    public function create(): View
    {
        $this->authorize('create', Curso::class);

        return view('cursos.form', ['curso' => new Curso()]);
    }

    public function store(StoreCursoRequest $request): RedirectResponse
    {
        $this->authorize('create', Curso::class);

        $data = $request->validated();
        $data['docente_id'] = $request->user()->id;
        $curso = Curso::create($data);

        return redirect()->route('cursos.show', $curso)
            ->with('success', 'Curso creado correctamente.');
    }

    public function show(Request $request, Curso $curso): View
    {
        $this->authorize('view', $curso);

        $u = $request->user();
        $curso->load('docente')->loadCount([
            'materiales' => fn ($q) => $q->when($u->rol === 'estudiante', fn ($m) => $m->where('estado', 'publicado')),
            'estudiantes' => fn ($q) => $q->where('inscripciones.estado', 'activa'),
            'preguntasBanco' => fn ($q) => $q->where('estado', 'activa'),
        ]);

        $materiales = $curso->materiales()
            ->withCount('versiones')
            ->when($u->rol !== 'docente', fn ($q) => $q->where('estado', 'publicado'))
            ->orderByDesc('creado_en')
            ->get();

        $estudiantes = $u->rol === 'docente'
            ? $curso->estudiantes()->wherePivot('estado', 'activa')->orderBy('nombres')->get()
            : collect();

        $estudiantesInactivos = $u->rol === 'docente'
            ? $curso->estudiantes()->wherePivot('estado', 'inactiva')->orderBy('nombres')->get()
            : collect();

        return view('cursos.show', compact('curso', 'materiales', 'estudiantes', 'estudiantesInactivos'));
    }

    public function edit(Curso $curso): View
    {
        $this->authorize('update', $curso);

        return view('cursos.form', compact('curso'));
    }

    public function update(UpdateCursoRequest $request, Curso $curso): RedirectResponse
    {
        $this->authorize('update', $curso);

        $curso->update($request->validated());

        return redirect()->route('cursos.show', $curso)
            ->with('success', 'Curso actualizado.');
    }

    public function destroy(Curso $curso): RedirectResponse
    {
        $this->authorize('delete', $curso);

        // Eliminación física solo si no deja datos dependientes; en caso contrario archiva.
        if ($curso->materiales()->exists()
            || $curso->estudiantes()->exists()
            || $curso->consultas()->exists()
            || $curso->preguntasBanco()->exists()) {
            $curso->update(['estado' => 'archivado']);
            $mensaje = 'El curso tenía registros asociados y se archivó para conservar la integridad.';
        } else {
            $curso->delete();
            $mensaje = 'Curso eliminado correctamente.';
        }

        return redirect()->route('cursos.index')->with('success', $mensaje);
    }

    public function enroll(EnrollEstudianteRequest $request, Curso $curso): RedirectResponse
    {
        $this->authorize('manageEnrollments', $curso);

        $data = $request->validated();

        // Inscripción individual (flujo clásico)
        if (! empty($data['correo'])) {
            $u = Usuario::where('correo', $data['correo'])->firstOrFail();
            if ($u->rol !== 'estudiante' || $u->estado !== 'activo') {
                return back()->withErrors(['correo' => 'Debes elegir una cuenta de estudiante activa.']);
            }
            $curso->estudiantes()->syncWithoutDetaching([$u->id => ['estado' => 'activa']]);
            DB::table('inscripciones')
                ->where('curso_id', $curso->id)
                ->where('estudiante_id', $u->id)
                ->update(['estado' => 'activa']);

            return back()->with('success', 'Estudiante inscrito correctamente.');
        }

        // Inscripción masiva por lista de correos separados por comas, punto y coma o saltos de línea
        $raw = (string) ($data['correos'] ?? '');
        $lista = array_values(array_unique(array_filter(
            array_map(fn (string $c) => mb_strtolower(trim($c)), preg_split('/[\r\n,;]+/', $raw) ?: [])
        )));

        $inscritos = 0;
        $omitidos = [];
        foreach ($lista as $correo) {
            $u = Usuario::where('correo', $correo)->where('rol', 'estudiante')->where('estado', 'activo')->first();
            if (! $u) {
                $omitidos[] = $correo;
                continue;
            }
            $curso->estudiantes()->syncWithoutDetaching([$u->id => ['estado' => 'activa']]);
            DB::table('inscripciones')
                ->where('curso_id', $curso->id)
                ->where('estudiante_id', $u->id)
                ->update(['estado' => 'activa']);
            $inscritos++;
        }

        if ($inscritos === 0) {
            return back()->withErrors(['correos' => 'No se encontró ninguna cuenta de estudiante activa en la lista proporcionada.']);
        }

        $msg = "Se inscribieron {$inscritos} estudiante(s) correctamente.";
        if ($omitidos !== []) {
            $msg .= ' Omitidos (no registrados o inactivos): '.implode(', ', array_slice($omitidos, 0, 5))
                .(count($omitidos) > 5 ? '…' : '.');
        }

        return back()->with('success', $msg);
    }

    public function unenroll(Curso $curso, int $estudiante): RedirectResponse
    {
        $this->authorize('manageEnrollments', $curso);

        DB::table('inscripciones')
            ->where('curso_id', $curso->id)
            ->where('estudiante_id', $estudiante)
            ->update(['estado' => 'inactiva']);

        return back()->with('success', 'Inscripción desactivada.');
    }

    public function reenroll(Curso $curso, int $estudiante): RedirectResponse
    {
        $this->authorize('manageEnrollments', $curso);

        $u = Usuario::whereKey($estudiante)->where('rol', 'estudiante')->where('estado', 'activo')->firstOrFail();

        DB::table('inscripciones')
            ->where('curso_id', $curso->id)
            ->where('estudiante_id', $u->id)
            ->update(['estado' => 'activa']);

        return back()->with('success', 'Inscripción reactivada correctamente.');
    }
}
