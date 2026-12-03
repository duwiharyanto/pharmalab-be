<?php

namespace App\Http\Controllers;

use App\Models\TestSubmissionSampleParameterStatus;
use Illuminate\Http\Request;

class TestSubmissionSampleParameterStatusController extends Controller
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

    public function index(Request $request)
    {
        $where = [];
        $role = TestSubmissionSampleParameterStatus::where('flag_aktif', 1);
        if (isset($request->role)) {
            if (strtolower($request->role) == 'admin') {
                $role = $role->whereIn('kd_status_sampel_parameter', array('2','3','4'));
            } else if (strtolower($request->role) == 'kalab') {
                $role = $role->whereIn('kd_status_sampel_parameter', array('3','4'));
            }
        }
        $role = $role->get();
        return response()->json([
            'status' => 200,
            'data' => $role,
            'info' => 'Berhasil get data status sample parameter'
        ], 200);
    }
}
