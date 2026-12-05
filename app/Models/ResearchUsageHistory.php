<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResearchUsageHistory extends Model
{
    protected $table = 'riwayat_penggunaan';

    public function status_submission()
    {
        return $this->belongsTo(SubmissionStatus::class, 'id_status_pengajuan', 'id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'id_invoice', 'id');
    }
}
