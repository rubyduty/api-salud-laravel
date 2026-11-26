<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MedicoController;
use App\Http\Controllers\Api\PacienteController;
use Illuminate\Support\Facades\Route;

// ---------- Públicas ----------
Route::post('/registro', [AuthController::class, 'registro']);
Route::post('/login', [AuthController::class, 'login']);

// ---------- Privadas (token) ----------
Route::middleware('token')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Paciente: sus propios datos
    Route::get('/mis-datos', [PacienteController::class, 'misDatos']);
    Route::get('/mis-datos/historial', [PacienteController::class, 'miHistorial']);
    Route::patch('/mis-datos/biometria', [PacienteController::class, 'actualizarBiometria']);

    // Médico: gestión de pacientes (token + rol médico)
    Route::middleware('medico')->group(function () {
        Route::get('/pacientes', [MedicoController::class, 'pacientes']);
        Route::get('/pacientes/{id}', [MedicoController::class, 'ficha'])->whereNumber('id');
        Route::post('/pacientes/{id}/historial', [MedicoController::class, 'nuevaEntrada'])->whereNumber('id');
        Route::patch('/pacientes/{id}/alergias', [MedicoController::class, 'actualizarAlergias'])->whereNumber('id');
    });
});
