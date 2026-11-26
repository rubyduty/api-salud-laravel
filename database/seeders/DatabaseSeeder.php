<?php

namespace Database\Seeders;

use App\Models\Historial;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos de prueba: 1 médico y 2 pacientes, con historial médico.
     * Contraseña de todos los usuarios: "password".
     */
    public function run(): void
    {
        $medico = User::create([
            'name' => 'Dra. Laura Martín',
            'email' => 'medico@salud.test',
            'dni' => '11111111H',
            'fecha_nacimiento' => '1980-04-12',
            'telefono' => '600111111',
            'password' => 'password',
            'rol' => User::ROL_MEDICO,
        ]);

        $ana = User::create([
            'name' => 'Ana García López',
            'email' => 'ana@salud.test',
            'dni' => '22222222J',
            'fecha_nacimiento' => '1995-09-03',
            'telefono' => '600222222',
            'password' => 'password',
            'rol' => User::ROL_PACIENTE,
            'peso' => 62.5,
            'altura' => 1.68,
            'alergias' => 'Penicilina',
        ]);

        $carlos = User::create([
            'name' => 'Carlos Pérez Ruiz',
            'email' => 'carlos@salud.test',
            'dni' => '33333333P',
            'fecha_nacimiento' => '1988-01-25',
            'telefono' => '600333333',
            'password' => 'password',
            'rol' => User::ROL_PACIENTE,
            'peso' => 81.0,
            'altura' => 1.79,
            'alergias' => null,
        ]);

        $entradas = [
            [$ana, '2026-09-15', 'Fiebre y dolor de garganta', 'Faringitis aguda', 'Ibuprofeno 600 mg cada 8 h durante 5 días', 'Evitar amoxicilina por alergia a penicilina'],
            [$ana, '2026-10-20', 'Revisión', 'Faringitis resuelta', 'Sin tratamiento', null],
            [$carlos, '2026-08-02', 'Dolor lumbar tras esfuerzo', 'Lumbalgia mecánica', 'Paracetamol 1 g cada 8 h y reposo relativo 3 días', 'Recomendada fisioterapia si persiste'],
            [$carlos, '2026-11-05', 'Análisis de rutina', 'Colesterol LDL ligeramente elevado', 'Dieta baja en grasas saturadas y ejercicio', 'Repetir analítica en 6 meses'],
        ];

        foreach ($entradas as [$paciente, $fecha, $motivo, $diagnostico, $tratamiento, $observaciones]) {
            Historial::create([
                'paciente_id' => $paciente->id,
                'medico_id' => $medico->id,
                'fecha' => $fecha,
                'motivo' => $motivo,
                'diagnostico' => $diagnostico,
                'tratamiento' => $tratamiento,
                'observaciones' => $observaciones,
            ]);
        }
    }
}
