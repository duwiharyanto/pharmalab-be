<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Status;

class RoleController extends Controller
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
        $role = Role::where('id', '!=', 0)->where('id', '!=', 1)->where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $role,
            'info' => 'Berhasil get data role'
        ], 200);
    }
}
