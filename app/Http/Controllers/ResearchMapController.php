<?php

namespace App\Http\Controllers;

use App\Models\ResearchMap;

class ResearchMapController extends Controller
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
        $researchMap = ResearchMap::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $researchMap,
            'info' => 'Berhasil get data peta penelitian'
        ], 200);
    }
}
