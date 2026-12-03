<?php

namespace App\Http\Controllers;

use App\Models\ResearchLabTool;
use App\Models\ResearchUsage;
use App\Models\Tool;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ToolController extends Controller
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
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->uuid) && $request->uuid != '') {
            $where[] = ['uuid', $request->uuid];
        }
        $tool = Tool::with(['lab', 'research_lab_tool', 'research_usage' => function ($query) {
            $query->where('id_jenis_barang', 1)->get();
        }])->where($where)->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('kd_alat', 'like', '%'.$request->search.'%')
                ->orWhere('nama_alat', 'like', '%'.$request->search.'%')
                ->orWhere('keterangan', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        })->get();
        foreach ($tool as $key => $value) {
            $value['flag_dapat_hapus'] = !($value->research_lab_tool->count() > 0 || $value->research_usage->count() > 0);
            unset($value->research_lab_tool);
            unset($value->research_usage);
        }
        return response()->json([
            'status' => 200,
            'data' => $tool,
            'info' => 'Berhasil get data alat'
        ], 200);
    }

    public function index(Request $request)
    {
        $where = [];
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->uuid) && $request->uuid != '') {
            $where[] = ['uuid', $request->uuid];
        }
        $tool = Tool::with('lab')->where('flag_aktif', 1)->where($where)->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('kd_alat', 'like', '%'.$request->search.'%')
                ->orWhere('nama_alat', 'like', '%'.$request->search.'%')
                ->orWhere('keterangan', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        })->get();
        return response()->json([
            'status' => 200,
            'data' => $tool,
            'info' => 'Berhasil get data alat'
        ], 200);
    }

    public function create(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'id_laboratorium' => 'required',
            'kd_alat' => 'required',
            'nama_alat' => 'required',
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

            $toolInsert = [];
            $toolInsert['id_laboratorium'] = $request->id_laboratorium;
            $toolInsert['kd_alat'] = $request->kd_alat;
            $toolInsert['nama_alat'] = $request->nama_alat;
            $toolInsert['keterangan'] = $request->keterangan;

            Tool::insert($toolInsert);

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data alat berhasil disimpan'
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
            'id_laboratorium' => 'required',
            'kd_alat' => 'required',
            'nama_alat' => 'required',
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

            $toolUpdate = [];
            $toolUpdate['id_laboratorium'] = $request->id_laboratorium;
            $toolUpdate['kd_alat'] = $request->kd_alat;
            $toolUpdate['nama_alat'] = $request->nama_alat;
            $toolUpdate['keterangan'] = $request->keterangan;
            $toolUpdate['flag_aktif'] = $request->flag_aktif;

            Tool::where('uuid', $request->uuid)->update($toolUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data alat berhasil diupdate'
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

            $toolUpdate = [];
            $toolUpdate['flag_aktif'] = $request->flag_aktif;
            Tool::where('uuid', $request->uuid)->update($toolUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data alat berhasil diupdate'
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

            $tool = Tool::where('uuid', $request->uuid)->first();

            if (ResearchLabTool::where('id_alat', $tool->id)->first() || ResearchUsage::where('id_jenis_barang', 1)->where('kd_barang', $tool->kd_alat)->first()) {
                return response()->json([
                    'status' => 500,
                    'info' => 'Data alat tidak dapat dihapus'
                ],500);
            } else {

                Tool::where('uuid', $request->uuid)->delete();

                DB::commit();
                return response()->json([
                    'status' => 200,
                    'data' => $request->all(),
                    'info' => 'Data alat berhasil dihapus'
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
