<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResearchLabItem extends Model
{
    protected $table = 'penelitian_bahan';

    public function item()
    {
        return $this->belongsTo(Item::class, 'id_bahan', 'id');
    }
}
