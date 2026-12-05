#!/usr/bin/env bash
cd "$(dirname "$0")/.." || exit 1
pids=()
port=8001
for ms in ms-auth ms-conductores ms-vehiculos ms-rutas ms-viajes; do
  php -S localhost:$port -t "$ms/public" > /dev/null 2>&1 &
  pids+=($!)
  echo "$ms -> http://localhost:$port"
  port=$((port+1))
done
pids+=($!)
trap 'kill "${pids[@]}" 2>/dev/null; exit 0' INT TERM
wait
