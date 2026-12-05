<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conductor extends Model
{
    public const ESTADOS = ['disponible', 'en_ruta', 'inactivo'];

    protected $table = 'conductores';

    protected $fillable = [
        'nombres', 'apellidos', 'documento', 'telefono', 'correo',
        'numero_licencia', 'categoria_licencia', 'fecha_vencimiento_licencia', 'estado',
    ];

    protected $casts = ['fecha_vencimiento_licencia' => 'date:Y-m-d'];
}
