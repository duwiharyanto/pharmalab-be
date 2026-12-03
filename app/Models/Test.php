<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Test extends Model
{
    protected $table = 'pengujian';

    public function usage_type()
    {
        return $this->belongsTo(UsageType::class, 'id_jenis_penggunaan', 'id');
    }

    public function status_submission()
    {
        return $this->belongsTo(TestSubmissionStatus::class, 'id_pengujian_status_pengajuan', 'id');
    }

    public function sample()
    {
        return $this->hasMany(TestSample::class, 'id_pengujian', 'id');
    }

    public function history()
    {
        return $this->hasMany(TestHistory::class, 'id_pengujian', 'id');
    }
}
