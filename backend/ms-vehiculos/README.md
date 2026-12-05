# ms-vehiculos

Microservicio de LogiTrans Express (Slim 4 + Eloquent). Puerto de desarrollo: **8003** · Base de datos: `logitrans_vehiculos`.

## Ejecutar
```bash
composer install
php -S localhost:8003 -t public
```
Configuración en `.env` (copie `.env.example`). Requiere acceso de lectura a la BD de `ms-auth` (`AUTH_DB_DATABASE`) para validar el token.

Todas las respuestas son JSON: `{"success": bool, "message": str, "data": ...}`. Los errores de validación devuelven HTTP 422 con `errors` por campo.
Los endpoints protegidos requieren la cabecera `Authorization: Bearer <token>` (si falta o es inválido: HTTP 401).

## Endpoints

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/api/vehiculos` | Lista. Filtros: `placa`, `estado` (`disponible`, `en_ruta`, `mantenimiento`, `inactivo`), `tipo`. |
| GET | `/api/vehiculos/{id}` | Detalle. |
| POST | `/api/vehiculos` | Crea. Body: `placa, tipo_vehiculo, capacidad_carga (> 0), modelo, marca, estado?`. |
| PUT | `/api/vehiculos/{id}` | Edita capacidad, estado e información general. |
| PATCH | `/api/vehiculos/{id}/estado` | Body `{ "estado": "..." }`. |

Validaciones: placa no duplicada; capacidad mayor a cero.
