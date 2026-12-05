<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Programación de viaje creada por ms-rutas. Este servicio la consulta para validar
 * su existencia y solo actualiza el campo "estado" del viaje (conexión 'rutas').
 */
class Programacion extends Model
{
    protected $connection = 'rutas';
    protected $table = 'programaciones_viajes';
    protected $fillable = ['estado'];
    protected $casts = [
        'fecha_salida' => 'date:Y-m-d',
        'fecha_estimada_llegada' => 'date:Y-m-d',
    ];
}
