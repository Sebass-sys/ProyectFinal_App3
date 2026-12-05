<?php

declare(strict_types=1);

use App\Controllers\VehiculoController;
use App\Helpers\ApiResponse;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {
    $app->get('/', fn ($req, $res) => ApiResponse::success($res, ['servicio' => 'ms-vehiculos'], 'Microservicio de vehículos activo'));

    $app->group('/api/vehiculos', function (RouteCollectorProxy $g) {
        $g->get('', VehiculoController::class . ':index');
        $g->post('', VehiculoController::class . ':store');
        $g->get('/{id:[0-9]+}', VehiculoController::class . ':show');
        $g->put('/{id:[0-9]+}', VehiculoController::class . ':update');
        $g->patch('/{id:[0-9]+}/estado', VehiculoController::class . ':cambiarEstado');
    })->add(new AuthMiddleware());
};
