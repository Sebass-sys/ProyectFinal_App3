<?php

declare(strict_types=1);

use App\Controllers\ConductorController;
use App\Helpers\ApiResponse;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {
    $app->get('/', fn ($req, $res) => ApiResponse::success($res, ['servicio' => 'ms-conductores'], 'Microservicio de conductores activo'));

    $app->group('/api/conductores', function (RouteCollectorProxy $g) {
        $g->get('', ConductorController::class . ':index');
        $g->post('', ConductorController::class . ':store');
        $g->get('/{id:[0-9]+}', ConductorController::class . ':show');
        $g->put('/{id:[0-9]+}', ConductorController::class . ':update');
        $g->patch('/{id:[0-9]+}/estado', ConductorController::class . ':cambiarEstado');
    })->add(new AuthMiddleware());
};
