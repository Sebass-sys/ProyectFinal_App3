@echo off
REM Si "php" no se reconoce, agregue C:\xampp\php al PATH.
cd /d "%~dp0.."
start "ms-auth 8001"        cmd /k "cd ms-auth && php -S localhost:8001 -t public"
start "ms-conductores 8002" cmd /k "cd ms-conductores && php -S localhost:8002 -t public"
start "ms-vehiculos 8003"   cmd /k "cd ms-vehiculos && php -S localhost:8003 -t public"
start "ms-rutas 8004"       cmd /k "cd ms-rutas && php -S localhost:8004 -t public"
start "ms-viajes 8005"      cmd /k "cd ms-viajes && php -S localhost:8005 -t public"
echo Backend listo en los puertos 8001-8005
