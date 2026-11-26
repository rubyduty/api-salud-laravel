# API Salud — Laravel

API REST que simula la gestión de datos médicos de un servicio público de salud. Autenticación por **token propio** (sin sesiones), **middlewares** de token y de rol, y respuestas en un **JSON unificado**. Todos los endpoints se prueban con **Postman** (colección incluida en [`postman/`](postman)).

Autor: **Rubén Vallecillo Mateo** · 2º ASIR

## Requisitos

- PHP 8.3 o superior (con `pdo_sqlite`)
- Composer
- Postman (o Newman para lanzarla desde la terminal)

## Instalación

```bash
git clone https://github.com/rubyduty/api-salud-laravel.git
cd api-salud-laravel
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed      # si pregunta por crear database/database.sqlite, responder "yes"
php artisan serve               # http://127.0.0.1:8000
```

En Windows, `copy .env.example .env` en lugar de `cp`.

## Usuarios de prueba (seeder)

Todos tienen la contraseña `password`.

| Rol | Nombre | Email |
|---|---|---|
| Médico | Dra. Laura Martín | `medico@salud.test` |
| Paciente | Ana García López | `ana@salud.test` |
| Paciente | Carlos Pérez Ruiz | `carlos@salud.test` |

Cada paciente tiene peso, altura, alergias y dos entradas en su historial médico.

## Base de datos

| Tabla | Contenido |
|---|---|
| `users` | Datos básicos (nombre, email, DNI, fecha de nacimiento, teléfono), **rol** (`paciente` / `medico`) y datos biométricos (**peso**, **altura**, **alergias**) |
| `api_tokens` | Tokens de acceso de cada usuario. Se guarda el **hash SHA-256** del token, nunca el token en claro. Caducan a las 24 h |
| `historiales` | Entradas del historial médico: paciente, médico, fecha, motivo, diagnóstico, tratamiento y observaciones |

## Autenticación

1. `POST /api/login` con email y contraseña válidos devuelve un **token único**.
2. En las rutas privadas, el token se envía de cualquiera de estas formas:
   - cabecera `Authorization: Bearer <token>`
   - cabecera `X-API-TOKEN: <token>`
   - parámetro `?token=<token>`
3. **Middleware `token`** (`app/Http/Middleware/VerificarToken.php`): si falta el token o no es válido, responde `401` en JSON.
4. **Middleware `medico`** (`app/Http/Middleware/SoloMedicos.php`): si el usuario es paciente, responde `403` en JSON.

## Endpoints (`routes/api.php`)

| Método | Ruta | Acceso | Descripción |
|---|---|---|---|
| POST | `/api/registro` | Público | Alta de un paciente |
| POST | `/api/login` | Público | Devuelve el token |
| POST | `/api/logout` | Token | Invalida el token usado |
| GET | `/api/mis-datos` | Token | Datos médicos del usuario: ficha, biometría (con IMC) e historial |
| GET | `/api/mis-datos/historial` | Token | Solo el historial médico |
| PATCH | `/api/mis-datos/biometria` | Token | Actualizar peso y/o altura |
| GET | `/api/pacientes` | Token + médico | Listado de pacientes |
| GET | `/api/pacientes/{id}` | Token + médico | Ficha e historial completo de un paciente |
| POST | `/api/pacientes/{id}/historial` | Token + médico | Añadir una entrada al historial |
| PATCH | `/api/pacientes/{id}/alergias` | Token + médico | Modificar las alergias |

## Formato de respuesta

Todos los controladores usan `try/catch` y responden siempre con la misma estructura (`app/Http/Respuestas/RespuestaApi.php`):

```json
{
  "success": true,
  "message": "Datos médicos del paciente",
  "data": { "...": "..." }
}
```

Los errores usan la misma estructura con `success: false`: `401` sin token o token no válido, `403` rol no permitido, `404` no encontrado, `422` validación y `500` error interno. Las rutas inexistentes también responden así.

## Pruebas con Postman

En [`postman/`](postman) están:

- `API Salud Laravel.postman_collection.json` — **22 peticiones** con tests automáticos (código HTTP y estructura JSON), agrupadas en: Públicas, Paciente, Médico y Cierre de sesión. Incluye los casos de error (401, 403, 404, 422).
- `API Salud - local.postman_environment.json` — entorno con `base_url = http://127.0.0.1:8000/api`.

**Uso:** en Postman, *Import* → los dos archivos → elegir el entorno «API Salud - local» → *Run collection*. Los logins guardan los tokens en variables, así que la colección se ejecuta entera en orden.

Desde la terminal, con Newman:

```bash
npx newman run "postman/API Salud Laravel.postman_collection.json" -e "postman/API Salud - local.postman_environment.json"
```

Resultado: 22 peticiones y 75 comprobaciones, sin fallos.
