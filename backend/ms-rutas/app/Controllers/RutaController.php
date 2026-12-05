<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\ApiException;
use App\Helpers\ApiResponse;
use App\Helpers\Validator;
use App\Models\Ruta;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class RutaController
{
    /** GET /api/rutas?ciudad=&origen=&destino= */
    public function index(Request $request, Response $response): Response
    {
        $f = $request->getQueryParams();
        $query = Ruta::query()->orderBy('ciudad_origen')->orderBy('ciudad_destino');

        if (!empty($f['ciudad'])) {
            $c = '%' . $f['ciudad'] . '%';
            $query->where(fn ($q) => $q->where('ciudad_origen', 'like', $c)->orWhere('ciudad_destino', 'like', $c));
        }
        if (!empty($f['origen'])) {
            $query->where('ciudad_origen', 'like', '%' . $f['origen'] . '%');
        }
        if (!empty($f['destino'])) {
            $query->where('ciudad_destino', 'like', '%' . $f['destino'] . '%');
        }

        return ApiResponse::success($response, $query->get(), 'Listado de rutas');
    }

    /** GET /api/rutas/tiempos — tiempos estimados de todas las rutas */
    public function tiempos(Request $request, Response $response): Response
    {
        $data = Ruta::orderBy('ciudad_origen')->get()->map(fn ($r) => [
            'id' => $r->id,
            'ruta' => $r->ciudad_origen . ' - ' . $r->ciudad_destino,
            'distancia' => $r->distancia,
            'tiempo_estimado' => $r->tiempo_estimado,
        ]);
        return ApiResponse::success($response, $data, 'Tiempos estimados por ruta');
    }

    /** GET /api/rutas/{id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        return ApiResponse::success($response, Ruta::findOrFail($args['id']));
    }

    /** POST /api/rutas */
    public function store(Request $request, Response $response): Response
    {
        $data = Validator::body($request);
        $errors = Validator::required($data, ['ciudad_origen', 'ciudad_destino', 'distancia', 'tiempo_estimado']);
        $this->validarDistancia($data, $errors);

        if (!$errors) {
            $origen = trim($data['ciudad_origen']);
            $destino = trim($data['ciudad_destino']);
            if (mb_strtolower($origen) === mb_strtolower($destino)) {
                $errors['ciudad_destino'] = 'El destino debe ser diferente al origen';
            } elseif (Ruta::where('ciudad_origen', $origen)->where('ciudad_destino', $destino)->exists()) {
                $errors['ciudad_destino'] = 'Ya existe una ruta con ese origen y destino';
            }
        }
        if ($errors) {
            throw ApiException::validation($errors, 'No se pudo guardar la ruta');
        }

        $ruta = Ruta::create([
            'ciudad_origen' => trim($data['ciudad_origen']),
            'ciudad_destino' => trim($data['ciudad_destino']),
            'distancia' => $data['distancia'],
            'tiempo_estimado' => trim($data['tiempo_estimado']),
            'observaciones' => $data['observaciones'] ?? null,
        ]);
        return ApiResponse::success($response, $ruta->fresh(), 'Ruta creada correctamente', 201);
    }

    /** PUT /api/rutas/{id} — solo distancia, tiempo estimado y observaciones */
    public function update(Request $request, Response $response, array $args): Response
    {
        $ruta = Ruta::findOrFail($args['id']);
        $data = array_merge($ruta->toArray(), Validator::body($request));

        $errors = Validator::required($data, ['distancia', 'tiempo_estimado']);
        $this->validarDistancia($data, $errors);
        if ($errors) {
            throw ApiException::validation($errors, 'No se pudo actualizar la ruta');
        }

        $ruta->update([
            'distancia' => $data['distancia'],
            'tiempo_estimado' => trim($data['tiempo_estimado']),
            'observaciones' => $data['observaciones'] ?? null,
        ]);
        return ApiResponse::success($response, $ruta->fresh(), 'Ruta actualizada correctamente');
    }

    private function validarDistancia(array $data, array &$errors): void
    {
        if (!isset($errors['distancia']) && (!is_numeric($data['distancia']) || (float) $data['distancia'] <= 0)) {
            $errors['distancia'] = 'La distancia debe ser un número mayor a cero';
        }
    }
}
