<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Programacion extends Model
{
    /** Estados en los que el viaje todavía ocupa conductor y vehículo */
    public const ESTADOS_ACTIVOS = ['programado', 'en_transito', 'retrasado'];

    protected $table = 'programaciones_viajes';

    protected $fillable = [
        'conductor_id', 'vehiculo_id', 'ruta_id', 'fecha_salida', 'hora_salida',
        'fecha_estimada_llegada', 'observaciones', 'estado',
    ];

    protected $casts = [
        'fecha_salida' => 'date:Y-m-d',
        'fecha_estimada_llegada' => 'date:Y-m-d',
    ];
}
