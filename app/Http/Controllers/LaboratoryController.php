<?php

namespace App\Http\Controllers;

use App\Models\Laboratory;
use App\Models\LaboratoryAdmin;
use App\Models\User;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class LaboratoryController extends Controller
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
        if (!(isset($request->flag_lainnya) && $request->flag_lainnya == '1')) {
            $laboratory = Laboratory::where($where)->whereNotIn('kd_laboratorium', ['LN']);
        } else {
            $laboratory = Laboratory::where($where);
        }
        $laboratory = $laboratory->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('kd_laboratorium', 'like', '%'.$request->search.'%')
                ->orWhere('nama_laboratorium', 'like', '%'.$request->search.'%')
                ->orWhere('keterangan', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        });
        if (isset($request->flag_non_laboratorium) && $request->flag_non_laboratorium == '1') {
            $laboratory = $laboratory->whereIn('kd_laboratorium', ['MT', 'FP'])->get();
        } else {
            $laboratory = $laboratory->get();
        }

        return response()->json([
            'status' => 200,
            'data' => $laboratory,
            'info' => 'Berhasil get data laboratorium'
        ], 200);
    }

    public function index(Request $request)
    {
        $where = [];
        if (isset($request->uuid) && $request->uuid != '') {
            $where[] = ['uuid', $request->uuid];
        }
        if (!(isset($request->flag_lainnya) && $request->flag_lainnya == '1')) {
            $laboratory = Laboratory::where('flag_aktif', 1)->where($where)->whereNotIn('kd_laboratorium', ['LN']);
        } else {
            $laboratory = Laboratory::where('flag_aktif', 1)->where($where);
        }
        $laboratory = $laboratory->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('kd_laboratorium', 'like', '%'.$request->search.'%')
                ->orWhere('nama_laboratorium', 'like', '%'.$request->search.'%')
                ->orWhere('keterangan', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        });
        if (isset($request->flag_non_laboratorium) && $request->flag_non_laboratorium == '1') {
            $laboratory = $laboratory->whereIn('kd_laboratorium', ['MT', 'FP'])->get();
        } else {
            $laboratory = $laboratory->get();
        }

        return response()->json([
            'status' => 200,
            'data' => $laboratory,
            'info' => 'Berhasil get data laboratorium'
        ], 200);
    }

    public function getByAuth(Request $request)
    {

        $response = Http::withHeaders([
            'Authorization' => $request->header('Authorization')
        ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
        $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();
        
        $laboratory = [];
        $labAdmin = LaboratoryAdmin::select('id_laboratorium')->where('id_user', $user->id)->get();
        if (count($labAdmin) > 0) {
            $laboratory = Laboratory::whereIn('id', $labAdmin)->where('flag_aktif', 1)->get();
        }

        return response()->json([
            'status' => 200,
            'data' => $laboratory,
            'info' => 'Berhasil get data laboratorium by auth'
        ], 200);
    }

    public function detail(Request $request)
    {
        $laboratory = Laboratory::where('uuid', $request->uuid)->get();
        return response()->json([
            'status' => 200,
            'data' => $laboratory,
            'info' => 'Berhasil get data laboratorium'
        ], 200);
    }

    public function create(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'kd_laboratorium' => 'required',
            'nama_laboratorium' => 'required',
            'nama_singkat' => 'required',
            'satuan' => '',
            'min_waktu_sewa' => 'required',
            'harga_sewa_internal' => 'required',
            'harga_sewa_eksternal' => 'required',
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

            $laboratoryInsert = [];
            $laboratoryInsert['kd_laboratorium'] = $request->kd_laboratorium;
            $laboratoryInsert['nama_laboratorium'] = $request->nama_laboratorium;
            $laboratoryInsert['nm_singkat'] = $request->nama_singkat;
            $laboratoryInsert['satuan'] = $request->satuan;
            $laboratoryInsert['min_waktu_sewa'] = $request->min_waktu_sewa;
            $laboratoryInsert['tarif_internal'] = $request->harga_sewa_internal;
            $laboratoryInsert['tarif_eksternal'] = $request->harga_sewa_eksternal;
            $laboratoryInsert['keterangan'] = $request->keterangan;

            Laboratory::insert($laboratoryInsert);

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data laboratorium berhasil disimpan'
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
            'kd_laboratorium' => 'required',
            'nama_laboratorium' => 'required',
            'nama_singkat' => 'required',
            'satuan' => 'required',
            'min_waktu_sewa' => 'required',
            'harga_sewa_internal' => 'required',
            'harga_sewa_eksternal' => 'required',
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

            $laboratoryUpdate = [];
            $laboratoryUpdate['kd_laboratorium'] = $request->kd_laboratorium;
            $laboratoryUpdate['nama_laboratorium'] = $request->nama_laboratorium;
            $laboratoryUpdate['nm_singkat'] = $request->nama_singkat;
            $laboratoryUpdate['satuan'] = $request->satuan;
            $laboratoryUpdate['min_waktu_sewa'] = $request->min_waktu_sewa;
            $laboratoryUpdate['tarif_internal'] = $request->harga_sewa_internal;
            $laboratoryUpdate['tarif_eksternal'] = $request->harga_sewa_eksternal;
            $laboratoryUpdate['keterangan'] = $request->keterangan;
            $laboratoryUpdate['flag_aktif'] = $request->flag_aktif;

            Laboratory::where('uuid', $request->uuid)->update($laboratoryUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data laboratorium berhasil diupdate'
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

            $laboratoryUpdate = [];
            $laboratoryUpdate['flag_aktif'] = $request->flag_aktif;
            Laboratory::where('uuid', $request->uuid)->update($laboratoryUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data laboratorium berhasil diupdate'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }
}
