<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Utils\FuncValidation;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    use FuncValidation;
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
        $rules = [
            'kd_level' => 'in:prodi,fakultas',
        ];

        $error = $this->validation($request->all(), $rules);

        if($error != null) {
            return response()->json([
                'status' => 400,
                'info' => $error,
            ], 400);
        }

        $where = [];
        if (isset($request->kd_level)) {
            if ($request->kd_level == 'prodi') {
                $where[] = ['id_tingkat', 3];
            } else if ($request->kd_level == 'fakultas') {
                $where[] = ['id_tingkat', 2];
            } else {
                $where[] = ['id_tingkat', $request->kd_level];
            }
        }
        if (isset($request->kd_organisasi)) {
            $where[] = ['induk_organisasi', $request->kd_organisasi];
        }
        $org = Organization::where('flag_aktif', 1)->where($where)->get();
        return response()->json([
            'status' => 200,
            'data' => $org,
            'info' => 'Berhasil get data organisasi'
        ], 200);
    }
}
