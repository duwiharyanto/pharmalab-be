<?php

namespace App\Http\Controllers;

use App\Models\PaymentStatus;
use App\Models\Status;

class StatusPaymentController extends Controller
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
        $status = PaymentStatus::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $status,
            'info' => 'Berhasil get data status pembayaran'
        ], 200);
    }
}
