<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lectura de la BD de ms-vehiculos (solo consulta). */
class VehiculoRef extends Model
{
    protected $connection = 'vehiculos';
    protected $table = 'vehiculos';
}
