<?php

namespace App\Http\Controllers;

use App\Models\Institute;

class InstituteController extends Controller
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
        $institute = Institute::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $institute,
            'info' => 'Berhasil get data institut'
        ], 200);
    }
}
