<?php

namespace App\Http\Controllers;

use App\Models\TestSubmissionSampleStatus;

class TestSubmissionSampleStatusController extends Controller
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
        $role = TestSubmissionSampleStatus::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $role,
            'info' => 'Berhasil get data status sample'
        ], 200);
    }
}
