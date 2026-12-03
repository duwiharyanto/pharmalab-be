<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Unit;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UnitController extends Controller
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

    public function indexMaster(Request $request)
    {
        $where = [];
        if (isset($request->uuid) && $request->uuid != '') {
            $where[] = ['uuid', $request->uuid];
        }
        $unit = Unit::with(['item'])->where($where)->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('kd_satuan', 'like', '%'.$request->search.'%')
                ->orWhere('nama_satuan', 'like', '%'.$request->search.'%')
                ->orWhere('keterangan', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        })->get();
        foreach ($unit as $key => $value) {
            $value['flag_dapat_hapus'] = !($value->item->count() > 0);
            unset($value->item);
        }
        return response()->json([
            'status' => 200,
            'data' => $unit,
            'info' => 'Berhasil get data satuan'
        ], 200);
    }

    public function index(Request $request)
    {
        $where = [];
        if (isset($request->uuid) && $request->uuid != '') {
            $where[] = ['uuid', $request->uuid];
        }
        $unit = Unit::where('flag_aktif', 1)->where($where)->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('kd_satuan', 'like', '%'.$request->search.'%')
                ->orWhere('nama_satuan', 'like', '%'.$request->search.'%')
                ->orWhere('keterangan', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        })->get();
        return response()->json([
            'status' => 200,
            'data' => $unit,
            'info' => 'Berhasil get data satuan'
        ], 200);
    }

    public function create(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'kd_satuan' => '',
            'nama_satuan' => 'required',
            'keterangan' => '',
        ];

        $error = $this->validation($request->all(), $rules);

        if($error != null) {
            return response()->json([
                'status' => 400,
                'info' => $error,
            ], 400);
        }

        try {
            DB::beginTransaction();

            $unitInsert = [];
            $unitInsert['kd_satuan'] = $request->kd_satuan;
            $unitInsert['nama_satuan'] = $request->nama_satuan;
            $unitInsert['keterangan'] = $request->keterangan;

            Unit::insert($unitInsert);

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data satuan berhasil disimpan'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function update(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'kd_satuan' => '',
            'nama_satuan' => 'required',
            'keterangan' => '',
            'flag_aktif' => 'required',
        ];

        $error = $this->validation($request->all(), $rules);

        if($error != null) {
            return response()->json([
                'status' => 400,
                'info' => $error,
            ], 400);
        }

        try {
            DB::beginTransaction();

            $unitUpdate = [];
            $unitUpdate['kd_satuan'] = $request->kd_satuan;
            $unitUpdate['nama_satuan'] = $request->nama_satuan;
            $unitUpdate['keterangan'] = $request->keterangan;
            $unitUpdate['flag_aktif'] = $request->flag_aktif;

            Unit::where('uuid', $request->uuid)->update($unitUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data bahan berhasil diupdate'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function activate(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'flag_aktif' => 'required',
        ];

        $error = $this->validation($request->all(), $rules);

        if($error != null) {
            return response()->json([
                'status' => 400,
                'info' => $error,
            ], 400);
        }

        try {
            DB::beginTransaction();

            $unitUpdate = [];
            $unitUpdate['flag_aktif'] = $request->flag_aktif;
            Unit::where('uuid', $request->uuid)->update($unitUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data satuan berhasil diupdate'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function delete(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
        ];

        $error = $this->validation($request->all(), $rules);

        if($error != null) {
            return response()->json([
                'status' => 400,
                'info' => $error,
            ], 400);
        }

        try {
            DB::beginTransaction();

            $unit = Unit::where('uuid', $request->uuid)->first();

            if (Item::where('satuan', $unit->nama_satuan)->first()) {
                return response()->json([
                    'status' => 500,
                    'info' => 'Data satuan tidak dapat dihapus'
                ],500);
            } else {

                Unit::where('uuid', $request->uuid)->delete();

                DB::commit();
                return response()->json([
                    'status' => 200,
                    'data' => $request->all(),
                    'info' => 'Data satuan berhasil dihapus'
                ], 200);
            }

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }
}
