<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Persona extends Model
{
    /**
     * Tabla de MariaDB utilizada por este modelo.
     */
    protected $table = 'personas';

    /**
     * La tabla solo tiene id, nombre y apellido (sin created_at/updated_at).
     */
    public $timestamps = false;

    /**
     * Campos habilitados para asignación masiva.
     */
    protected $fillable = [
        'nombre',
        'apellido',
    ];
}
