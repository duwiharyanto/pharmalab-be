<?php

namespace App\Http\Controllers;

use App\Models\College;

class CollegeController extends Controller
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
        $college = College::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $college,
            'info' => 'Berhasil get data perguruan tinggi'
        ], 200);
    }
}
