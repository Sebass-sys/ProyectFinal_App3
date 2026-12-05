<?php

declare(strict_types=1);

namespace App\Helpers;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Exception\HttpException;
use Throwable;

class ErrorHandler
{
    public function __construct(private App $app)
    {
    }

    public function __invoke(Request $request, Throwable $e, bool $displayErrorDetails, bool $logErrors, bool $logErrorDetails): Response
    {
        $errors = [];
        if ($e instanceof ApiException) {
            $status = $e->getCode();
            $message = $e->getMessage();
            $errors = $e->getErrors();
        } elseif ($e instanceof ModelNotFoundException) {
            $status = 404;
            $message = 'Registro no encontrado';
        } elseif ($e instanceof HttpException) {
            $status = $e->getCode();
            $message = $status === 404 ? 'Ruta no encontrada' : ($status === 405 ? 'Método no permitido' : $e->getMessage());
        } else {
            $status = 500;
            $message = 'Error interno del servidor: ' . $e->getMessage();
        }
        if ($status < 400 || $status > 599) {
            $status = 500;
        }

        $response = $this->app->getResponseFactory()->createResponse($status);
        return ApiResponse::error($response, $message, $status, $errors);
    }
}
