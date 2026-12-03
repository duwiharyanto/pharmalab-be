<?php

namespace App\Http\Controllers;

use App\Models\ResearchPurpose;

class ResearchPurposeController extends Controller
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
        $research_purpose = ResearchPurpose::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $research_purpose,
            'info' => 'Berhasil get data tujuan penelitian'
        ], 200);
    }
}
