# ms-conductores

Microservicio de LogiTrans Express (Slim 4 + Eloquent). Puerto de desarrollo: **8002** · Base de datos: `logitrans_conductores`.

## Ejecutar
```bash
composer install
php -S localhost:8002 -t public
```
Configuración en `.env` (copie `.env.example`). Requiere acceso de lectura a la BD de `ms-auth` (`AUTH_DB_DATABASE`) para validar el token.

Todas las respuestas son JSON: `{"success": bool, "message": str, "data": ...}`. Los errores de validación devuelven HTTP 422 con `errors` por campo.
Los endpoints protegidos requieren la cabecera `Authorization: Bearer <token>` (si falta o es inválido: HTTP 401).

## Endpoints

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/api/conductores` | Lista. Filtros: `documento`, `licencia`, `estado` (`disponible`, `en_ruta`, `inactivo`). |
| GET | `/api/conductores/{id}` | Detalle. |
| POST | `/api/conductores` | Crea. Body: `nombres, apellidos, documento, telefono, correo, numero_licencia, categoria_licencia, fecha_vencimiento_licencia (AAAA-MM-DD, futura), estado?`. |
| PUT | `/api/conductores/{id}` | Edita información personal, licencia y estado. |
| PATCH | `/api/conductores/{id}/estado` | Body `{ "estado": "disponible|en_ruta|inactivo" }`. |

Validaciones: documento, licencia y correo no duplicados; fecha de vencimiento válida y futura; correo con formato válido.
