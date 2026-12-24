<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ConsultaFuente extends Model
{
    protected $table='consulta_fuentes';
    public const CREATED_AT='registrado_en';
    public const UPDATED_AT=null;
    protected $fillable=['consulta_id','fragmento_id','orden_fuente','extracto_utilizado'];
    public function fragmento(): BelongsTo { return $this->belongsTo(Fragmento::class,'fragmento_id'); }
}
