<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VwTest extends Model
{
    protected $table = 'vw_pengujian';

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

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

    public function bill()
    {
        return $this->hasMany(VwTestBillDetail::class, 'id_pengujian', 'id');
    }

    public function invoice()
    {
        return $this->hasMany(VwTestInvoiceDetail::class, 'id_pengujian', 'id');
    }

    public function invoice_dp()
    {
        return $this->belongsTo(Invoice::class, 'no_invoice', 'no_invoice');
    }
}
