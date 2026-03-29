<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuintaCategoriaConfig extends Model
{
    protected $table = 'quinta_categoria_config';

    protected $fillable = ['anio', 'uit', 'base_legal'];

    protected $casts = [
        'uit' => 'decimal:2',
    ];

    public function tramos()
    {
        return $this->hasMany(QuintaCategoriaTremo::class, 'config_id')->orderBy('orden');
    }

    /**
     * Obtener la configuración del año especificado
     */
    public static function delAnio(int $anio): ?self
    {
        return self::with('tramos')->where('anio', $anio)->first();
    }
}
