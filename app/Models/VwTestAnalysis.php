<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VwTestAnalysis extends Model
{
    protected $table = 'vw_pengujian_analisis';

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    public function history()
    {
        return $this->hasMany(TestParameterProgressHistory::class, 'id_sampel_parameter', 'id_pengujian_sampel_parameter')->orderBy('updated_at', 'desc');
    }

    public function sample()
    {
        return $this->hasMany(TestSample::class, 'id_pengujian', 'id');
    }

    public function user_analyst()
    {
        return $this->belongsTo(User::class, 'id_user_analisis', 'id');
    }

    public function user_supervisor()
    {
        return $this->belongsTo(User::class, 'id_user_penyelia', 'id');
    }

    public function status_progres()
    {
        return $this->belongsTo(TestSubmissionParameterProgressStatus::class, 'id_status_progres_parameter', 'id');
    }

    public function parameter()
    {
        return $this->belongsTo(TestSampleParameter::class, 'id_pengujian_sampel_parameter', 'id');
    }
}
