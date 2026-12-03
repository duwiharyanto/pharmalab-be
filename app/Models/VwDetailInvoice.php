<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VwDetailInvoice extends Model
{
    protected $table = 'vw_detail_invoice';

    public function invoice_detail()
    {
        return $this->hasMany(InvoiceDetail::class, 'id_invoice', 'id');
    }

    public function invoice_detail_test()
    {
        return $this->hasMany(VwTestInvoiceDetail::class, 'no_invoice', 'no_invoice');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'no_invoice', 'no_invoice');
    }
}
