<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Usuario extends Authenticatable
{
    use Notifiable;
    protected $table = 'usuarios';
    public const CREATED_AT = 'creado_en';
    public const UPDATED_AT = 'actualizado_en';
    protected $fillable = ['nombres','apellidos','correo','password_hash','rol','estado'];
    protected $hidden = ['password_hash'];
    protected $casts = ['password_hash'=>'hashed'];
    public function getAuthPasswordName(): string { return 'password_hash'; }
    public function getAuthPassword(): string { return $this->password_hash; }
    public function getEmailForPasswordReset(): string { return $this->correo; }
    public function getNameAttribute(): string { return trim($this->nombres.' '.$this->apellidos); }
    public function cursosDocente(): HasMany { return $this->hasMany(Curso::class,'docente_id'); }
    public function cursosInscritos(): BelongsToMany
    {
        return $this->belongsToMany(Curso::class,'inscripciones','estudiante_id','curso_id')
            ->withPivot(['estado','inscrito_en']);
    }
}
