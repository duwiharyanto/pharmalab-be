<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceDetail extends Model
{
    protected $table = 'invoice_detail';

    public function jenis_barang()
    {
        return $this->belongsTo(ObjectType::class, 'id_jenis_barang', 'id');
    }
}
