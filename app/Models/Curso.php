<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Curso extends Model
{
    protected $table = 'cursos';

    public const CREATED_AT = 'creado_en';
    public const UPDATED_AT = 'actualizado_en';

    protected $fillable = ['docente_id', 'codigo', 'nombre', 'descripcion', 'estado'];

    public function docente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'docente_id');
    }

    public function materiales(): HasMany
    {
        return $this->hasMany(Material::class, 'curso_id');
    }

    public function estudiantes(): BelongsToMany
    {
        return $this->belongsToMany(Usuario::class, 'inscripciones', 'curso_id', 'estudiante_id')
            ->withPivot(['estado', 'inscrito_en']);
    }

    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class, 'curso_id');
    }

    public function preguntasBanco(): HasMany
    {
        return $this->hasMany(PreguntaBanco::class, 'curso_id');
    }
}
