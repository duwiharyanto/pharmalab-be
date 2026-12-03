<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestSample extends Model
{
    protected $table = 'pengujian_sampel';

    public function condition()
    {
        return $this->belongsTo(TestSampleCondition::class, 'id_pengujian_kondisi_sampel', 'id');
    }

    public function phase()
    {
        return $this->belongsTo(TestSamplePhase::class, 'id_pengujian_bentuk_sampel', 'id');
    }

    public function storage()
    {
        return $this->belongsTo(TestSampleStorage::class, 'id_pengujian_penyimpanan_sampel', 'id');
    }

    public function parameter()
    {
        return $this->hasMany(TestSampleParameter::class, 'id_pengujian_sampel', 'id');
    }

    public function status()
    {
        return $this->belongsTo(TestSubmissionSampleStatus::class, 'id_pengujian_status_sampel', 'id');
    }
}
