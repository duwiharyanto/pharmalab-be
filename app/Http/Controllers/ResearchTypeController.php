<?php

namespace App\Http\Controllers;

use App\Models\ResearchType;

class ResearchTypeController extends Controller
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
        $researchType = ResearchType::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $researchType,
            'info' => 'Berhasil get data jenis penelitian'
        ], 200);
    }
}
