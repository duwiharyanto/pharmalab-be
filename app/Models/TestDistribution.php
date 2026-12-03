<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestDistribution extends Model
{
    protected $table = 'pengujian_pembagian';

    public function role()
    {
        return $this->belongsTo(TestRole::class, 'id_pengajuan_peran', 'id');
    }
}
