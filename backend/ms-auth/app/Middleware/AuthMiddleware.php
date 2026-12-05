<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\ApiException;
use Illuminate\Database\Capsule\Manager as Capsule;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

/**
 * Valida el token simple contra la tabla usuarios:
 * existencia del token + sesion_activa = 1 + usuario activo.
 */
class AuthMiddleware implements MiddlewareInterface
{
    /** @param string $connection Conexión Eloquent donde vive la tabla usuarios */
    public function __construct(private string $connection = 'default')
    {
    }

    public static function extractToken(Request $request): ?string
    {
        $header = $request->getHeaderLine('Authorization');
        if ($header !== '' && preg_match('/^Bearer\s+(.+)$/i', $header, $m)) {
            return trim($m[1]);
        }
        $alt = trim($request->getHeaderLine('X-Auth-Token'));
        return $alt !== '' ? $alt : null;
    }

    public function process(Request $request, Handler $handler): Response
    {
        $token = self::extractToken($request);
        if ($token === null) {
            throw new ApiException('Token no proporcionado', 401);
        }

        $user = Capsule::connection($this->connection)->table('usuarios')
            ->where('token', $token)
            ->where('sesion_activa', 1)
            ->where('estado', 'activo')
            ->first();

        if (!$user) {
            throw new ApiException('Token inválido o sesión inactiva', 401);
        }

        return $handler->handle(
            $request->withAttribute('user', [
                'id' => $user->id, 'nombre' => $user->nombre, 'usuario' => $user->usuario, 'rol' => $user->rol,
            ])
        );
    }
}
