<?php

namespace App\Http\Controllers;

use App\Models\Lecturer;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LecturerController extends Controller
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

    public function index()
    {
        $lecturer = Lecturer::where('flag_aktif', 1)->get();
        return response()->json([
            'status' => 200,
            'data' => $lecturer,
            'info' => 'Berhasil get data dosen'
        ], 200);
    }

    public function indexMaster(Request $request)
    {
        $where = [];
        if (isset($request->status_dosen) && $request->status_dosen != 'all') {
            $where[] = ['flag_aktif', $request->status_dosen];
        }
        if (isset($request->uuid) && $request->uuid != '') {
            $where[] = ['uuid', $request->uuid];
        }
        $lecturer = Lecturer::select(['nama_dosen as nama', 'nip_dosen as nik', 'email', 'no_hp as no_telepon', 'flag_aktif', 'uuid'])->where($where)
        ->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('nama_dosen', 'like', '%'.$request->search.'%')
                ->orWhere('nip_dosen', 'like', '%'.$request->search.'%')
                ->orWhere('email', 'like', '%'.$request->search.'%')
                ->orWhere('no_hp', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        })->get();
        return response()->json([
            'status' => 200,
            'data' => $lecturer,
            'info' => 'Berhasil get data dosen'
        ], 200);
    }

    public function create(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'nama' => 'required',
            'email' => 'required',
            'nik' => 'required',
            'no_telepon' => '',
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

            $lecturerInsert = [];
            $lecturerInsert['nip_dosen'] = $request->nik;
            $lecturerInsert['nama_dosen'] = $request->nama;
            $lecturerInsert['email'] = $request->email;
            $lecturerInsert['no_hp'] = $request->no_telepon;

            Lecturer::insert($lecturerInsert);

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data dosen berhasil disimpan'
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
            'nama' => 'required',
            'email' => 'required',
            'nik' => 'required',
            'no_telepon' => '',
            'flag_aktif' => 'required'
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

            $lecturerUpdate = [];
            $lecturerUpdate['nip_dosen'] = $request->nik;
            $lecturerUpdate['nama_dosen'] = $request->nama;
            $lecturerUpdate['email'] = $request->email;
            $lecturerUpdate['no_hp'] = $request->no_telepon;
            $lecturerUpdate['flag_aktif'] = $request->flag_aktif;

            Lecturer::where('uuid', $request->uuid)->update($lecturerUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data dosen berhasil diupdate'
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

            $lecturerUpdate = [];
            $lecturerUpdate['flag_aktif'] = $request->flag_aktif;
            Lecturer::where('uuid', $request->uuid)->update($lecturerUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data dosen berhasil diupdate'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    // public function delete(Request $request)
    // {
    //     $requestData = $request->all();
    //     $rules = [
    //         'uuid' => 'required',
    //     ];

    //     $error = $this->validation($request->all(), $rules);

    //     if($error != null) {
    //         return response()->json([
    //             'status' => 400,
    //             'info' => $error,
    //         ], 400);
    //     }

    //     try {
    //         DB::beginTransaction();

    //         $tool = Lecturer::where('uuid', $request->uuid)->first();

    //         if (ResearchLabTool::where('id_alat', $tool->id)->first() || ResearchUsage::where('id_jenis_barang', 1)->where('kd_barang', $tool->kd_alat)->first()) {
    //             return response()->json([
    //                 'status' => 500,
    //                 'info' => 'Data alat tidak dapat dihapus'
    //             ],500);
    //         } else {

    //             Tool::where('uuid', $request->uuid)->delete();

    //             DB::commit();
    //             return response()->json([
    //                 'status' => 200,
    //                 'data' => $request->all(),
    //                 'info' => 'Data alat berhasil dihapus'
    //             ], 200);
    //         }

    //     }catch (Exception $e) {
    //         DB::rollBack();
    //         return response()->json([
    //             'status' => 500,
    //             'info' => $e->getMessage()
    //         ],500);
    //     }
    // }
}
