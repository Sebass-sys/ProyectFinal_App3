<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\ApiException;
use App\Helpers\ApiResponse;
use App\Helpers\Validator;
use App\Models\Programacion;
use App\Models\Seguimiento;
use Illuminate\Database\Capsule\Manager as Capsule;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Los {id} de estas rutas corresponden al id de la programación del viaje (ms-rutas).
 */
class ViajeController
{
    public const ESTADOS = ['programado', 'en_transito', 'retrasado', 'finalizado', 'cancelado'];

    /** Transiciones permitidas entre estados del viaje */
    private const TRANSICIONES = [
        'programado'  => ['en_transito', 'cancelado'],
        'en_transito' => ['retrasado', 'finalizado', 'cancelado'],
        'retrasado'   => ['en_transito', 'finalizado', 'cancelado'],
        'finalizado'  => [],
        'cancelado'   => [],
    ];

    private const TIPOS_NOVEDAD = [
        'retraso' => 'Retraso',
        'incidente' => 'Incidente',
        'observacion' => 'Observación',
        'cambio_operativo' => 'Cambio operativo',
    ];

    /** GET /api/seguimientos?estado=&programacion_viaje_id= — todos los registros de seguimiento */
    public function seguimientos(Request $request, Response $response): Response
    {
        $f = $request->getQueryParams();
        $q = Seguimiento::query()->orderByDesc('fecha')->orderByDesc('hora')->orderByDesc('id');
        if (!empty($f['estado'])) {
            $q->where('estado', $f['estado']);
        }
        if (!empty($f['programacion_viaje_id'])) {
            $q->where('programacion_viaje_id', (int) $f['programacion_viaje_id']);
        }
        return ApiResponse::success($response, $q->get(), 'Registros de seguimiento');
    }

    /** GET /api/viajes/{id}/seguimiento — estado actual, historial y novedades */
    public function seguimiento(Request $request, Response $response, array $args): Response
    {
        $prog = $this->programacion((int) $args['id']);
        $historial = Seguimiento::where('programacion_viaje_id', $prog->id)
            ->orderBy('fecha')->orderBy('hora')->orderBy('id')->get();

        return ApiResponse::success($response, [
            'programacion_viaje_id' => $prog->id,
            'estado_actual' => $prog->estado,
            'fecha_salida' => $prog->fecha_salida->format('Y-m-d'),
            'hora_salida' => $prog->hora_salida,
            'historial' => $historial,
            'novedades' => $historial->filter(fn ($s) => !empty($s->novedad))->values(),
        ], 'Seguimiento del viaje');
    }

    /** POST /api/viajes/{id}/iniciar */
    public function iniciar(Request $request, Response $response, array $args): Response
    {
        $prog = $this->programacion((int) $args['id']);
        $nota = trim((string) (Validator::body($request)['novedad'] ?? ''));
        $seg = $this->cambiarEstado($prog, 'en_transito', $nota !== '' ? $nota : 'Viaje iniciado');
        return ApiResponse::success($response, $this->resumen($prog, $seg), 'Viaje iniciado correctamente');
    }

    /** PATCH /api/viajes/{id}/estado  { estado, novedad? } */
    public function actualizarEstado(Request $request, Response $response, array $args): Response
    {
        $prog = $this->programacion((int) $args['id']);
        $data = Validator::body($request);
        $estado = (string) ($data['estado'] ?? '');

        if (!in_array($estado, self::ESTADOS, true)) {
            throw ApiException::validation(['estado' => 'Estados permitidos: ' . implode(', ', self::ESTADOS)], 'Estado inválido');
        }
        $nota = trim((string) ($data['novedad'] ?? ''));
        $seg = $this->cambiarEstado($prog, $estado, $nota !== '' ? $nota : null);
        return ApiResponse::success($response, $this->resumen($prog, $seg), 'Estado del viaje actualizado');
    }

