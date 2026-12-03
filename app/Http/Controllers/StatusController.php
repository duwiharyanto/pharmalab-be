<?php

namespace App\Http\Controllers;

use App\Models\Status;

class StatusController extends Controller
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
        $status = Status::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $status,
            'info' => 'Berhasil get data status'
        ], 200);
    }
}
