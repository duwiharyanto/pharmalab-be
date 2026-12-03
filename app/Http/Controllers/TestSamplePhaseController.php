<?php

namespace App\Http\Controllers;

use App\Models\TestSamplePhase;

class TestSamplePhaseController extends Controller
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
        $unit = TestSamplePhase::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $unit,
            'info' => 'Berhasil get data sampel bentuk'
        ], 200);
    }
}
