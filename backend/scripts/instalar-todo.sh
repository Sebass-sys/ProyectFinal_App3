#!/usr/bin/env bash
# Instala las dependencias (Composer) de cada microservicio
cd "$(dirname "$0")/.." || exit 1
for ms in ms-auth ms-conductores ms-vehiculos ms-rutas ms-viajes; do
  echo "=== composer install: $ms ==="
  (cd "$ms" && composer install --no-interaction) || exit 1
done
echo "Listo. Ahora importe los .sql de /database y ejecute scripts/iniciar-todo.sh"
