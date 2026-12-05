@echo off
REM Instala las dependencias (Composer) de cada microservicio
cd /d "%~dp0.."
for %%M in (ms-auth ms-conductores ms-vehiculos ms-rutas ms-viajes) do (
  echo === composer install: %%M ===
  pushd %%M
  call composer install --no-interaction
  popd
)
echo Listo. Ahora importe los .sql de la carpeta database y ejecute scripts\iniciar-todo.bat
pause
