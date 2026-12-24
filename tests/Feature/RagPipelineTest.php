<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Curso;
use App\Models\Material;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RagPipelineTest extends TestCase
{
    use RefreshDatabase;

    private function setupFixture(): array
    {
        $teacher = Usuario::create([
            'nombres' => 'Docente',
            'apellidos' => 'Test',
            'correo' => 'teacher@test.edu',
            'password_hash' => Hash::make('ClaveSegura2026'),
            'rol' => 'docente',
            'estado' => 'activo',
        ]);
        $student = Usuario::create([
            'nombres' => 'Estudiante',
            'apellidos' => 'Test',
            'correo' => 'student@test.edu',
            'password_hash' => Hash::make('ClaveSegura2026'),
            'rol' => 'estudiante',
            'estado' => 'activo',
        ]);
        $course = Curso::create([
            'docente_id' => $teacher->id,
            'codigo' => 'ADI01',
            'nombre' => 'Distribuidas',
            'estado' => 'activo',
        ]);
        DB::table('inscripciones')->insert([
            'curso_id' => $course->id,
            'estudiante_id' => $student->id,
            'estado' => 'activa',
        ]);
        $material = Material::create([
            'curso_id' => $course->id,
            'registrado_por' => $teacher->id,
            'titulo' => 'Microservicios',
            'tipo' => 'guia',
            'estado' => 'publicado',
        ]);

        return compact('teacher', 'student', 'course', 'material');
    }

    public function test_upload_indexes_real_text_into_fragments(): void
    {
        Storage::fake('local');
        $f = $this->setupFixture();
        $text = str_repeat('Los microservicios permiten el despliegue independiente de componentes distribuidos. ', 12);

        $this->actingAs($f['teacher'])->post(route('documentos.store', $f['material']), [
            'documento' => UploadedFile::fake()->createWithContent('guia.txt', $text),
        ])->assertRedirect();

        $this->assertDatabaseHas('versiones_material', [
            'material_id' => $f['material']->id,
            'estado_procesamiento' => 'listo',
        ]);
        $this->assertTrue(DB::table('fragmentos')->count() > 0);
    }

    public function test_query_without_matching_sources_does_not_fabricate_answer(): void
    {
        $f = $this->setupFixture();
        Http::fake();

        $this->actingAs($f['student'])->post(route('consultas.store'), [
            'curso_id' => $f['course']->id,
            'pregunta' => '¿Qué dicen los documentos sobre sistemas distribuidos?',
        ])->assertRedirect();

        $this->assertDatabaseHas('consultas', [
            'curso_id' => $f['course']->id,
            'estado' => 'sin_evidencia',
            'respuesta' => null,
        ]);
        Http::assertNothingSent();
    }

    public function test_ai_is_called_only_if_sources_exist_and_keeps_citations(): void
    {
        Storage::fake('local');
        $f = $this->setupFixture();
        $text = str_repeat('Los microservicios permiten despliegue independiente y escalabilidad distribuida. ', 14);

        $this->actingAs($f['teacher'])->post(route('documentos.store', $f['material']), [
            'documento' => UploadedFile::fake()->createWithContent('material.txt', $text),
        ])->assertRedirect();

        config()->set('services.edumentor_ai', [
            'provider' => 'gemini',
            'model' => 'gemini-2.5-flash',
            'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent',
            'api_key' => 'CLAVE_SOLO_PARA_TEST',
            'top_k' => 4,
            'timeout' => 30,
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'Los microservicios se despliegan de forma independiente [1].']],
                    ],
                ]],
            ], 200),
        ]);

        $this->actingAs($f['student'])->post(route('consultas.store'), [
            'curso_id' => $f['course']->id,
            'pregunta' => '¿Cómo se despliegan los microservicios?',
        ])->assertRedirect();

        $this->assertDatabaseHas('consultas', [
            'curso_id' => $f['course']->id,
            'estado' => 'respondida',
            'proveedor_ia' => 'Google Gemini API',
            'modelo_ia' => 'gemini-2.5-flash',
        ]);
        $this->assertSame(1, DB::table('consulta_fuentes')->count());
        Http::assertSentCount(1);
    }

    public function test_ai_provider_failure_registers_error_state_without_inventing_answer(): void
    {
        Storage::fake('local');
        $f = $this->setupFixture();
        $text = str_repeat('Los microservicios permiten despliegue independiente y escalabilidad distribuida. ', 14);

        $this->actingAs($f['teacher'])->post(route('documentos.store', $f['material']), [
            'documento' => UploadedFile::fake()->createWithContent('material.txt', $text),
        ])->assertRedirect();

        config()->set('services.edumentor_ai', [
            'provider' => 'gemini',
            'model' => 'gemini-2.5-flash',
            'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent',
            'api_key' => 'CLAVE_SOLO_PARA_TEST',
            'top_k' => 4,
            'timeout' => 30,
        ]);

        Http::fake(['*' => Http::response(['error' => 'quota'], 429)]);

        $this->actingAs($f['student'])->post(route('consultas.store'), [
            'curso_id' => $f['course']->id,
            'pregunta' => '¿Cómo se despliegan los microservicios?',
        ])->assertRedirect();

        $this->assertDatabaseHas('consultas', [
            'curso_id' => $f['course']->id,
            'estado' => 'error',
            'respuesta' => null,
        ]);
    }
}
