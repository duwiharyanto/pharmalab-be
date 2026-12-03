<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResearchLabInstrument extends Model
{
    protected $table = 'penelitian_instrumen';

    public function instrument()
    {
        return $this->belongsTo(Instrument::class, 'id_instrumen', 'id');
    }
}
