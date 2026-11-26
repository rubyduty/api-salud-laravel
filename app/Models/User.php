<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'dni', 'fecha_nacimiento', 'telefono', 'password', 'rol', 'peso', 'altura', 'alergias'])]
#[Hidden(['password', 'remember_token', 'email_verified_at'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROL_PACIENTE = 'paciente';
    public const ROL_MEDICO = 'medico';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'fecha_nacimiento' => 'date:Y-m-d',
            'password' => 'hashed',
            'peso' => 'float',
            'altura' => 'float',
        ];
    }

    public function esMedico(): bool
    {
        return $this->rol === self::ROL_MEDICO;
    }

    public function esPaciente(): bool
    {
        return $this->rol === self::ROL_PACIENTE;
    }

    /** Tokens de acceso a la API */
    public function tokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    /** Entradas del historial médico (como paciente) */
    public function historial(): HasMany
    {
        return $this->hasMany(Historial::class, 'paciente_id')->orderByDesc('fecha')->orderByDesc('id');
    }

    /** Entradas que ha escrito (como médico) */
    public function entradasEscritas(): HasMany
    {
        return $this->hasMany(Historial::class, 'medico_id');
    }

    /** Índice de masa corporal calculado a partir del peso y la altura */
    public function imc(): ?float
    {
        if (! $this->peso || ! $this->altura) {
            return null;
        }

        return round($this->peso / ($this->altura ** 2), 1);
    }
}
