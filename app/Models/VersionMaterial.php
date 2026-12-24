<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class VersionMaterial extends Model
{
    protected $table = 'versiones_material';
    public const CREATED_AT = 'creado_en';
    public const UPDATED_AT = null;
    protected $fillable = ['material_id','numero_version','nombre_archivo','ruta_privada','tipo_mime','tamano_bytes','hash_sha256','estado_procesamiento','detalle_error','procesado_en'];
    public function material(): BelongsTo { return $this->belongsTo(Material::class,'material_id'); }
    public function fragmentos(): HasMany { return $this->hasMany(Fragmento::class,'version_id'); }
}
