<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResearchLabTool extends Model
{
    protected $table = 'penelitian_alat';

    public function tool()
    {
        return $this->belongsTo(Tool::class, 'id_alat', 'id');
    }
}
