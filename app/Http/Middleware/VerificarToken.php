<?php

namespace App\Http\Middleware;

use App\Http\Respuestas\RespuestaApi;
use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege las rutas privadas: exige un token válido.
 * Se acepta en la cabecera "Authorization: Bearer <token>", en la cabecera "X-API-TOKEN"
 * o como parámetro "?token=<token>". Sin sesiones: cada petición se valida por sí sola.
 */
class VerificarToken
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $plano = $request->bearerToken()
                ?? $request->header('X-API-TOKEN')
                ?? $request->query('token');

            if (! $plano) {
                return RespuestaApi::error('No autorizado: falta el token de acceso', 401);
            }

            $token = ApiToken::buscarValido($plano);

            if (! $token || ! $token->user) {
                return RespuestaApi::error('No autorizado: token no válido o caducado', 401);
            }

            $token->forceFill(['ultimo_uso' => now()])->save();

            // El usuario del token queda disponible como $request->user()
            $request->setUserResolver(fn () => $token->user);
            $request->attributes->set('api_token', $token);
        } catch (\Throwable $e) {
            return RespuestaApi::error('Error al verificar el token', 500);
        }

        return $next($request);
    }
}
