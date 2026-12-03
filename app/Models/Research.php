<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Research extends Model
{
    protected $table = 'penelitian';

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }
    public function map()
    {
        return $this->belongsTo(ResearchMap::class, 'id_peta_penelitian', 'id');
    }
    public function research_type()
    {
        return $this->belongsTo(ResearchType::class, 'id_jenis_penelitian', 'id');
    }
    public function usage_type()
    {
        return $this->belongsTo(UsageType::class, 'id_jenis_penggunaan', 'id');
    }
    public function lab()
    {
        return $this->belongsTo(Laboratory::class, 'id_laboratorium', 'id');
    }
    public function payment_type()
    {
        return $this->belongsTo(PaymentType::class, 'id_jenis_pembiayaan', 'id');
    }
    public function research_lab()
    {
        return $this->hasMany(ResearchLab::class, 'id_penelitian', 'id');
    }
    public function research_lab_instrument()
    {
        return $this->hasMany(ResearchLabInstrument::class, 'id_penelitian', 'id');
    }
    public function research_lab_item()
    {
        return $this->hasMany(ResearchLabItem::class, 'id_penelitian', 'id');
    }
    public function research_lab_tool()
    {
        return $this->hasMany(ResearchLabTool::class, 'id_penelitian', 'id');
    }
    public function research_history()
    {
        return $this->hasMany(SubmissionHistory::class, 'id_penelitian', 'id');
    }
    public function status_submission()
    {
        return $this->belongsTo(SubmissionStatus::class, 'id_status_pengajuan', 'id');
    }
    public function invoice()
    {
        return $this->hasMany(Invoice::class, 'id_penelitian', 'id');
    }
    public function research_purpose()
    {
        return $this->belongsTo(ResearchPurpose::class, 'kd_tujuan_penelitian', 'kd_tujuan_penelitian');
    }
}
