"""Genera la colección y el entorno de Postman (formato v2.1) de la API de salud."""
import json, os, uuid

AQUI = os.path.dirname(os.path.abspath(__file__))

def tests(status, extra=''):
    return [
        f"pm.test('Código HTTP {status}', () => pm.response.to.have.status({status}));",
        "const j = pm.response.json();",
        "pm.test('JSON unificado (success, message, data)', () => { pm.expect(j).to.have.keys('success','message','data'); });",
        f"pm.test('success = {str(status < 400).lower()}', () => pm.expect(j.success).to.eql({str(status < 400).lower()}));",
    ] + ([extra] if extra else [])

def req(nombre, metodo, ruta, status, token=None, body=None, extra='', desc='', query=None, prerequest=None):
    headers = [{"key": "Accept", "value": "application/json"}]
    if body is not None:
        headers.append({"key": "Content-Type", "value": "application/json"})
    url = {"raw": "{{base_url}}" + ruta, "host": ["{{base_url}}"], "path": [p for p in ruta.strip('/').split('/')]}
    if query:
        url["raw"] += '?' + '&'.join(f"{k}={v}" for k, v in query)
        url["query"] = [{"key": k, "value": v} for k, v in query]
    item = {
        "name": nombre,
        "event": [{"listen": "test", "script": {"type": "text/javascript", "exec": tests(status, extra)}}],
        "request": {"method": metodo, "header": headers, "url": url, "description": desc},
    }
    if prerequest:
        item["event"].insert(0, {"listen": "prerequest", "script": {"type": "text/javascript", "exec": prerequest}})
    if token:
        item["request"]["auth"] = {"type": "bearer", "bearer": [{"key": "token", "value": "{{" + token + "}}", "type": "string"}]}
    else:
        item["request"]["auth"] = {"type": "noauth"}
    if body is not None:
        item["request"]["body"] = {"mode": "raw", "raw": json.dumps(body, ensure_ascii=False, indent=2), "options": {"raw": {"language": "json"}}}
    return item

