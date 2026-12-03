<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubmissionLabFree extends Model
{
    protected $table = 'pengajuan_bebas_lab';

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    public function status_submission()
    {
        return $this->belongsTo(SubmissionStatusLabFree::class, 'id_status_bebas_lab', 'id');
    }

    public function history_submission()
    {
        return $this->hasMany(SubmissionHistoryLabFree::class, 'id_pengajuan_bebas_lab', 'id');
    }

    public function detail()
    {
        return $this->hasMany(SubmissionLabFreeDetail::class, 'id_pengajuan_bebas_lab', 'id');
    }
}
