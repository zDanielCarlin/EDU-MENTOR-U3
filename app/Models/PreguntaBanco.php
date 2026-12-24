<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreguntaBanco extends Model
{
    protected $table = 'preguntas_banco';

    public const CREATED_AT = 'creado_en';
    public const UPDATED_AT = null;

    protected $fillable = ['enunciado', 'respuesta_referencia'];
    protected $attributes = ['estado' => 'activa'];

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }
}
