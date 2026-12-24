<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\Usuario;

Artisan::command('edumentor:create-teacher', function () {
    $this->info('Crear cuenta DOCENTE (solo administradores con acceso a la terminal).');
    $nombre = $this->ask('Nombres');
    $apellidos = $this->ask('Apellidos');
    $correo = $this->ask('Correo electrónico');
    $clave = $this->secret('Contraseña (mínimo 10 caracteres)');
    $datos = compact('nombre', 'apellidos', 'correo', 'clave');
    $v = Validator::make($datos, [
        'nombre'=>'required|string|max:100','apellidos'=>'required|string|max:100',
        'correo'=>'required|email|max:190|unique:usuarios,correo',
        'clave'=>'required|string|min:10',
    ]);
    if ($v->fails()) { $this->error($v->errors()->first()); return 1; }
    Usuario::create(['nombres'=>$nombre,'apellidos'=>$apellidos,'correo'=>$correo,
        'password_hash'=>Hash::make($clave),'rol'=>'docente','estado'=>'activo']);
    $this->info('Docente creado correctamente.'); return 0;
})->purpose('Crear una cuenta docente segura sin habilitar autoasignación de roles');
