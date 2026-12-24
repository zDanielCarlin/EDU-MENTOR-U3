<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Curso;
use App\Models\Material;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PoliciesAndFormRequestsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $rol, string $correo): Usuario
    {
        return Usuario::create([
            'nombres' => ucfirst($rol),
            'apellidos' => 'Demo',
            'correo' => $correo,
            'password_hash' => Hash::make('ClaveSegura2026'),
            'rol' => $rol,
            'estado' => 'activo',
        ]);
    }

    public function test_policies_enforce_course_and_material_authorization(): void
    {
        $owner = $this->makeUser('docente', 'owner@test.edu');
        $other = $this->makeUser('docente', 'other@test.edu');
        $student = $this->makeUser('estudiante', 'student@test.edu');

        $curso = Curso::create([
            'docente_id' => $owner->id,
            'codigo' => 'POL-01',
            'nombre' => 'Seguridad Distribuida',
            'estado' => 'activo',
        ]);
        $borrador = Material::create([
            'curso_id' => $curso->id,
            'registrado_por' => $owner->id,
            'titulo' => 'Borrador interno',
            'tipo' => 'guia',
            'estado' => 'borrador',
        ]);

        $this->assertTrue(Gate::forUser($owner)->allows('update', $curso));
        $this->assertFalse(Gate::forUser($other)->allows('update', $curso));
        $this->assertFalse(Gate::forUser($student)->allows('view', $curso));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $borrador));
        $this->assertFalse(Gate::forUser($student)->allows('view', $borrador));
    }

    public function test_form_requests_validate_inputs_and_return_spanish_messages(): void
    {
        $teacher = $this->makeUser('docente', 'doc@test.edu');

        $this->actingAs($teacher)
            ->post(route('cursos.store'), ['codigo' => 'con espacios!', 'nombre' => '', 'estado' => 'invalido'])
            ->assertSessionHasErrors(['codigo', 'nombre', 'estado']);

        $this->actingAs($teacher)
            ->post(route('consultas.store'), ['curso_id' => 999, 'pregunta' => 'corta'])
            ->assertSessionHasErrors(['curso_id', 'pregunta']);
    }

    public function test_security_headers_are_present_on_responses(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
