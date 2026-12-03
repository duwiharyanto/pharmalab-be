<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestSampleParameter extends Model
{
    protected $table = 'pengujian_sampel_parameter';

    public function parameter_test()
    {
        return $this->belongsTo(TestParameter::class, 'id_pengujian_parameter_uji', 'id');
    }

    public function status()
    {
        return $this->belongsTo(TestSubmissionSampleParameterStatus::class, 'id_status_sampel_parameter', 'id');
    }

    public function history_progres()
    {
        return $this->hasMany(TestParameterProgressHistory::class, 'id_sampel_parameter', 'id');
    }

    public function sample()
    {
        return $this->belongsTo(TestSample::class, 'id_pengujian_sampel', 'id');
    }

    public function user_analyst()
    {
        return $this->belongsTo(User::class, 'id_user_analisis', 'id');
    }

    public function user_supervisor()
    {
        return $this->belongsTo(User::class, 'id_user_penyelia', 'id');
    }
}
