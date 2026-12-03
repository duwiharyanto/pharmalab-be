<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tool extends Model
{
    protected $table = 'alat';

    public function lab()
    {
        return $this->belongsTo(Laboratory::class, 'id_laboratorium', 'id');
    }

    public function research_lab_tool()
    {
        return $this->hasMany(ResearchLabTool::class, 'id_alat', 'id');
    }

    public function research_usage()
    {
        return $this->hasMany(ResearchUsage::class, 'kd_barang', 'kd_alat');
    }
}
