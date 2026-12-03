<?php

namespace App\Http\Controllers;

use App\Models\ObjectType;
use Illuminate\Http\Request;

class ObjectTypeController extends Controller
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
        if (isset($request->flag_penggunaan) && $request->flag_penggunaan == '0') {
            $where[] = ['flag_penggunaan', 0];
        } else {
            $where[] = ['flag_penggunaan', 1];
        }
        $objectType = ObjectType::where('flag_aktif', 1)->where($where)->get();
        return response()->json([
            'status' => 200,
            'data' => $objectType,
            'info' => 'Berhasil get data jenis barang'
        ], 200);
    }
}
