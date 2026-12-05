<?php

declare(strict_types=1);

namespace App\Helpers;

use Psr\Http\Message\ResponseInterface as Response;

class ApiResponse
{
    public static function json(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus($status);
    }

    public static function success(Response $response, mixed $data = null, string $message = 'OK', int $status = 200): Response
    {
        return self::json($response, ['success' => true, 'message' => $message, 'data' => $data], $status);
    }

    public static function error(Response $response, string $message, int $status = 400, array $errors = []): Response
    {
        $payload = ['success' => false, 'message' => $message];
        if ($errors) {
            $payload['errors'] = $errors;
        }
        return self::json($response, $payload, $status);
    }
}
