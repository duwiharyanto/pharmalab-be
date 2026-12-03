<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResearchReturn extends Model
{
    protected $table = 'penelitian_pengembalian';

    public function jenis_barang()
    {
        return $this->belongsTo(ObjectType::class, 'id_jenis_barang', 'id');
    }
}
