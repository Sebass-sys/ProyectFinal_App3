<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Helpers\ApiResponse;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {
    $app->get('/', fn ($req, $res) => ApiResponse::success($res, ['servicio' => 'ms-auth'], 'Microservicio de autenticación activo'));

    // Pública
    $app->post('/api/auth/login', AuthController::class . ':login');

    // Protegidas por token
    $app->group('/api/auth', function (RouteCollectorProxy $group) {
        $group->post('/logout', AuthController::class . ':logout');
        $group->get('/validate', AuthController::class . ':validateSession');
    })->add(new AuthMiddleware());
};
