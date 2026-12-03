<?php

namespace App\Http\Controllers;

use App\Models\UsageType;

class UsageTypeController extends Controller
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
        $usageType = UsageType::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $usageType,
            'info' => 'Berhasil get data jenis penggunaan'
        ], 200);
    }
}
