<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestParameter extends Model
{
    protected $table = 'pengujian_parameter_uji';

    public function lab()
    {
        return $this->belongsTo(Laboratory::class, 'id_laboratorium', 'id');
    }

    public function unit()
    {
        return $this->belongsTo(TestUnit::class, 'id_satuan', 'id');
    }

    public function distribution()
    {
        return $this->hasMany(TestDistribution::class, 'id_pengajuan_parameter_uji', 'id');
    }
}
