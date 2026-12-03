<?php

namespace App\Http\Controllers;

use App\Models\TestUnit;

class TestUnitController extends Controller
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
        $unit = TestUnit::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $unit,
            'info' => 'Berhasil get data pengujian satuan'
        ], 200);
    }
}
