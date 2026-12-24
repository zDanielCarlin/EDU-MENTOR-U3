<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Fragmento extends Model
{
    protected $table = 'fragmentos';
    public const CREATED_AT = 'creado_en';
    public const UPDATED_AT = null;
    protected $fillable = ['version_id','orden','texto','pagina_inicio','pagina_fin','id_vector_externo'];
    public function version(): BelongsTo { return $this->belongsTo(VersionMaterial::class,'version_id'); }
}
