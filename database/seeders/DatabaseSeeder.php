<?php
namespace Database\Seeders;

use App\Models\Curso;
use App\Models\Material;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local','testing')) {
            $this->command?->warn('No ejecutar el seeder con contraseñas demo en producción.');
            return;
        }
        // DATOS SINTÉTICOS DE DEMOSTRACIÓN. Cambiar/eliminar credenciales antes del despliegue.
        $docente = Usuario::firstOrCreate(['correo'=>'docente@edumentor.test'],[
            'nombres'=>'Lucía','apellidos'=>'Docente Demo',
            'password_hash'=>Hash::make('Demo2026!Segura'), 'rol'=>'docente','estado'=>'activo',
        ]);
        $estudiante = Usuario::firstOrCreate(['correo'=>'estudiante@edumentor.test'],[
            'nombres'=>'Carlos','apellidos'=>'Estudiante Demo',
            'password_hash'=>Hash::make('Demo2026!Segura'), 'rol'=>'estudiante','estado'=>'activo',
        ]);
        $curso = Curso::firstOrCreate(['codigo'=>'ADI-DEMO-01'],[
            'docente_id'=>$docente->id,'nombre'=>'Aplicaciones Distribuidas I',
            'descripcion'=>'Curso de demostración con datos sintéticos, Unidad III.','estado'=>'activo',
        ]);
        DB::table('inscripciones')->updateOrInsert([
            'curso_id'=>$curso->id,'estudiante_id'=>$estudiante->id,
        ],['estado'=>'activa']);
        // El banco no se usa como índice documental. Son dos entradas independientes.
        $indexer = new \App\Services\DocumentIndexer();
        foreach (['aula'=>'Aula Cóndor', 'guia'=>'Guía de sistemas distribuidos'] as $clave=>$titulo) {
            $material = Material::firstOrCreate(['curso_id'=>$curso->id,'titulo'=>$titulo],[
                'registrado_por'=>$docente->id,'descripcion'=>$clave==='aula'
                    ?'Reglas de préstamo del laboratorio. Caso ficticio para la práctica de recuperación.'
                    :'Lecturas sobre arquitectura, concurrencia, resiliencia y recuperación documental.',
                'tipo'=>'guia','unidad'=>'Unidad III','tema'=>'Laboratorio RAG','estado'=>'publicado',
            ]);
            if ($material->versiones()->exists()) continue;
            $texto=file_get_contents(base_path('experimento/'.$clave.'.txt'));
            $ruta='edumentor/demo/'.$clave.'.txt';
            if (!\Illuminate\Support\Facades\Storage::disk('local')->put($ruta,$texto)) {
                throw new \RuntimeException('No se pudo crear el archivo de demostración.');
            }
            DB::transaction(function () use ($material,$clave,$ruta,$texto,$indexer) {
                $v=$material->versiones()->create(['numero_version'=>1,'nombre_archivo'=>$clave.'.txt',
                    'ruta_privada'=>$ruta,'tipo_mime'=>'text/plain','tamano_bytes'=>strlen($texto),
                    'hash_sha256'=>hash('sha256',$texto),'estado_procesamiento'=>'listo','procesado_en'=>now()]);
                foreach ($indexer->chunks(trim($texto)) as $pos=>$fragmento) {
                    $v->fragmentos()->create(['orden'=>$pos+1,'texto'=>$fragmento]);
                }
            });
        }
        $casos=json_decode(file_get_contents(base_path('experimento/casos.json')),true,512,JSON_THROW_ON_ERROR);
        foreach($casos as $c) {
            $q=DB::table('preguntas_banco')->where('curso_id',$curso->id)->where('enunciado',$c['pregunta']);
            if (!$q->exists()) DB::table('preguntas_banco')->insert(['curso_id'=>$curso->id,'creado_por'=>$docente->id,
                'enunciado'=>$c['pregunta'],'respuesta_referencia'=>$c['referencia'].' ('.$c['pasaje'].')']);
        }
    }
}
