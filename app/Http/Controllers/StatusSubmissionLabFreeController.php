<?php

namespace App\Http\Controllers;

use App\Models\SubmissionStatusLabFree;

class StatusSubmissionLabFreeController extends Controller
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
        $status = SubmissionStatusLabFree::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $status,
            'info' => 'Berhasil get data status bebas lab'
        ], 200);
    }
}
