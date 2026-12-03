<?php

namespace App\Http\Controllers;

use App\Models\PaymentType;

class PaymentTypeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    public function index()
    {
        $paymentType = PaymentType::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $paymentType,
            'info' => 'Berhasil get data jenis pembiayaan'
        ], 200);
    }
}
