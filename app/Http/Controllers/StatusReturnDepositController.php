<?php

namespace App\Http\Controllers;

use App\Models\ReturnDepositStatus;
use Illuminate\Http\Request;

class StatusReturnDepositController extends Controller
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

    public function index(Request $request)
    {
        $status = ReturnDepositStatus::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $status,
            'info' => 'Berhasil get data status'
        ], 200);
    }
}
