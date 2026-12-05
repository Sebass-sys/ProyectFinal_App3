# ms-rutas

Microservicio de LogiTrans Express (Slim 4 + Eloquent). Puerto de desarrollo: **8004** · Base de datos: `logitrans_rutas`.

## Ejecutar
```bash
composer install
php -S localhost:8004 -t public
```
Configuración en `.env` (copie `.env.example`). Lee (solo lectura) las BD de `ms-auth`, `ms-conductores` y `ms-vehiculos` (variables `AUTH_DB_*`, `CONDUCTORES_DB_*`, `VEHICULOS_DB_*`).

Todas las respuestas son JSON: `{"success": bool, "message": str, "data": ...}`. Los errores de validación devuelven HTTP 422 con `errors` por campo.
Los endpoints protegidos requieren la cabecera `Authorization: Bearer <token>` (si falta o es inválido: HTTP 401).

## Endpoints

### Rutas
| Método | Ruta | Descripción |
|---|---|---|
| GET | `/api/rutas` | Lista. Filtros: `ciudad` (origen o destino), `origen`, `destino`. |
| GET | `/api/rutas/tiempos` | Tiempos estimados de todas las rutas. |
| GET | `/api/rutas/{id}` | Detalle. |
| POST | `/api/rutas` | Crea. Body: `ciudad_origen, ciudad_destino, distancia (> 0), tiempo_estimado, observaciones?`. 422 si la ruta ya existe. |
| PUT | `/api/rutas/{id}` | Edita `distancia`, `tiempo_estimado`, `observaciones`. |

### Programación de viajes
| Método | Ruta | Descripción |
|---|---|---|
| GET | `/api/programaciones` | Lista con conductor, vehículo y ruta anidados. Filtros: `conductor_id`, `vehiculo_id`, `estado`, `fecha` (fecha de salida AAAA-MM-DD). |
| GET | `/api/programaciones/{id}` | Detalle. |
| POST | `/api/programaciones` | Programa un viaje. Body: `conductor_id, vehiculo_id, ruta_id, fecha_salida, hora_salida (HH:MM), fecha_estimada_llegada, observaciones?`. |
| PUT | `/api/programaciones/{id}` | Reprograma (fechas, conductor, vehículo, observaciones). No permitido si el viaje está en tránsito, finalizado o cancelado (409). |

Validaciones: conductor no inactivo y con licencia vigente a la fecha de salida; vehículo que no esté en mantenimiento ni inactivo; llegada ≥ salida; disponibilidad de conductor y de vehículo (sin cruce de fechas con otros viajes programados, en tránsito o retrasados).
