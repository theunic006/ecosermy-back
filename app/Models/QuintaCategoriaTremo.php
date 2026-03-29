<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuintaCategoriaTremo extends Model
{
    protected $table = 'quinta_categoria_tramos';

    protected $fillable = ['config_id', 'desde_uit', 'hasta_uit', 'tasa', 'orden'];

    protected $casts = [
        'desde_uit' => 'decimal:2',
        'hasta_uit' => 'decimal:2',
        'tasa' => 'decimal:2',
    ];

    public function config()
    {
        return $this->belongsTo(QuintaCategoriaConfig::class, 'config_id');
    }
}