coleccion = {
    "info": {
        "_postman_id": str(uuid.uuid4()),
        "name": "API Salud Laravel - Rubén Vallecillo Mateo",
        "description": "API de gestión de datos médicos (Laravel). Ejecutar en orden con el Collection Runner: los logins guardan los tokens en variables.\nUsuarios de prueba (contraseña: password): medico@salud.test, ana@salud.test, carlos@salud.test.",
        "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json",
    },
    "variable": [
        {"key": "token_paciente", "value": ""},
        {"key": "token_medico", "value": ""},
        {"key": "paciente_id", "value": ""},
        {"key": "email_nuevo", "value": ""},
    ],
    "item": [
        {"name": "1. Públicas (registro y login)", "item": [
            req("Registro de paciente", "POST", "/registro", 201,
                body={"name": "Lucía Romero", "email": "{{email_nuevo}}", "password": "password123", "password_confirmation": "password123",
                      "fecha_nacimiento": "2001-06-14", "peso": 58.4, "altura": 1.64, "alergias": "Polen"},
                prerequest=["pm.collectionVariables.set('email_nuevo', 'lucia' + Date.now() + '@salud.test');"],
                extra="pm.test('Se registra como paciente', () => pm.expect(j.data.usuario.rol).to.eql('paciente'));",
                desc="Alta pública: siempre crea pacientes."),
            req("Registro con datos no válidos (422)", "POST", "/registro", 422,
                body={"name": "", "email": "no-es-un-email", "password": "123"},
                extra="pm.test('Devuelve los errores de validación', () => pm.expect(j.data).to.have.property('email'));"),
            req("Login paciente (Ana)", "POST", "/login", 200,
                body={"email": "ana@salud.test", "password": "password"},
                extra="pm.test('Devuelve un token', () => pm.expect(j.data.token).to.be.a('string').and.have.length(60));\npm.collectionVariables.set('token_paciente', j.data.token);\npm.collectionVariables.set('paciente_id', j.data.usuario.id);"),
            req("Login médico", "POST", "/login", 200,
                body={"email": "medico@salud.test", "password": "password"},
                extra="pm.test('Rol médico', () => pm.expect(j.data.usuario.rol).to.eql('medico'));\npm.collectionVariables.set('token_medico', j.data.token);"),
            req("Login con contraseña incorrecta (401)", "POST", "/login", 401,
                body={"email": "ana@salud.test", "password": "incorrecta"}),
        ]},
        {"name": "2. Paciente (requiere token)", "item": [
            req("Consultar mis datos médicos e historial", "GET", "/mis-datos", 200, token="token_paciente",
                extra="pm.test('Incluye biometría e historial', () => { pm.expect(j.data).to.have.keys('paciente','biometria','historial'); pm.expect(j.data.historial).to.be.an('array'); });"),
            req("Consultar solo mi historial", "GET", "/mis-datos/historial", 200, token="token_paciente"),
            req("Actualizar mi peso y altura", "PATCH", "/mis-datos/biometria", 200, token="token_paciente",
                body={"peso": 61.8, "altura": 1.68},
                extra="pm.test('Peso actualizado', () => pm.expect(j.data.peso_kg).to.eql(61.8));"),
            req("Actualizar peso con valor no válido (422)", "PATCH", "/mis-datos/biometria", 422, token="token_paciente",
                body={"peso": -5}),
            req("Token enviado como parámetro ?token=", "GET", "/mis-datos", 200,
                query=[("token", "{{token_paciente}}")], desc="El middleware también acepta el token como parámetro."),
            req("Sin token (401)", "GET", "/mis-datos", 401),
            req("Token no válido (401)", "GET", "/mis-datos", 401, query=[("token", "token-inventado")]),
        ]},
        {"name": "3. Médico (requiere token + rol médico)", "item": [
            req("Listar pacientes", "GET", "/pacientes", 200, token="token_medico"),
            req("Ficha e historial completo de un paciente", "GET", "/pacientes/{{paciente_id}}", 200, token="token_medico",
                extra="pm.test('Ficha completa', () => pm.expect(j.data).to.have.keys('paciente','biometria','historial'));"),
            req("Añadir entrada al historial", "POST", "/pacientes/{{paciente_id}}/historial", 201, token="token_medico",
                body={"fecha": "2026-11-26", "motivo": "Tos persistente", "diagnostico": "Bronquitis aguda",
                      "tratamiento": "Reposo, hidratación y jarabe antitusivo 3 veces al día", "observaciones": "Volver si hay fiebre"},
                extra="pm.test('La entrada la firma el médico autenticado', () => pm.expect(j.data.medico.name).to.include('Laura'));"),
            req("Modificar alergias del paciente", "PATCH", "/pacientes/{{paciente_id}}/alergias", 200, token="token_medico",
                body={"alergias": "Penicilina, frutos secos"},
                extra="pm.test('Alergias actualizadas', () => pm.expect(j.data.alergias).to.eql('Penicilina, frutos secos'));"),
            req("Añadir entrada sin diagnóstico (422)", "POST", "/pacientes/{{paciente_id}}/historial", 422, token="token_medico",
                body={"tratamiento": "Reposo"}),
            req("Paciente inexistente (404)", "GET", "/pacientes/9999", 404, token="token_medico"),
            req("Un paciente intenta una ruta de médico (403)", "GET", "/pacientes/{{paciente_id}}", 403, token="token_paciente"),
            req("Ruta de médico sin token (401)", "PATCH", "/pacientes/{{paciente_id}}/alergias", 401, body={"alergias": "Ninguna"}),
        ]},
        {"name": "4. Cierre de sesión", "item": [
            req("Logout del paciente", "POST", "/logout", 200, token="token_paciente"),
            req("El token cerrado ya no sirve (401)", "GET", "/mis-datos", 401, token="token_paciente"),
        ]},
    ],
}

entorno = {
    "id": str(uuid.uuid4()),
    "name": "API Salud - local",
    "values": [{"key": "base_url", "value": "http://127.0.0.1:8000/api", "type": "default", "enabled": True}],
    "_postman_variable_scope": "environment",
}

json.dump(coleccion, open(os.path.join(AQUI, 'API Salud Laravel.postman_collection.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=2)
json.dump(entorno, open(os.path.join(AQUI, 'API Salud - local.postman_environment.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=2)
print('ok:', sum(len(f['item']) for f in coleccion['item']), 'peticiones')
