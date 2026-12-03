<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubmissionHistoryLabFree extends Model
{
    protected $table = 'riwayat_pengajuan_bebas_lab';

    public function status_submission_lab_free()
    {
        return $this->belongsTo(SubmissionStatusLabFree::class, 'id_status_bebas_lab', 'id');
    }
}
