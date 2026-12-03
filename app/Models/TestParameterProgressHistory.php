<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestParameterProgressHistory extends Model
{
    protected $table = 'pengujian_riwayat_progres_parameter';

    public function status_progres()
    {
        return $this->belongsTo(TestSubmissionParameterProgressStatus::class, 'id_pengujian_status_progres_parameter', 'id');
    }

    public function parameter()
    {
        return $this->belongsTo(TestSampleParameter::class, 'id_sampel_parameter', 'id');
    }
}
