<?php

namespace App\Http\Controllers\Api;

use App\Models\Historial;
use App\Models\User;

/**
 * Da formato a los datos de usuarios e historial para las respuestas JSON.
 */
class FichaPaciente
{
    public static function datosBasicos(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'rol' => $u->rol,
        ];
    }

    public static function biometria(User $u): array
    {
        return [
            'peso_kg' => $u->peso,
            'altura_m' => $u->altura,
            'imc' => $u->imc(),
            'alergias' => $u->alergias,
        ];
    }

    public static function entrada(Historial $h): array
    {
        return [
            'id' => $h->id,
            'fecha' => $h->fecha?->format('Y-m-d'),
            'motivo' => $h->motivo,
            'diagnostico' => $h->diagnostico,
            'tratamiento' => $h->tratamiento,
            'observaciones' => $h->observaciones,
            'medico' => $h->medico ? ['id' => $h->medico->id, 'name' => $h->medico->name] : null,
        ];
    }

    /** Ficha completa: datos personales, biometría e historial */
    public static function completa(User $u): array
    {
        $u->loadMissing('historial.medico');

        return [
            'paciente' => self::datosBasicos($u) + [
                'dni' => $u->dni,
                'fecha_nacimiento' => $u->fecha_nacimiento?->format('Y-m-d'),
                'telefono' => $u->telefono,
            ],
            'biometria' => self::biometria($u),
            'historial' => $u->historial->map(fn (Historial $h) => self::entrada($h))->values(),
        ];
    }
}
