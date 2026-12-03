<?php

namespace App\Http\Controllers;

use App\Models\LaboratoryAdmin;
use App\Models\User;
use App\Utils\FuncValidation;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;

class RegistrantController extends Controller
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
        $where = [];
        if (isset($request->uuid)) {
            $where[] = ['uuid', $request->uuid];
        }
        if (isset($request->id_role) && $request->id_role != 'all') {
            $where[] = ['id_role', $request->id_role];
        }
        if (isset($request->id_status_verifikasi) && $request->id_status_verifikasi != 'all') {
            $where[] = ['id_status_verifikasi', $request->id_status_verifikasi];
        }
        $user = User::with(['role', 'status_verification'])->whereNot('kd_status', 5)->where('flag_delete', 0)->where($where)->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('nama', 'like', '%'.$request->search.'%')
                ->orWhere('email', 'like', '%'.$request->search.'%')
                ->orWhere('no_induk', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        })->orderBy('id_status_verifikasi', 'desc')->orderBy('nama', 'asc')->get();
        
        return response()->json([
            'status' => 200,
            'data' => $user,
            'info' => 'Berhasil get data pendaftar'
        ], 200);
    }

    public function update(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'kd_status'  => 'required',
            'no_induk' => '',
            'nama' => 'required',
            'email' => 'required',
            'no_hp' => 'required',
            'kd_institusi' => '',
            'nama_institusi' => '',
            'nama_perguruan_tinggi' => '',
            'kd_fakultas' => '',
            'nama_fakultas' => '',
            'kd_program_studi' => '',
            'nama_program_studi' => '',
            'flag_aktif' => '',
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

            if (isset($requestData['nama_fakultas'])) {
                if ($requestData['kd_fakultas'] == $requestData['nama_fakultas']) {
                    $requestData['kd_fakultas'] = '';
                }
            }
            if (isset($requestData['nama_program_studi'])) {
                if ($requestData['kd_program_studi'] == $requestData['nama_program_studi']) {
                    $requestData['kd_program_studi'] = '';
                }
            }

            $registrantUpdate = [];
            $registrantUpdate['kd_status'] = $requestData['kd_status'];
            $registrantUpdate['no_induk'] = $requestData['no_induk'];
            $registrantUpdate['nama'] = $requestData['nama'];
            $registrantUpdate['email'] = $requestData['email'];
            $registrantUpdate['no_hp'] = $requestData['no_hp'];
            $registrantUpdate['kd_institusi'] = $requestData['kd_institusi'];
            $registrantUpdate['nama_institusi'] = $requestData['nama_institusi'];
            $registrantUpdate['nama_perguruan_tinggi'] = $requestData['nama_perguruan_tinggi'];
            $registrantUpdate['kd_fakultas'] = $requestData['kd_fakultas'];
            $registrantUpdate['nama_fakultas'] = $requestData['nama_fakultas'];
            $registrantUpdate['kd_program_studi'] = $requestData['kd_program_studi'];
            $registrantUpdate['nama_program_studi'] = $requestData['nama_program_studi'];
            $registrantUpdate['flag_aktif'] = $requestData['flag_aktif'];
            $registrantUpdate['id_status_verifikasi'] = $requestData['flag_aktif'] == 1 ? 1 : 2;

            User::where('uuid', $requestData['uuid'])->update($registrantUpdate);

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data pendaftar berhasil disimpan'
            ], 201);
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

            User::where('uuid', $requestData['uuid'])->update([
                'flag_aktif' => $requestData['flag_aktif'],
                'id_status_verifikasi' => $requestData['flag_aktif'] == 1 ? 1 : 2
            ]);

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data pendaftar berhasil diupdate'
            ], 201);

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

            User::where('uuid', $requestData['uuid'])->update([
                'flag_aktif' => 0,
                'flag_delete' => 1,
                'deleted_at' => Carbon::now()
            ]);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data pendaftar berhasil dihapus'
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
