# ms-auth

Microservicio de LogiTrans Express (Slim 4 + Eloquent). Puerto de desarrollo: **8001** · Base de datos: `logitrans_auth`.

## Ejecutar
```bash
composer install
php -S localhost:8001 -t public
```
Configuración en `.env` (copie `.env.example`).

Todas las respuestas son JSON: `{"success": bool, "message": str, "data": ...}`. Los errores de validación devuelven HTTP 422 con `errors` por campo.
Los endpoints protegidos requieren la cabecera `Authorization: Bearer <token>` (si falta o es inválido: HTTP 401).

## Endpoints

| Método | Ruta | Auth | Descripción |
|---|---|---|---|
| POST | `/api/auth/login` | No | Body `{ "usuario": "admin" (o correo), "contrasena": "admin123" }`. Devuelve `token` y datos del usuario. 401 si las credenciales son incorrectas. |
| POST | `/api/auth/logout` | Sí | Invalida el token y marca `sesion_activa = false`. |
| GET | `/api/auth/validate` | Sí | Confirma que el token siga activo y devuelve el usuario. |
