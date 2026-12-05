<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lectura de la BD de ms-conductores (solo consulta). */
class ConductorRef extends Model
{
    protected $connection = 'conductores';
    protected $table = 'conductores';
    protected $casts = ['fecha_vencimiento_licencia' => 'date:Y-m-d'];
}
