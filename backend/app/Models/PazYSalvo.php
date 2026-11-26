<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PazYSalvo extends Model
{
    protected $table = 'paz_y_salvos';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'firmado_en' => 'datetime',
        'director_enviado_en' => 'datetime',
        'resuelto_en' => 'datetime',
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];
}
