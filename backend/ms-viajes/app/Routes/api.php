<?php

declare(strict_types=1);

use App\Controllers\ViajeController;
use App\Helpers\ApiResponse;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {
    $app->get('/', fn ($req, $res) => ApiResponse::success($res, ['servicio' => 'ms-viajes'], 'Microservicio de viajes y seguimiento activo'));

    $app->group('/api', function (RouteCollectorProxy $g) {
        $g->get('/seguimientos', ViajeController::class . ':seguimientos');
        $g->get('/viajes/{id:[0-9]+}/seguimiento', ViajeController::class . ':seguimiento');
        $g->post('/viajes/{id:[0-9]+}/iniciar', ViajeController::class . ':iniciar');
        $g->patch('/viajes/{id:[0-9]+}/estado', ViajeController::class . ':actualizarEstado');
        $g->post('/viajes/{id:[0-9]+}/novedades', ViajeController::class . ':registrarNovedad');
        $g->post('/viajes/{id:[0-9]+}/finalizar', ViajeController::class . ':finalizar');
    })->add(new AuthMiddleware());
};
