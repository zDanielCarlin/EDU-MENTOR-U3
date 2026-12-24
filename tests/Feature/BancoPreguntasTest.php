<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Curso;
use App\Models\PreguntaBanco;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BancoPreguntasTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_crud_export_and_import_question_bank(): void
    {
        $doc = Usuario::create([
            'nombres' => 'Docente',
            'apellidos' => 'Banco',
            'correo' => 'banco@test.edu',
            'password_hash' => Hash::make('ClaveSegura2026'),
            'rol' => 'docente',
            'estado' => 'activo',
        ]);
        $curso = Curso::create([
            'docente_id' => $doc->id,
            'codigo' => 'BNC-01',
            'nombre' => 'Curso Banco',
            'estado' => 'activo',
        ]);

        // Alta vía API JSON
        $res = $this->actingAs($doc)->postJson(route('api.banco.store', $curso), [
            'enunciado' => '¿Qué garantiza la idempotencia en PUT?',
            'respuesta_referencia' => 'Repetir la petición deja el mismo estado.',
        ]);
        $res->assertCreated();
        $id = $res->json('data.id');

        // Exportación CSV
        $csv = $this->actingAs($doc)->get(route('banco.export', $curso));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));

        // Importación JSON
        $json = json_encode([
            ['pregunta' => '¿Qué hace un circuit breaker en microservicios?', 'referencia' => 'Detiene llamadas persistentes fallidas.'],
        ], JSON_THROW_ON_ERROR);
        $this->actingAs($doc)->post(route('banco.import', $curso), [
            'archivo' => UploadedFile::fake()->createWithContent('preguntas.json', $json),
        ])->assertRedirect(route('banco.index', $curso));

        $this->assertSame(2, PreguntaBanco::where('curso_id', $curso->id)->count());

        // Archivar y restaurar
        $this->actingAs($doc)->deleteJson(route('api.banco.destroy', [$curso, $id]))->assertOk();
        $this->assertSame('archivada', PreguntaBanco::findOrFail($id)->estado);
        $this->actingAs($doc)->patchJson(route('api.banco.restore', [$curso, $id]))->assertOk();
        $this->assertSame('activa', PreguntaBanco::findOrFail($id)->estado);
    }
}
