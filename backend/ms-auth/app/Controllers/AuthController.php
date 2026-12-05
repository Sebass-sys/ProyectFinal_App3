<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\ApiException;
use App\Helpers\ApiResponse;
use App\Helpers\Validator;
use App\Middleware\AuthMiddleware;
use App\Models\Usuario;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController
{
    /** POST /api/auth/login  { usuario | correo, contrasena } */
    public function login(Request $request, Response $response): Response
    {
        $data = Validator::body($request);
        $login = trim((string) ($data['usuario'] ?? $data['correo'] ?? ''));
        $password = (string) ($data['contrasena'] ?? '');

        $errors = [];
        if ($login === '') {
            $errors['usuario'] = 'Ingrese su usuario o correo';
        }
        if ($password === '') {
            $errors['contrasena'] = 'Ingrese su contraseña';
        }
        if ($errors) {
            throw ApiException::validation($errors);
        }

        $user = Usuario::where('usuario', $login)->orWhere('correo', $login)->first();

        if (!$user || !$this->passwordMatches($password, (string) $user->getRawOriginal('contrasena'))) {
            throw new ApiException('Credenciales incorrectas', 401);
        }
        if ($user->estado !== 'activo') {
            throw new ApiException('El usuario se encuentra inactivo', 403);
        }

        $token = bin2hex(random_bytes(32));
        $user->token = $token;
        $user->sesion_activa = true;
        $user->save();

        return ApiResponse::success($response, [
            'token' => $token,
            'usuario' => $this->publicUser($user),
        ], 'Inicio de sesión exitoso');
    }

    /** POST /api/auth/logout  (requiere token) */
    public function logout(Request $request, Response $response): Response
    {
        $token = AuthMiddleware::extractToken($request);
        $user = Usuario::where('token', $token)->first();
        if ($user) {
            $user->token = null;
            $user->sesion_activa = false;
            $user->save();
        }
        return ApiResponse::success($response, null, 'Sesión cerrada correctamente');
    }

    /** GET /api/auth/validate  (requiere token) */
    public function validateSession(Request $request, Response $response): Response
    {
        return ApiResponse::success($response, ['usuario' => $request->getAttribute('user')], 'Sesión válida');
    }

    /** Acepta contraseñas con hash (password_hash) o en texto plano (datos iniciales del ejercicio). */
    private function passwordMatches(string $plain, string $stored): bool
    {
        if (password_get_info($stored)['algo'] !== null) {
            return password_verify($plain, $stored);
        }
        return hash_equals($stored, $plain);
    }

    private function publicUser(Usuario $u): array
    {
        return [
            'id' => $u->id,
            'nombre' => $u->nombre,
            'correo' => $u->correo,
            'usuario' => $u->usuario,
            'rol' => $u->rol,
        ];
    }
}
