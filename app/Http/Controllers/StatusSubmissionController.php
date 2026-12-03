<?php

namespace App\Http\Controllers;

use App\Models\SubmissionStatus;
use Illuminate\Http\Request;

class StatusSubmissionController extends Controller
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
        $status = SubmissionStatus::where('flag_aktif', 1);
        if (isset($request->flag_penggunaan) && $request->flag_penggunaan == '1') {
            $where[] = $status->whereIn('id', [3,4,5,10,11,12]);
        } else if (isset($request->role) && $request->role == 'Kalab') {
            $where[] = $status->whereIn('id', [1]);
        } else if (isset($request->role) && $request->role == 'Laboran') {
            $where[] = $status->whereIn('id', [1,2]);
        } else if (isset($request->role) && $request->role == 'Petugas pembayaran') {
            $where[] = $status->whereIn('id', [1,2]);
        }
        $status = $status->get();
        return response()->json([
            'status' => 200,
            'data' => $status,
            'info' => 'Berhasil get data status pengajuan'
        ], 200);
    }
}
