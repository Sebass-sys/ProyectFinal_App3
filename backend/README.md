# LogiTrans Express – Backend (microservicios)

PHP 8.1+ · Slim 4 · Eloquent ORM · MySQL. Un microservicio por carpeta, cada uno con su base de datos.

| Servicio | Puerto | Base de datos |
|---|---|---|
| ms-auth | 8001 | logitrans_auth |
| ms-conductores | 8002 | logitrans_conductores |
| ms-vehiculos | 8003 | logitrans_vehiculos |
| ms-rutas | 8004 | logitrans_rutas |
| ms-viajes | 8005 | logitrans_viajes |

## Ejecutar
1. Importar los `.sql` de `database/` en MySQL.
2. `scripts/instalar-todo.bat` (o `.sh`) → corre `composer install` en cada servicio.
3. Ajustar `DB_USERNAME` / `DB_PASSWORD` en el `.env` de cada servicio si es necesario.
4. `scripts/iniciar-todo.bat` (o `.sh`) → levanta los 5 servicios.

Usuarios de prueba: `admin / admin123`, `logistica / logistica123`.
La documentación de los endpoints está en el `README.md` de cada microservicio.
