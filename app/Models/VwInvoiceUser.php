<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VwInvoiceUser extends Model
{
    protected $table = 'vw_invoice_user';

    public function invoice_detail()
    {
        return $this->hasMany(InvoiceDetail::class, 'id_invoice', 'id');
    }

    public function status_payment()
    {
        return $this->belongsTo(PaymentStatus::class, 'id_status_pembayaran', 'id');
    }

    public function research()
    {
        return $this->belongsTo(Research::class, 'id_penelitian', 'id');
    }

    public function test_bill_detail()
    {
        return $this->hasMany(VwTestBillDetail::class, 'id_pengujian', 'id_pengujian');
    }
}
