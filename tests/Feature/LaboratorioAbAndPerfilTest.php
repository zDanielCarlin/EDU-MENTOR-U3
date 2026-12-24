<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Curso;
use App\Models\Material;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaboratorioAbAndPerfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_run_ab_lab_and_user_can_update_profile(): void
    {
        Storage::fake('local');
        $doc = Usuario::create([
            'nombres' => 'Lucia',
            'apellidos' => 'Docente',
            'correo' => 'lucia@test.edu',
            'password_hash' => Hash::make('ClaveSegura2026'),
            'rol' => 'docente',
            'estado' => 'activo',
        ]);
        $curso = Curso::create([
            'docente_id' => $doc->id,
            'codigo' => 'LAB-AB',
            'nombre' => 'Distribuidas Lab',
            'estado' => 'activo',
        ]);
        $mat = Material::create([
            'curso_id' => $curso->id,
            'registrado_por' => $doc->id,
            'titulo' => 'Guía Aula Cóndor',
            'tipo' => 'guia',
            'estado' => 'publicado',
        ]);
        $this->actingAs($doc)->post(route('documentos.store', $mat), [
            'documento' => UploadedFile::fake()->createWithContent(
                'aula.txt',
                str_repeat('El código interno del Proyecto Aula Cóndor es CONDOR-7429 según la sección ocho. ', 6)
            ),
        ])->assertRedirect();

        // Modo solo recuperación BM25 (sin llamadas HTTP externas)
        Http::fake();
        $this->actingAs($doc)->post(route('laboratorio.compare', $curso), [
            'pregunta' => '¿Qué código interno identifica al Proyecto Aula Cóndor?',
            'modo' => 'solo_recuperacion',
        ])->assertOk()->assertSee('CONDOR-7429');
        Http::assertNothingSent();

        // Actualizar perfil y contraseña
        $this->actingAs($doc)->put(route('perfil.update'), [
            'nombres' => 'Lucía Elena',
            'apellidos' => 'Docente UNS',
        ])->assertRedirect(route('perfil.show'));

        $this->assertSame('Lucía Elena', $doc->fresh()->nombres);

        $this->actingAs($doc)->put(route('perfil.password'), [
            'current_password' => 'ClaveSegura2026',
            'password' => 'NuevaClave2027',
            'password_confirmation' => 'NuevaClave2027',
        ])->assertRedirect(route('perfil.show'));

        $this->assertTrue(Hash::check('NuevaClave2027', $doc->fresh()->password_hash));
    }
}
