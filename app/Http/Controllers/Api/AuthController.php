<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Respuestas\RespuestaApi;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * POST /api/registro — alta pública de pacientes.
     * (Los médicos los da de alta el servicio de salud: en este proyecto, el seeder).
     */
    public function registro(Request $request): JsonResponse
    {
        try {
            $datos = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
                'dni' => ['nullable', 'string', 'size:9', 'unique:users,dni'],
                'fecha_nacimiento' => ['nullable', 'date', 'before:today'],
                'telefono' => ['nullable', 'string', 'max:20'],
                'peso' => ['nullable', 'numeric', 'between:1,500'],
                'altura' => ['nullable', 'numeric', 'between:0.3,2.6'],
                'alergias' => ['nullable', 'string', 'max:1000'],
            ]);

            $usuario = User::create($datos + ['rol' => User::ROL_PACIENTE]);

            return RespuestaApi::ok([
                'usuario' => FichaPaciente::datosBasicos($usuario),
            ], 'Paciente registrado correctamente', 201);
        } catch (ValidationException $e) {
            return RespuestaApi::error('Datos de registro no válidos', 422, $e->errors());
        } catch (\Throwable $e) {
            report($e);

            return RespuestaApi::error('Error interno al registrar el usuario', 500);
        }
    }

    /**
     * POST /api/login — devuelve un token único si las credenciales son válidas.
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $datos = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);

            $usuario = User::where('email', $datos['email'])->first();

            if (! $usuario || ! Hash::check($datos['password'], $usuario->password)) {
                return RespuestaApi::error('Credenciales incorrectas', 401);
            }

            $token = ApiToken::generarPara($usuario);

            return RespuestaApi::ok([
                'token' => $token,
                'tipo' => 'Bearer',
                'caduca_en_horas' => 24,
                'usuario' => FichaPaciente::datosBasicos($usuario),
            ], 'Inicio de sesión correcto');
        } catch (ValidationException $e) {
            return RespuestaApi::error('Datos de acceso no válidos', 422, $e->errors());
        } catch (\Throwable $e) {
            report($e);

            return RespuestaApi::error('Error interno al iniciar sesión', 500);
        }
    }

    /**
     * POST /api/logout — invalida el token usado en la petición.
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $request->attributes->get('api_token')?->delete();

            return RespuestaApi::ok(null, 'Sesión cerrada: el token ya no es válido');
        } catch (\Throwable $e) {
            report($e);

            return RespuestaApi::error('Error interno al cerrar la sesión', 500);
        }
    }
}
