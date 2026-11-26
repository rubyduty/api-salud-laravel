<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Respuestas\RespuestaApi;
use App\Models\Historial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Rutas del propio usuario (requieren token).
 */
class PacienteController extends Controller
{
    /** GET /api/mis-datos — ficha médica completa del usuario autenticado */
    public function misDatos(Request $request): JsonResponse
    {
        try {
            return RespuestaApi::ok(FichaPaciente::completa($request->user()), 'Datos médicos del paciente');
        } catch (\Throwable $e) {
            report($e);

            return RespuestaApi::error('Error interno al consultar los datos médicos', 500);
        }
    }

    /** GET /api/mis-datos/historial — solo el historial médico */
    public function miHistorial(Request $request): JsonResponse
    {
        try {
            $historial = $request->user()->historial()->with('medico')->get()
                ->map(fn (Historial $h) => FichaPaciente::entrada($h))->values();

            return RespuestaApi::ok($historial, 'Historial médico ('.$historial->count().' entradas)');
        } catch (\Throwable $e) {
            report($e);

            return RespuestaApi::error('Error interno al consultar el historial', 500);
        }
    }

    /** PATCH /api/mis-datos/biometria — actualizar peso y/o altura */
    public function actualizarBiometria(Request $request): JsonResponse
    {
        try {
            $datos = $request->validate([
                'peso' => ['required_without:altura', 'numeric', 'between:1,500'],
                'altura' => ['required_without:peso', 'numeric', 'between:0.3,2.6'],
            ]);

            $usuario = $request->user();
            $usuario->update($datos);

            return RespuestaApi::ok(FichaPaciente::biometria($usuario->fresh()), 'Datos biométricos actualizados');
        } catch (ValidationException $e) {
            return RespuestaApi::error('Datos biométricos no válidos', 422, $e->errors());
        } catch (\Throwable $e) {
            report($e);

            return RespuestaApi::error('Error interno al actualizar los datos biométricos', 500);
        }
    }
}
