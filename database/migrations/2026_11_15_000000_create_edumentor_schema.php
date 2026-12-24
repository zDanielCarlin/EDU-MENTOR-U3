<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Usar una base NUEVA: edumentor_unidad3. No ejecutar sobre Semana 6.
        Schema::create('usuarios', function (Blueprint $t) {
            $t->id(); $t->string('nombres',100); $t->string('apellidos',100);
            $t->string('correo',190)->unique(); $t->string('password_hash',255);
            $t->enum('rol',['docente','estudiante']);
            $t->enum('estado',['activo','inactivo'])->default('activo');
            $t->dateTime('creado_en')->useCurrent();
            $t->dateTime('actualizado_en')->useCurrent()->useCurrentOnUpdate();
            $t->index('rol');
        });
        Schema::create('cursos', function (Blueprint $t) {
            $t->id(); $t->foreignId('docente_id')->constrained('usuarios')->restrictOnDelete()->cascadeOnUpdate();
            $t->string('codigo',30)->unique(); $t->string('nombre',160);
            $t->text('descripcion')->nullable(); $t->enum('estado',['activo','archivado'])->default('activo');
            $t->dateTime('creado_en')->useCurrent(); $t->dateTime('actualizado_en')->useCurrent()->useCurrentOnUpdate();
            $t->index(['docente_id','estado']);
        });
        Schema::create('inscripciones', function (Blueprint $t) {
            $t->foreignId('curso_id')->constrained('cursos')->restrictOnDelete()->cascadeOnUpdate();
            $t->foreignId('estudiante_id')->constrained('usuarios')->restrictOnDelete()->cascadeOnUpdate();
            $t->enum('estado',['activa','inactiva'])->default('activa');
            $t->dateTime('inscrito_en')->useCurrent();
            $t->primary(['curso_id','estudiante_id']);
            $t->index(['estudiante_id','estado']);
        });
        Schema::create('materiales', function (Blueprint $t) {
            $t->id(); $t->foreignId('curso_id')->constrained('cursos')->restrictOnDelete()->cascadeOnUpdate();
            $t->foreignId('registrado_por')->constrained('usuarios')->restrictOnDelete()->cascadeOnUpdate();
            $t->string('titulo',200); $t->text('descripcion')->nullable();
            $t->enum('tipo',['separata','diapositivas','apuntes','guia','articulo','reglamento','otro'])->default('otro');
            $t->string('unidad',100)->nullable(); $t->string('tema',150)->nullable();
            $t->enum('estado',['borrador','publicado','archivado'])->default('borrador');
            $t->dateTime('creado_en')->useCurrent(); $t->dateTime('actualizado_en')->useCurrent()->useCurrentOnUpdate();
            $t->index(['curso_id','estado']);
        });
        Schema::create('versiones_material', function (Blueprint $t) {
            $t->id(); $t->foreignId('material_id')->constrained('materiales')->restrictOnDelete()->cascadeOnUpdate();
            $t->unsignedInteger('numero_version'); $t->string('nombre_archivo');
            $t->string('ruta_privada',500); $t->string('tipo_mime',120); $t->unsignedBigInteger('tamano_bytes');
            $t->char('hash_sha256',64);
            $t->enum('estado_procesamiento',['pendiente','procesando','listo','error'])->default('pendiente');
            $t->string('detalle_error',500)->nullable(); $t->dateTime('creado_en')->useCurrent();
            $t->dateTime('procesado_en')->nullable(); $t->unique(['material_id','numero_version']);
            $t->index('estado_procesamiento');
        });
        Schema::create('fragmentos', function (Blueprint $t) {
            $t->id(); $t->foreignId('version_id')->constrained('versiones_material')->restrictOnDelete()->cascadeOnUpdate();
            $t->unsignedInteger('orden'); $t->mediumText('texto');
            $t->unsignedInteger('pagina_inicio')->nullable(); $t->unsignedInteger('pagina_fin')->nullable();
            $t->string('id_vector_externo',190)->nullable()->unique();
            $t->dateTime('creado_en')->useCurrent(); $t->unique(['version_id','orden']);
        });
        Schema::create('preguntas_banco', function (Blueprint $t) {
            $t->id(); $t->foreignId('curso_id')->constrained('cursos')->restrictOnDelete()->cascadeOnUpdate();
            $t->foreignId('creado_por')->constrained('usuarios')->restrictOnDelete()->cascadeOnUpdate();
            $t->text('enunciado'); $t->text('respuesta_referencia')->nullable();
            $t->enum('estado',['activa','archivada'])->default('activa'); $t->dateTime('creado_en')->useCurrent();
            $t->index(['curso_id','estado']);
        });
        Schema::create('consultas', function (Blueprint $t) {
            $t->id(); $t->foreignId('curso_id')->constrained('cursos')->restrictOnDelete()->cascadeOnUpdate();
            $t->foreignId('estudiante_id')->constrained('usuarios')->restrictOnDelete()->cascadeOnUpdate();
            $t->text('pregunta'); $t->mediumText('respuesta')->nullable();
            $t->enum('estado',['pendiente','respondida','sin_evidencia','error'])->default('pendiente');
            $t->string('proveedor_ia',100)->nullable(); $t->string('modelo_ia',120)->nullable();
            $t->unsignedInteger('duracion_ms')->nullable(); $t->string('detalle_error',500)->nullable();
            $t->dateTime('consultado_en')->useCurrent(); $t->dateTime('respondido_en')->nullable();
            $t->index(['curso_id','consultado_en']); $t->index(['estudiante_id','consultado_en']);
        });
        Schema::create('consulta_fuentes', function (Blueprint $t) {
            $t->id(); $t->foreignId('consulta_id')->constrained('consultas')->restrictOnDelete()->cascadeOnUpdate();
            $t->foreignId('fragmento_id')->constrained('fragmentos')->restrictOnDelete()->cascadeOnUpdate();
            $t->unsignedSmallInteger('orden_fuente'); $t->text('extracto_utilizado');
            $t->dateTime('registrado_en')->useCurrent();
            $t->unique(['consulta_id','fragmento_id']); $t->unique(['consulta_id','orden_fuente']);
        });
        Schema::create('valoraciones', function (Blueprint $t) {
            $t->id(); $t->foreignId('consulta_id')->constrained('consultas')->restrictOnDelete()->cascadeOnUpdate()->unique();
            $t->enum('utilidad',['util','parcialmente_util','no_util']); $t->string('comentario',500)->nullable();
            $t->dateTime('creado_en')->useCurrent();
        });
        Schema::create('reportes', function (Blueprint $t) {
            $t->id(); $t->foreignId('consulta_id')->constrained('consultas')->restrictOnDelete()->cascadeOnUpdate();
            $t->enum('motivo',['informacion_incorrecta','informacion_incompleta','fuente_no_relacionada','respuesta_no_sustentada']);
            $t->text('detalle')->nullable(); $t->enum('estado',['pendiente','revisado','resuelto'])->default('pendiente');
            $t->dateTime('creado_en')->useCurrent(); $t->dateTime('actualizado_en')->useCurrent()->useCurrentOnUpdate();
            $t->index('estado');
        });
        if (DB::getDriverName()==='mysql') {
            DB::statement('ALTER TABLE fragmentos ADD FULLTEXT INDEX ft_fragmentos_texto (texto)');
            DB::statement('ALTER TABLE versiones_material ADD CONSTRAINT chk_versiones_numero CHECK (numero_version > 0)');
            DB::statement('ALTER TABLE versiones_material ADD CONSTRAINT chk_versiones_tamano CHECK (tamano_bytes > 0)');
            DB::statement('ALTER TABLE fragmentos ADD CONSTRAINT chk_fragmentos_orden CHECK (orden > 0)');
            DB::statement('ALTER TABLE fragmentos ADD CONSTRAINT chk_fragmentos_paginas CHECK ((pagina_inicio IS NULL AND pagina_fin IS NULL) OR (pagina_inicio IS NOT NULL AND pagina_inicio > 0 AND (pagina_fin IS NULL OR pagina_fin >= pagina_inicio)))');
            DB::statement('ALTER TABLE consulta_fuentes ADD CONSTRAINT chk_fuentes_orden CHECK (orden_fuente > 0)');
        }
    }

    public function down(): void
    {
        foreach (['reportes','valoraciones','consulta_fuentes','consultas','preguntas_banco',
            'fragmentos','versiones_material','materiales','inscripciones','cursos','usuarios'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
