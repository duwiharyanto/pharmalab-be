<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VwTestReport extends Model
{
    protected $table = 'vw_pengujian_lhu';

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

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user_penanggungjawab', 'id');
    }
}
