<?php

namespace App\Http\Controllers;

use App\Models\TestSubmissionStatus;
use Illuminate\Http\Request;

class TestSubmissionStatusController extends Controller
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
        $status = TestSubmissionStatus::where('flag_aktif', 1);
        if (isset($request->flag_lhu) && $request->flag_lhu == '1') {
            $status->whereIn('kd_status_pengajuan', [10,13,14,15,16]);
        }
        $status = $status->get();
        return response()->json([
            'status' => 200,
            'data' => $status,
            'info' => 'Berhasil get data status pengujian'
        ], 200);
    }
}
