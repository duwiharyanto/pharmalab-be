<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestHistory extends Model
{
    protected $table = 'pengujian_riwayat_pengajuan';

    public function status_submission()
    {
        return $this->belongsTo(TestSubmissionStatus::class, 'id_pengujian_status_pengajuan', 'id');
    }
}
