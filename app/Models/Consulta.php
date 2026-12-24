<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Consulta extends Model
{
    protected $table = 'consultas';

    public const CREATED_AT = 'consultado_en';
    public const UPDATED_AT = null;

    protected $fillable = [
        'curso_id', 'estudiante_id', 'pregunta', 'respuesta', 'estado',
        'proveedor_ia', 'modelo_ia', 'duracion_ms', 'detalle_error', 'respondido_en',
    ];

    protected $casts = ['respondido_en' => 'datetime'];

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'estudiante_id');
    }

    public function fuentes(): HasMany
    {
        return $this->hasMany(ConsultaFuente::class, 'consulta_id')->orderBy('orden_fuente');
    }

    public function valoracion(): HasOne
    {
        return $this->hasOne(Valoracion::class, 'consulta_id');
    }

    public function reportes(): HasMany
    {
        return $this->hasMany(Reporte::class, 'consulta_id')->orderByDesc('id');
    }
}
