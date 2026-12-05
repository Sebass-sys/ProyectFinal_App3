<?php

declare(strict_types=1);

namespace App\Config;

use Dotenv\Dotenv;
use Illuminate\Database\Capsule\Manager as Capsule;

class Database
{
    /** Conexiones configuradas en este microservicio (nombre => prefijo del .env) */
    private const CONNECTIONS = ['default' => 'DB', 'auth' => 'AUTH_DB', 'conductores' => 'CONDUCTORES_DB', 'vehiculos' => 'VEHICULOS_DB'];

    public static function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? getenv($key);
        return ($value === false || $value === null || $value === '') ? $default : $value;
    }

    public static function boot(string $basePath): void
    {
        Dotenv::createImmutable($basePath)->safeLoad();

        $capsule = new Capsule();
        foreach (self::CONNECTIONS as $name => $prefix) {
            $capsule->addConnection(self::config($prefix), $name);
        }
        $capsule->getDatabaseManager()->setDefaultConnection('default');
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
    }

    private static function config(string $prefix): array
    {
        return [
            'driver'    => 'mysql',
            'host'      => self::env($prefix . '_HOST', self::env('DB_HOST', '127.0.0.1')),
            'port'      => self::env($prefix . '_PORT', self::env('DB_PORT', '3306')),
            'database'  => self::env($prefix . '_DATABASE', ''),
            'username'  => self::env($prefix . '_USERNAME', self::env('DB_USERNAME', 'root')),
            'password'  => self::env($prefix . '_PASSWORD', self::env('DB_PASSWORD', '')),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ];
    }
}
