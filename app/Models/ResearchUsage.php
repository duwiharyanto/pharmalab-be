<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResearchUsage extends Model
{
    protected $table = 'penelitian_penggunaan';

    public function jenis_barang()
    {
        return $this->belongsTo(ObjectType::class, 'id_jenis_barang', 'id');
    }
}
