<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    protected $table = 'materiales';
    public const CREATED_AT = 'creado_en';
    public const UPDATED_AT = 'actualizado_en';
    protected $fillable = ['curso_id','registrado_por','titulo','descripcion','tipo','unidad','tema','estado'];
    public function curso(): BelongsTo { return $this->belongsTo(Curso::class,'curso_id'); }
    public function autor(): BelongsTo { return $this->belongsTo(Usuario::class,'registrado_por'); }
    public function versiones(): HasMany { return $this->hasMany(VersionMaterial::class,'material_id'); }
}
