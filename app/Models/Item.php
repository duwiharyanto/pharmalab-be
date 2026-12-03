<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $table = 'bahan';

    public function lab()
    {
        return $this->belongsTo(Laboratory::class, 'id_laboratorium', 'id');
    }

    public function research_lab_item()
    {
        return $this->hasMany(ResearchLabItem::class, 'id_bahan', 'id');
    }

    public function research_usage()
    {
        return $this->hasMany(ResearchUsage::class, 'kd_barang', 'kd_bahan');
    }
}
