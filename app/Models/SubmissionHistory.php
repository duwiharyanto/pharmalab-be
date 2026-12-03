<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubmissionHistory extends Model
{
    protected $table = 'riwayat_pengajuan';

    public function status_submission()
    {
        return $this->belongsTo(SubmissionStatus::class, 'id_status_pengajuan', 'id');
    }
}
