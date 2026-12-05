<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\ApiException;
use App\Helpers\ApiResponse;
use App\Helpers\Validator;
use App\Models\ConductorRef;
use App\Models\Programacion;
use App\Models\Ruta;
use App\Models\VehiculoRef;
use Illuminate\Support\Collection;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ProgramacionController
{
    private const REQUIRED = [
        'conductor_id', 'vehiculo_id', 'ruta_id',
        'fecha_salida', 'hora_salida', 'fecha_estimada_llegada',
    ];

    /** GET /api/programaciones?conductor_id=&vehiculo_id=&estado=&fecha= */
    public function index(Request $request, Response $response): Response
    {
        $f = $request->getQueryParams();
        $query = Programacion::query()->orderByDesc('fecha_salida')->orderByDesc('hora_salida');

        if (!empty($f['conductor_id'])) {
            $query->where('conductor_id', (int) $f['conductor_id']);
        }
        if (!empty($f['vehiculo_id'])) {
            $query->where('vehiculo_id', (int) $f['vehiculo_id']);
        }
        if (!empty($f['estado'])) {
            $query->where('estado', $f['estado']);
        }
        if (!empty($f['fecha'])) {
            $query->where('fecha_salida', $f['fecha']);
        }

        return ApiResponse::success($response, $this->presentar($query->get()), 'Programación de viajes');
    }

    /** GET /api/programaciones/{id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        $p = Programacion::findOrFail($args['id']);
        return ApiResponse::success($response, $this->presentar(collect([$p]))->first());
    }

    /** POST /api/programaciones */
    public function store(Request $request, Response $response): Response
    {
        $data = Validator::body($request);
        $this->validar($data, null);

        $p = Programacion::create([
            'conductor_id' => (int) $data['conductor_id'],
            'vehiculo_id' => (int) $data['vehiculo_id'],
            'ruta_id' => (int) $data['ruta_id'],
            'fecha_salida' => $data['fecha_salida'],
            'hora_salida' => $this->hora($data['hora_salida']),
            'fecha_estimada_llegada' => $data['fecha_estimada_llegada'],
            'observaciones' => $data['observaciones'] ?? null,
            'estado' => 'programado',
        ]);

        return ApiResponse::success($response, $this->presentar(collect([$p->fresh()]))->first(), 'Viaje programado correctamente', 201);
    }

    /** PUT /api/programaciones/{id} — reprogramar (fechas, conductor, vehículo, observaciones) */
    public function update(Request $request, Response $response, array $args): Response
    {
        $p = Programacion::findOrFail($args['id']);

        if (in_array($p->estado, ['finalizado', 'cancelado', 'en_transito'], true)) {
            throw new ApiException("No se puede reprogramar un viaje en estado '{$p->estado}'", 409);
        }

        $actual = [
            'conductor_id' => $p->conductor_id,
            'vehiculo_id' => $p->vehiculo_id,
            'ruta_id' => $p->ruta_id,
            'fecha_salida' => $p->fecha_salida->format('Y-m-d'),
            'hora_salida' => $p->hora_salida,
            'fecha_estimada_llegada' => $p->fecha_estimada_llegada->format('Y-m-d'),
            'observaciones' => $p->observaciones,
        ];
        $data = array_merge($actual, Validator::body($request));
        $data['ruta_id'] = $p->ruta_id; // la ruta no se reprograma
        $this->validar($data, $p->id);

        $p->update([
            'conductor_id' => (int) $data['conductor_id'],
            'vehiculo_id' => (int) $data['vehiculo_id'],
            'fecha_salida' => $data['fecha_salida'],
            'hora_salida' => $this->hora($data['hora_salida']),
            'fecha_estimada_llegada' => $data['fecha_estimada_llegada'],
            'observaciones' => $data['observaciones'] ?? null,
        ]);

        return ApiResponse::success($response, $this->presentar(collect([$p->fresh()]))->first(), 'Viaje reprogramado correctamente');
    }

    // ------------------------------------------------------------------ helpers

    private function hora(string $h): string
    {
        return strlen($h) === 5 ? $h . ':00' : $h;
    }

    private function validar(array $data, ?int $ignoreId): void
    {
        $errors = Validator::required($data, self::REQUIRED);

        foreach (['fecha_salida', 'fecha_estimada_llegada'] as $campo) {
            if (!isset($errors[$campo]) && !Validator::isDate((string) $data[$campo])) {
                $errors[$campo] = 'Fecha inválida (use AAAA-MM-DD)';
            }
        }
        if (!isset($errors['hora_salida']) && !Validator::isTime((string) $data['hora_salida'])) {
            $errors['hora_salida'] = 'Hora inválida (use HH:MM)';
        }
        if (!$errors && $data['fecha_estimada_llegada'] < $data['fecha_salida']) {
            $errors['fecha_estimada_llegada'] = 'La llegada no puede ser anterior a la salida';
        }

        $conductor = $vehiculo = null;

        if (!isset($errors['ruta_id']) && !Ruta::whereKey($data['ruta_id'])->exists()) {
            $errors['ruta_id'] = 'La ruta no existe';
        }
        if (!isset($errors['conductor_id'])) {
            $conductor = ConductorRef::find($data['conductor_id']);
            if (!$conductor) {
                $errors['conductor_id'] = 'El conductor no existe';
            } elseif ($conductor->estado === 'inactivo') {
                $errors['conductor_id'] = 'No se puede programar un conductor inactivo';
            } elseif (!isset($errors['fecha_salida']) && $conductor->fecha_vencimiento_licencia->format('Y-m-d') < $data['fecha_salida']) {
                $errors['conductor_id'] = 'La licencia del conductor vence antes de la fecha de salida ('
                    . $conductor->fecha_vencimiento_licencia->format('Y-m-d') . ')';
            }
        }
        if (!isset($errors['vehiculo_id'])) {
            $vehiculo = VehiculoRef::find($data['vehiculo_id']);
            if (!$vehiculo) {
                $errors['vehiculo_id'] = 'El vehículo no existe';
            } elseif ($vehiculo->estado === 'mantenimiento') {
                $errors['vehiculo_id'] = 'No se puede programar un vehículo en mantenimiento';
            } elseif ($vehiculo->estado === 'inactivo') {
                $errors['vehiculo_id'] = 'No se puede programar un vehículo inactivo';
            }
        }

        // Disponibilidad (cruce de fechas con otros viajes vigentes)
        if (!$errors) {
            if ($this->ocupado('conductor_id', (int) $data['conductor_id'], $data, $ignoreId)) {
                $errors['conductor_id'] = 'El conductor ya tiene un viaje programado en ese rango de fechas';
            }
            if ($this->ocupado('vehiculo_id', (int) $data['vehiculo_id'], $data, $ignoreId)) {
                $errors['vehiculo_id'] = 'El vehículo ya tiene un viaje programado en ese rango de fechas';
            }
        }

        if ($errors) {
            throw ApiException::validation($errors, 'No se pudo programar el viaje');
        }
    }

    private function ocupado(string $columna, int $id, array $data, ?int $ignoreId): bool
    {
        $q = Programacion::where($columna, $id)
            ->whereIn('estado', Programacion::ESTADOS_ACTIVOS)
            ->where('fecha_salida', '<=', $data['fecha_estimada_llegada'])
            ->where('fecha_estimada_llegada', '>=', $data['fecha_salida']);
        if ($ignoreId) {
            $q->where('id', '!=', $ignoreId);
        }
        return $q->exists();
    }

    /** Agrega conductor, vehículo y ruta a cada programación (consultas de solo lectura). */
    private function presentar(Collection $items): Collection
    {
        $conductores = ConductorRef::whereIn('id', $items->pluck('conductor_id')->unique())->get()->keyBy('id');
        $vehiculos = VehiculoRef::whereIn('id', $items->pluck('vehiculo_id')->unique())->get()->keyBy('id');
        $rutas = Ruta::whereIn('id', $items->pluck('ruta_id')->unique())->get()->keyBy('id');

        return $items->map(function (Programacion $p) use ($conductores, $vehiculos, $rutas) {
            $c = $conductores->get($p->conductor_id);
            $v = $vehiculos->get($p->vehiculo_id);
            $r = $rutas->get($p->ruta_id);
            $row = $p->toArray();
            $row['conductor'] = $c ? [
                'id' => $c->id, 'nombre' => trim($c->nombres . ' ' . $c->apellidos),
                'documento' => $c->documento, 'estado' => $c->estado,
            ] : null;
            $row['vehiculo'] = $v ? [
                'id' => $v->id, 'placa' => $v->placa, 'tipo_vehiculo' => $v->tipo_vehiculo, 'estado' => $v->estado,
            ] : null;
            $row['ruta'] = $r ? [
                'id' => $r->id, 'ciudad_origen' => $r->ciudad_origen, 'ciudad_destino' => $r->ciudad_destino,
                'distancia' => $r->distancia, 'tiempo_estimado' => $r->tiempo_estimado,
            ] : null;
            return $row;
        })->values();
    }
}
