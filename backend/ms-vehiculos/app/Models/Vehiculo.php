<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehiculo extends Model
{
    public const ESTADOS = ['disponible', 'en_ruta', 'mantenimiento', 'inactivo'];

    protected $table = 'vehiculos';

    protected $fillable = ['placa', 'tipo_vehiculo', 'capacidad_carga', 'modelo', 'marca', 'estado'];

    protected $casts = ['capacidad_carga' => 'float'];
}
