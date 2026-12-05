<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\ApiException;
use App\Helpers\ApiResponse;
use App\Helpers\Validator;
use App\Models\Vehiculo;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class VehiculoController
{
    private const REQUIRED = ['placa', 'tipo_vehiculo', 'capacidad_carga', 'modelo', 'marca'];

    /** GET /api/vehiculos?placa=&estado=&tipo= */
    public function index(Request $request, Response $response): Response
    {
        $f = $request->getQueryParams();
        $query = Vehiculo::query()->orderBy('placa');

        if (!empty($f['placa'])) {
            $query->where('placa', 'like', '%' . $f['placa'] . '%');
        }
        if (!empty($f['estado'])) {
            $query->where('estado', $f['estado']);
        }
        if (!empty($f['tipo'])) {
            $query->where('tipo_vehiculo', 'like', '%' . $f['tipo'] . '%');
        }

        return ApiResponse::success($response, $query->get(), 'Listado de vehículos');
    }

    /** GET /api/vehiculos/{id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        return ApiResponse::success($response, Vehiculo::findOrFail($args['id']));
    }

    /** POST /api/vehiculos */
    public function store(Request $request, Response $response): Response
    {
        $data = Validator::body($request);
        $data['estado'] = $data['estado'] ?? 'disponible';
        $this->validate($data, null);

        $vehiculo = Vehiculo::create($this->only($data));
        return ApiResponse::success($response, $vehiculo->fresh(), 'Vehículo creado correctamente', 201);
    }

    /** PUT /api/vehiculos/{id} */
    public function update(Request $request, Response $response, array $args): Response
    {
        $vehiculo = Vehiculo::findOrFail($args['id']);
        $data = array_merge($vehiculo->toArray(), Validator::body($request));
        $this->validate($data, $vehiculo->id);

        $vehiculo->update($this->only($data));
        return ApiResponse::success($response, $vehiculo->fresh(), 'Vehículo actualizado correctamente');
    }

    /** PATCH /api/vehiculos/{id}/estado  { estado } */
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $vehiculo = Vehiculo::findOrFail($args['id']);
        $estado = (string) (Validator::body($request)['estado'] ?? '');

        if (!in_array($estado, Vehiculo::ESTADOS, true)) {
            throw ApiException::validation(
                ['estado' => 'Estados permitidos: ' . implode(', ', Vehiculo::ESTADOS)],
                'Estado inválido'
            );
        }

        $vehiculo->update(['estado' => $estado]);
        return ApiResponse::success($response, $vehiculo->fresh(), 'Estado del vehículo actualizado');
    }

    private function only(array $data): array
    {
        $clean = array_intersect_key($data, array_flip((new Vehiculo())->getFillable()));
        foreach ($clean as $k => $v) {
            if (is_string($v)) {
                $clean[$k] = trim($v);
            }
        }
        if (isset($clean['placa'])) {
            $clean['placa'] = strtoupper($clean['placa']);
        }
        return $clean;
    }

    private function validate(array $data, ?int $ignoreId): void
    {
        $errors = Validator::required($data, self::REQUIRED);

        if (!isset($errors['capacidad_carga'])) {
            if (!is_numeric($data['capacidad_carga']) || (float) $data['capacidad_carga'] <= 0) {
                $errors['capacidad_carga'] = 'La capacidad debe ser un número mayor a cero';
            }
        }
        if (!in_array($data['estado'] ?? '', Vehiculo::ESTADOS, true)) {
            $errors['estado'] = 'Estados permitidos: ' . implode(', ', Vehiculo::ESTADOS);
        }
        if (!isset($errors['placa'])) {
            $q = Vehiculo::where('placa', strtoupper(trim((string) $data['placa'])));
            if ($ignoreId) {
                $q->where('id', '!=', $ignoreId);
            }
            if ($q->exists()) {
                $errors['placa'] = 'Ya existe un vehículo con esa placa';
            }
        }

        if ($errors) {
            throw ApiException::validation($errors, 'No se pudo guardar el vehículo');
        }
    }
}
