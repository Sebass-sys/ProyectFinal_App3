# ms-viajes

Microservicio de LogiTrans Express (Slim 4 + Eloquent). Puerto de desarrollo: **8005** · Base de datos: `logitrans_viajes`.

## Ejecutar
```bash
composer install
php -S localhost:8005 -t public
```
Configuración en `.env` (copie `.env.example`). Lee la BD de `ms-rutas` (`RUTAS_DB_DATABASE`) para validar la programación y actualizar su `estado`, y la de `ms-auth` para validar el token.

Todas las respuestas son JSON: `{"success": bool, "message": str, "data": ...}`. Los errores de validación devuelven HTTP 422 con `errors` por campo.
Los endpoints protegidos requieren la cabecera `Authorization: Bearer <token>` (si falta o es inválido: HTTP 401).

## Endpoints

El `{id}` es el **id de la programación** del viaje (creada en `ms-rutas`).

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/api/viajes/{id}/iniciar` | Inicia un viaje `programado` → `en_transito`. 409 si está cancelado o ya iniciado. |
| PATCH | `/api/viajes/{id}/estado` | Body `{ "estado": "en_transito|retrasado|finalizado|cancelado", "novedad"?: "..." }`. |
| POST | `/api/viajes/{id}/novedades` | Body `{ "tipo": "retraso|incidente|observacion|cambio_operativo", "descripcion": "..." }`. Un `retraso` con el viaje en tránsito lo pasa a `retrasado`. |
| POST | `/api/viajes/{id}/finalizar` | Finaliza el viaje. 409 si no ha sido iniciado. |
| GET | `/api/viajes/{id}/seguimiento` | Estado actual, historial y novedades del viaje. |
| GET | `/api/seguimientos` | Todos los registros de seguimiento. Filtros: `estado`, `programacion_viaje_id`. |

Transiciones permitidas: `programado → en_transito | cancelado`; `en_transito → retrasado | finalizado | cancelado`; `retrasado → en_transito | finalizado | cancelado`; `finalizado` y `cancelado` son finales. 404 si la programación no existe.
