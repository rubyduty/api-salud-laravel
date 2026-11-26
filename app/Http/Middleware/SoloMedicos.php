<?php

namespace App\Http\Middleware;

use App\Http\Respuestas\RespuestaApi;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe las rutas de gestión médica a usuarios con rol "medico".
 * Debe ir después de VerificarToken.
 */
class SoloMedicos
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (! $usuario) {
            return RespuestaApi::error('No autorizado: falta el token de acceso', 401);
        }

        if (! $usuario->esMedico()) {
            return RespuestaApi::error('Prohibido: esta acción solo está permitida a médicos', 403);
        }

        return $next($request);
    }
}
