<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubmissionLabFreeDetail extends Model
{
    protected $table = 'pengajuan_bebas_lab_detail';

    public function submission()
    {
        return $this->belongsTo(SubmissionLabFree::class, 'id_pengajuan_bebas_lab', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user_verifikator', 'id');
    }

    public function laboratory()
    {
        return $this->belongsTo(Laboratory::class, 'id_laboratorium', 'id');
    }
}
