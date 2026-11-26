<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = ['user_id', 'token', 'ultimo_uso', 'expira_en'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'ultimo_uso' => 'datetime',
            'expira_en' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Crea un token nuevo para el usuario y devuelve el token en claro
     * (solo se muestra una vez; en la base de datos se guarda su hash).
     */
    public static function generarPara(User $user, int $horas = 24): string
    {
        $plano = Str::random(60);

        static::create([
            'user_id' => $user->id,
            'token' => hash('sha256', $plano),
            'expira_en' => now()->addHours($horas),
        ]);

        return $plano;
    }

    /** Busca un token válido (existe y no ha caducado) a partir del token en claro */
    public static function buscarValido(string $plano): ?self
    {
        return static::where('token', hash('sha256', $plano))
            ->where(fn ($q) => $q->whereNull('expira_en')->orWhere('expira_en', '>', now()))
            ->with('user')
            ->first();
    }
}
