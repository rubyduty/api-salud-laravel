<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Respuestas\RespuestaApi;
use App\Models\Historial;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Gestión médica (requiere token + rol médico).
 */
class MedicoController extends Controller
{
    /** GET /api/pacientes — listado de pacientes */
    public function pacientes(): JsonResponse
    {
        try {
            $pacientes = User::where('rol', User::ROL_PACIENTE)->orderBy('name')->get()
                ->map(fn (User $u) => FichaPaciente::datosBasicos($u) + ['dni' => $u->dni])->values();

            return RespuestaApi::ok($pacientes, 'Listado de pacientes ('.$pacientes->count().')');
        } catch (\Throwable $e) {
            report($e);

            return RespuestaApi::error('Error interno al listar los pacientes', 500);
        }
    }

    /** GET /api/pacientes/{id} — ficha e historial completo de un paciente */
    public function ficha(int $id): JsonResponse
    {
        try {
            $paciente = $this->buscarPaciente($id);
            if (! $paciente) {
                return RespuestaApi::error('Paciente no encontrado', 404);
            }

            return RespuestaApi::ok(FichaPaciente::completa($paciente), 'Ficha completa del paciente');
        } catch (\Throwable $e) {
            report($e);

            return RespuestaApi::error('Error interno al consultar la ficha', 500);
        }
    }

    /** POST /api/pacientes/{id}/historial — añadir una entrada al historial */
    public function nuevaEntrada(Request $request, int $id): JsonResponse
    {
        try {
            $paciente = $this->buscarPaciente($id);
            if (! $paciente) {
                return RespuestaApi::error('Paciente no encontrado', 404);
            }

            $datos = $request->validate([
                'fecha' => ['nullable', 'date', 'before_or_equal:today'],
                'motivo' => ['nullable', 'string', 'max:255'],
                'diagnostico' => ['required', 'string', 'max:255'],
                'tratamiento' => ['required', 'string', 'max:2000'],
                'observaciones' => ['nullable', 'string', 'max:2000'],
            ]);

            $entrada = Historial::create($datos + [
                'fecha' => $datos['fecha'] ?? now()->toDateString(),
                'paciente_id' => $paciente->id,
                'medico_id' => $request->user()->id,
            ]);

            return RespuestaApi::ok(FichaPaciente::entrada($entrada->load('medico')), 'Entrada añadida al historial', 201);
        } catch (ValidationException $e) {
            return RespuestaApi::error('Datos de la entrada no válidos', 422, $e->errors());
        } catch (\Throwable $e) {
            report($e);

            return RespuestaApi::error('Error interno al añadir la entrada', 500);
        }
    }

    /** PATCH /api/pacientes/{id}/alergias — modificar las alergias de un paciente */
    public function actualizarAlergias(Request $request, int $id): JsonResponse
    {
        try {
            $paciente = $this->buscarPaciente($id);
            if (! $paciente) {
                return RespuestaApi::error('Paciente no encontrado', 404);
            }

            $datos = $request->validate([
                'alergias' => ['present', 'nullable', 'string', 'max:1000'],
            ]);

            $paciente->update(['alergias' => $datos['alergias']]);

            return RespuestaApi::ok(FichaPaciente::datosBasicos($paciente) + FichaPaciente::biometria($paciente), 'Alergias actualizadas');
        } catch (ValidationException $e) {
            return RespuestaApi::error('Datos de alergias no válidos', 422, $e->errors());
        } catch (\Throwable $e) {
            report($e);

            return RespuestaApi::error('Error interno al actualizar las alergias', 500);
        }
    }

    private function buscarPaciente(int $id): ?User
    {
        return User::where('id', $id)->where('rol', User::ROL_PACIENTE)->first();
    }
}
