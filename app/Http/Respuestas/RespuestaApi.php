<?php

namespace App\Http\Respuestas;

use Illuminate\Http\JsonResponse;

/**
 * Estructura JSON unificada de todas las respuestas de la API:
 * { "success": bool, "message": string, "data": mixed }
 */
class RespuestaApi
{
    public static function ok(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status, [], JSON_UNESCAPED_UNICODE);
    }

    public static function error(string $message, int $status = 400, mixed $data = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
        ], $status, [], JSON_UNESCAPED_UNICODE);
    }
}