    /** POST /api/viajes/{id}/novedades  { tipo, descripcion } */
    public function registrarNovedad(Request $request, Response $response, array $args): Response
    {
        $prog = $this->programacion((int) $args['id']);
        $data = Validator::body($request);

        $errors = Validator::required($data, ['tipo', 'descripcion']);
        if (!isset($errors['tipo']) && !isset(self::TIPOS_NOVEDAD[$data['tipo']])) {
            $errors['tipo'] = 'Tipos permitidos: ' . implode(', ', array_keys(self::TIPOS_NOVEDAD));
        }
        if ($errors) {
            throw ApiException::validation($errors, 'No se pudo registrar la novedad');
        }
        if (in_array($prog->estado, ['finalizado', 'cancelado'], true)) {
            throw new ApiException("No se pueden registrar novedades en un viaje {$prog->estado}", 409);
        }

        $texto = '[' . self::TIPOS_NOVEDAD[$data['tipo']] . '] ' . trim($data['descripcion']);

        // Un retraso reportado con el viaje en tránsito lo marca como retrasado
        if ($data['tipo'] === 'retraso' && $prog->estado === 'en_transito') {
            $seg = $this->cambiarEstado($prog, 'retrasado', $texto);
        } else {
            $seg = $this->registrar($prog, $prog->estado, $texto);
        }
        return ApiResponse::success($response, $this->resumen($prog, $seg), 'Novedad registrada correctamente', 201);
    }

    /** POST /api/viajes/{id}/finalizar */
    public function finalizar(Request $request, Response $response, array $args): Response
    {
        $prog = $this->programacion((int) $args['id']);
        $nota = trim((string) (Validator::body($request)['novedad'] ?? ''));
        $seg = $this->cambiarEstado($prog, 'finalizado', $nota !== '' ? $nota : 'Viaje finalizado');
        return ApiResponse::success($response, $this->resumen($prog, $seg), 'Viaje finalizado correctamente');
    }

    // ------------------------------------------------------------------ helpers

    /** Valida que la programación exista en ms-rutas. */
    private function programacion(int $id): Programacion
    {
        $prog = Programacion::find($id);
        if (!$prog) {
            throw new ApiException('La programación del viaje no existe', 404);
        }
        return $prog;
    }

    private function cambiarEstado(Programacion $prog, string $nuevo, ?string $novedad): Seguimiento
    {
        $actual = $prog->estado;

        if ($nuevo === $actual) {
            throw new ApiException("El viaje ya se encuentra en estado '$actual'", 409);
        }
        if ($nuevo === 'en_transito' && $actual === 'cancelado') {
            throw new ApiException('No se puede iniciar un viaje cancelado', 409);
        }
        if ($nuevo === 'finalizado' && $actual === 'programado') {
            throw new ApiException('No se puede finalizar un viaje que no ha sido iniciado', 409);
        }
        if (!in_array($nuevo, self::TRANSICIONES[$actual] ?? [], true)) {
            throw new ApiException("Transición no permitida: de '$actual' a '$nuevo'", 409);
        }

        return Capsule::connection()->transaction(function () use ($prog, $nuevo, $novedad) {
            $seg = $this->registrar($prog, $nuevo, $novedad);
            $prog->update(['estado' => $nuevo]); // si falla, se revierte el seguimiento
            return $seg;
        });
    }

    private function registrar(Programacion $prog, string $estado, ?string $novedad): Seguimiento
    {
        return Seguimiento::create([
            'programacion_viaje_id' => $prog->id,
            'fecha' => date('Y-m-d'),
            'hora' => date('H:i:s'),
            'estado' => $estado,
            'novedad' => $novedad,
        ]);
    }

    private function resumen(Programacion $prog, Seguimiento $seg): array
    {
        return [
            'programacion_viaje_id' => $prog->id,
            'estado_actual' => $prog->fresh()->estado,
            'seguimiento' => $seg->fresh(),
        ];
    }
}
