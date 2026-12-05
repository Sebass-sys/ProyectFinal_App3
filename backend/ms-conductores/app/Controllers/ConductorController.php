<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\ApiException;
use App\Helpers\ApiResponse;
use App\Helpers\Validator;
use App\Models\Conductor;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ConductorController
{
    private const REQUIRED = [
        'nombres', 'apellidos', 'documento', 'telefono', 'correo',
        'numero_licencia', 'categoria_licencia', 'fecha_vencimiento_licencia',
    ];

    /** GET /api/conductores?documento=&licencia=&estado=&q= */
    public function index(Request $request, Response $response): Response
    {
        $f = $request->getQueryParams();
        $query = Conductor::query()->orderBy('apellidos')->orderBy('nombres');

        if (!empty($f['documento'])) {
            $query->where('documento', 'like', '%' . $f['documento'] . '%');
        }
        if (!empty($f['licencia'])) {
            $query->where('numero_licencia', 'like', '%' . $f['licencia'] . '%');
        }
        if (!empty($f['estado'])) {
            $query->where('estado', $f['estado']);
        }

        return ApiResponse::success($response, $query->get(), 'Listado de conductores');
    }

    /** GET /api/conductores/{id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        return ApiResponse::success($response, Conductor::findOrFail($args['id']));
    }

    /** POST /api/conductores */
    public function store(Request $request, Response $response): Response
    {
        $data = Validator::body($request);
        $data['estado'] = $data['estado'] ?? 'disponible';
        $this->validate($data, null, true);

        $conductor = Conductor::create($this->only($data));
        return ApiResponse::success($response, $conductor->fresh(), 'Conductor creado correctamente', 201);
    }

    /** PUT /api/conductores/{id} */
    public function update(Request $request, Response $response, array $args): Response
    {
        $conductor = Conductor::findOrFail($args['id']);
        $data = array_merge($conductor->toArray(), Validator::body($request));
        $data['fecha_vencimiento_licencia'] = substr((string) $data['fecha_vencimiento_licencia'], 0, 10);

        $cambioFecha = $data['fecha_vencimiento_licencia'] !== $conductor->fecha_vencimiento_licencia->format('Y-m-d');
        $this->validate($data, $conductor->id, $cambioFecha);

        $conductor->update($this->only($data));
        return ApiResponse::success($response, $conductor->fresh(), 'Conductor actualizado correctamente');
    }

    /** PATCH /api/conductores/{id}/estado  { estado } */
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $conductor = Conductor::findOrFail($args['id']);
        $estado = (string) (Validator::body($request)['estado'] ?? '');

        if (!in_array($estado, Conductor::ESTADOS, true)) {
            throw ApiException::validation(
                ['estado' => 'Estados permitidos: ' . implode(', ', Conductor::ESTADOS)],
                'Estado inválido'
            );
        }

        $conductor->update(['estado' => $estado]);
        return ApiResponse::success($response, $conductor->fresh(), 'Estado del conductor actualizado');
    }

    private function only(array $data): array
    {
        $fillable = (new Conductor())->getFillable();
        $clean = array_intersect_key($data, array_flip($fillable));
        foreach ($clean as $k => $v) {
            if (is_string($v)) {
                $clean[$k] = trim($v);
            }
        }
        return $clean;
    }

    private function validate(array $data, ?int $ignoreId, bool $exigirFechaFutura): void
    {
        $errors = Validator::required($data, self::REQUIRED);

        if (!isset($errors['correo']) && !filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            $errors['correo'] = 'Correo electrónico inválido';
        }
        if (!isset($errors['fecha_vencimiento_licencia'])) {
            if (!Validator::isDate($data['fecha_vencimiento_licencia'])) {
                $errors['fecha_vencimiento_licencia'] = 'Fecha inválida (use AAAA-MM-DD)';
            } elseif ($exigirFechaFutura && $data['fecha_vencimiento_licencia'] <= date('Y-m-d')) {
                $errors['fecha_vencimiento_licencia'] = 'La licencia debe tener una fecha de vencimiento futura';
            }
        }
        if (!in_array($data['estado'] ?? '', Conductor::ESTADOS, true)) {
            $errors['estado'] = 'Estados permitidos: ' . implode(', ', Conductor::ESTADOS);
        }

        // Duplicados
        foreach (['documento' => 'documento', 'numero_licencia' => 'licencia', 'correo' => 'correo'] as $campo => $label) {
            if (isset($errors[$campo])) {
                continue;
            }
            $q = Conductor::where($campo, trim((string) $data[$campo]));
            if ($ignoreId) {
                $q->where('id', '!=', $ignoreId);
            }
            if ($q->exists()) {
                $errors[$campo] = "Ya existe un conductor con ese $label";
            }
        }

        if ($errors) {
            throw ApiException::validation($errors, 'No se pudo guardar el conductor');
        }
    }
}
