<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Material\StoreMaterialRequest;
use App\Http\Requests\Material\UpdateMaterialEstadoRequest;
use App\Http\Requests\Material\UpdateMaterialRequest;
use App\Models\Curso;
use App\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(Request $request): View
    {
        $u = $request->user();
        $query = Material::with('curso')->withCount('versiones');

        if ($u->rol === 'docente') {
            $query->whereHas('curso', fn ($q) => $q->where('docente_id', $u->id));
        } else {
            $query->where('estado', 'publicado')->whereHas(
                'curso',
                fn ($q) => $q->where('estado', 'activo')->whereHas(
                    'estudiantes',
                    fn ($s) => $s->where('usuarios.id', $u->id)->where('inscripciones.estado', 'activa')
                )
            );
        }

        if ($search = trim((string) $request->query('buscar', ''))) {
            $query->where(fn ($q) => $q->where('titulo', 'like', "%{$search}%")
                ->orWhere('tema', 'like', "%{$search}%")
                ->orWhere('unidad', 'like', "%{$search}%"));
        }

        if ($estado = $request->query('estado')) {
            if ($u->rol === 'docente' && in_array($estado, StoreMaterialRequest::ESTADOS, true)) {
                $query->where('estado', $estado);
            }
        }

        $materiales = $query->orderByDesc('creado_en')->paginate(9)->withQueryString();

        return view('materiales.index', compact('materiales'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Material::class);

        $cursos = Curso::where('docente_id', $request->user()->id)
            ->where('estado', 'activo')
            ->orderBy('nombre')
            ->get();

        return view('materiales.form', ['material' => new Material(), 'cursos' => $cursos]);
    }

    public function store(StoreMaterialRequest $request): RedirectResponse
    {
        $this->authorize('create', Material::class);

        $data = $request->validated();
        abort_unless(
            Curso::whereKey($data['curso_id'])
                ->where('docente_id', $request->user()->id)
                ->where('estado', 'activo')
                ->exists(),
            403
        );

        $data['registrado_por'] = $request->user()->id;
        $material = Material::create($data);

        return redirect()->route('materiales.show', $material)
            ->with('success', 'Material registrado. Ahora puedes adjuntar un documento autorizado.');
    }

    public function show(Material $material): View
    {
        $material->load(['curso.docente', 'versiones.fragmentos' => fn ($q) => $q->orderBy('orden')]);
        $this->authorize('view', $material);

        return view('materiales.show', compact('material'));
    }

    public function edit(Request $request, Material $material): View
    {
        $material->load('curso');
        $this->authorize('update', $material);

        $cursos = Curso::where('docente_id', $request->user()->id)->orderBy('nombre')->get();

        return view('materiales.form', compact('material', 'cursos'));
    }

    public function update(UpdateMaterialRequest $request, Material $material): RedirectResponse
    {
        $material->load('curso');
        $this->authorize('update', $material);

        $data = $request->validated();
        abort_unless(
            Curso::whereKey($data['curso_id'])->where('docente_id', $request->user()->id)->exists(),
            403
        );

        if ((int) $data['curso_id'] !== $material->curso_id && $material->versiones()->exists()) {
            return back()->withErrors([
                'curso_id' => 'Un material con versiones conserva su curso para proteger las fuentes.',
            ]);
        }

        $material->update($data);

        return redirect()->route('materiales.show', $material)
            ->with('success', 'Material actualizado.');
    }

    public function updateEstado(UpdateMaterialEstadoRequest $request, Material $material): RedirectResponse
    {
        $material->load('curso');
        $this->authorize('update', $material);

        $nuevo = $request->validated()['estado'];
        $material->update(['estado' => $nuevo]);

        return back()->with('success', 'Estado del material actualizado a «'.$nuevo.'».');
    }

    public function destroy(Material $material): RedirectResponse
    {
        $material->load('curso');
        $this->authorize('delete', $material);

        if ($material->versiones()->exists()) {
            $material->update(['estado' => 'archivado']);
            $mensaje = 'Material archivado para preservar las fuentes de consultas anteriores.';
        } else {
            $material->delete();
            $mensaje = 'Material eliminado.';
        }

        return redirect()->route('materiales.index')->with('success', $mensaje);
    }
}
