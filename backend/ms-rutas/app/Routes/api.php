<?php

declare(strict_types=1);

use App\Controllers\ProgramacionController;
use App\Controllers\RutaController;
use App\Helpers\ApiResponse;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {
    $app->get('/', fn ($req, $res) => ApiResponse::success($res, ['servicio' => 'ms-rutas'], 'Microservicio de rutas activo'));

    $app->group('/api/rutas', function (RouteCollectorProxy $g) {
        $g->get('', RutaController::class . ':index');
        $g->post('', RutaController::class . ':store');
        $g->get('/tiempos', RutaController::class . ':tiempos');
        $g->get('/{id:[0-9]+}', RutaController::class . ':show');
        $g->put('/{id:[0-9]+}', RutaController::class . ':update');
    })->add(new AuthMiddleware());

    $app->group('/api/programaciones', function (RouteCollectorProxy $g) {
        $g->get('', ProgramacionController::class . ':index');
        $g->post('', ProgramacionController::class . ':store');
        $g->get('/{id:[0-9]+}', ProgramacionController::class . ':show');
        $g->put('/{id:[0-9]+}', ProgramacionController::class . ':update');
    })->add(new AuthMiddleware());
};
