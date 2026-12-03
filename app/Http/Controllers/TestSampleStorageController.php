<?php

namespace App\Http\Controllers;

use App\Models\TestSampleStorage;

class TestSampleStorageController extends Controller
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
        $unit = TestSampleStorage::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $unit,
            'info' => 'Berhasil get data sampel penyimpanan'
        ], 200);
    }
}
