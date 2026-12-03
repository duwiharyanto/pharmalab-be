<?php

namespace App\Http\Controllers;

use App\Models\Catalog;
use Illuminate\Http\Request;

class CatalogController extends Controller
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
        if (isset($request->id_jenis_barang) && $request->id_jenis_barang != 'all') {
            $where[] = ['id_jenis_barang', $request->id_jenis_barang];
        }
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->status) && $request->status != 'all') {
            $where[] = ['kd_status', $request->status];
        }
        $catalog = Catalog::where('flag_aktif', 1)->where($where)->get();
        return response()->json([
            'status' => 200,
            'data' => $catalog,
            'info' => 'Berhasil get data katalog'
        ], 200);
    }
}
