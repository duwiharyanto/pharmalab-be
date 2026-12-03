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

class OfficerController extends Controller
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
        if (isset($request->flag_aktif) && $request->flag_aktif == '1') {
            $where[] = ['flag_delete', 0];
        }
        $filterLaboratory = isset($request->id_laboratorium) && $request->id_laboratorium != 'all';
        $returnData = [];
        $user = User::with(['admin' => ['lab'], 'role', 'status_verification'])->where('kd_status', 5)->where($where)->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('nama', 'like', '%'.$request->search.'%')
                ->orWhere('email', 'like', '%'.$request->search.'%')
                ->orWhere('no_induk', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        })->orderBy('id_status_verifikasi', 'desc')->orderBy('nama', 'asc')->get();
        foreach ($user as $key => $value) {
            if ($filterLaboratory) {
                $foundLab = false;
            } else {
                $foundLab = true;
            }
            $value['laboratorium'] = '';
            foreach ($value['admin'] as $keyAd => $valueAd) {
                if ($value['laboratorium'] != '') {
                    $value['laboratorium'] = $value['laboratorium'] . ', ';
                }
                $value['laboratorium'] = $value['laboratorium'] . $valueAd['lab']['nama_laboratorium'];

                if ($filterLaboratory && ($request->id_laboratorium == $valueAd['id_laboratorium'])) {
                    $foundLab = true;
                }
            }
            if ($foundLab) {
                $returnData[] = $value;
            }
        }
        return response()->json([
            'status' => 200,
            'data' => $returnData,
            'info' => 'Berhasil get data petugas'
        ], 200);
    }

    public function update(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'nama' => 'required',
            'no_whatsapp' => 'required',
            'no_induk_kepegawaian' => 'required',
            'id_role' => 'required',
            'otoritas_laboratorium' => 'array',
            'flag_aktif' => '',
            'flag_persetujuan' => '',
            'catatan_verifikasi' => '',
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

            if (isset($requestData['flag_persetujuan']) && $requestData['flag_persetujuan'] == '0') {
                User::where('uuid', $requestData['uuid'])->delete();
            } else {
                $officerUpdate = [];
                $officerUpdate['nama'] = $requestData['nama'];
                $officerUpdate['no_hp'] = $requestData['no_whatsapp'];
                $officerUpdate['no_induk'] = $requestData['no_induk_kepegawaian'];
                $officerUpdate['id_role'] = $requestData['id_role'];
                $officerUpdate['flag_aktif'] = $requestData['flag_aktif'];
                $officerUpdate['id_status_verifikasi'] = $requestData['flag_aktif'] == 1 ? 1 : 2;
                if (isset($requestData['catatan_verifikasi'])) {
                    $officerUpdate['catatan_verifikasi'] = $requestData['catatan_verifikasi'];
                }
    
                User::where('uuid', $requestData['uuid'])->update($officerUpdate);
    
                $user = User::where('uuid', $requestData['uuid'])->first();
                
                $allAuthority = LaboratoryAdmin::where('id_user', $user->id)->pluck('id_laboratorium')->toArray();    
                if (isset($requestData['otoritas_laboratorium'])) {
                    foreach ($requestData['otoritas_laboratorium'] as $keyO => $valueO) {
                        if ($valueO) {
                            $findAuthority = LaboratoryAdmin::where('id_user', $user->id)->where('id_laboratorium', $valueO)->first();
                            if (!$findAuthority) {
                                $laboratoryAdminPost = [];
                                $laboratoryAdminPost['id_user'] = $user->id;
                                $laboratoryAdminPost['id_laboratorium'] = $valueO;
                                $laboratoryAdminPost['nip_admin'] = $requestData['no_induk_kepegawaian'];
                                $laboratoryAdminPost['nm_admin'] = $requestData['nama'];
                                LaboratoryAdmin::insert($laboratoryAdminPost);
                            } else {
                                $allAuthority = array_diff($allAuthority, [$valueO]);
                            }
                        }
                    }
                }
                foreach ($allAuthority as $key => $value) {
                    LaboratoryAdmin::where('id_user', $user->id)->where('id_laboratorium', $value)->delete();
                }
            }
            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data petugas berhasil disimpan'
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
                'info' => 'Data petugas berhasil diupdate'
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
                'info' => 'Data petugas berhasil dihapus'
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
