<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $table = 'satuan';

    public function item()
    {
        return $this->hasMany(Item::class, 'satuan', 'nama_satuan');
    }
}
