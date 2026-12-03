<?php

namespace App\Http\Controllers;

use App\Models\Laboratory;
use App\Models\ResearchSurvey;
use App\Models\Test;
use App\Models\User;
use App\Models\VwTest;
use App\Models\VwTestReport;
use App\Utils\FuncValidation;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TestReportController extends Controller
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
        $response = Http::withHeaders([
            'Authorization' => $request->header('Authorization')
        ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
        $user = null;
        if (!isset($request->flag_officer) || $request->flag_officer != '1') {
            $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();
        }

        $where = [];
        if (isset($request->uuid)) {
            $where[] = ['uuid', $request->uuid];
        }
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->search)) {
            $where[] = ['nama_sampel', 'like', '%'.$request->search.'%'];
        }
        $test = VwTest::with(['user',  'history' => ['status_submission'], 'usage_type', 'status_submission', 'sample' => ['condition', 'phase', 'storage', 'status', 'parameter' => ['status', 'parameter_test', 'history_progres' => ['status_progres']]]])->where('flag_aktif', 1)
        ->where($where);
        if (!isset($request->flag_officer) || $request->flag_officer != '1') {
            $test = $test->where('id_user', $user->id);
        }
        if (isset($request->id_status_pengajuan) && $request->id_status_pengajuan != 'all') {
            $test = $test->where('id_pengujian_status_pengajuan', $request->id_status_pengajuan);
        } else {
            $test = $test->whereIn('id_pengujian_status_pengajuan', [10,13,14,15,16]);
        }
        $test = $test->orderBy('created_at', 'desc')->get();

        if (isset($request->uuid)) {
            $alreadyDoneSurvey = ResearchSurvey::where('id_pengujian', $test[0]['id'])->first();
            if ($alreadyDoneSurvey) {
                $test[0]['flag_sudah_survey'] = 1;
            } else {
                $test[0]['flag_sudah_survey'] = 0;
            }
        }
        return response()->json([
            'status' => 200,
            'data' => $test,
            'info' => 'Berhasil get data pengujian LHU'
        ], 200);
    }

    public function setReportAvailable(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'no_surat' => 'required',
            'catatan_surat' => '',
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

            $response = Http::withHeaders([
                'Authorization' => $request->header('Authorization')
            ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
            $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();

            $testReportUpdate = [];
            $testReportUpdate['updated_at'] = Carbon::now();
            $testReportUpdate['user_updated'] = $user->nama;
            $testReportUpdate['catatan_tambahan'] = NULL;
            $testReportUpdate['no_surat'] = $requestData['no_surat'];
            $testReportUpdate['catatan_surat'] = $requestData['catatan_surat'];
            $testReportUpdate['keterangan'] = $requestData['keterangan'];
            $testReportUpdate['tgl_ditetapkan_surat'] = Carbon::now();
            $testReportUpdate['id_pengujian_status_pengajuan'] = 14;

            $laboratory = Laboratory::where('kd_laboratorium', 'OM')->first();
            if (isset($laboratory)) {
                $kalab = User::where('no_induk', $laboratory->nip_kepala)->first();
                if (isset($kalab)) {
                    $testReportUpdate['id_user_penanggungjawab'] = $kalab->id;
                }
            }

            Test::where('uuid', $request['uuid'])->update($testReportUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data pengujian LHU berhasil diubah'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function requestAdditionalDocument(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'deskripsi_request_dokumen_tambahan' => 'required',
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

            $response = Http::withHeaders([
                'Authorization' => $request->header('Authorization')
            ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
            $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();

            $testReportUpdate = [];
            $testReportUpdate['flag_request_dokumen_tambahan'] = 1;
            $testReportUpdate['deskripsi_request_dokumen_tambahan'] = $requestData['deskripsi_request_dokumen_tambahan'];
            $testReportUpdate['tgl_request_dokumen_tambahan'] = Carbon::now();
            $testReportUpdate['user_updated'] = $user->nama;
            $testReportUpdate['catatan_tambahan'] = NULL;
            $testReportUpdate['id_pengujian_status_pengajuan'] = 15;

            Test::where('uuid', $request['uuid'])->update($testReportUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data pengujian LHU berhasil diubah'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function uploadAdditionalDocument(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'file_dokumen_tambahan' => 'required',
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

            $response = Http::withHeaders([
                'Authorization' => $request->header('Authorization')
            ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
            $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();

            $fileExtension = $request->file('file_dokumen_tambahan')->getClientOriginalName(); 
            $file = pathinfo($fileExtension, PATHINFO_FILENAME); 
            $extension = $request->file('file_dokumen_tambahan')->getClientOriginalExtension(); 
            $fileStore = $file . '_' . time() . '.' . $extension; 
            $path = $request->file('file_dokumen_tambahan')->storeAs('document/submission-test', $fileStore, []); 

            $testReportUpdate = [];
            $testReportUpdate['file_dokumen_tambahan'] = $fileStore;
            $testReportUpdate['user_updated'] = $user->nama;
            $testReportUpdate['catatan_tambahan'] = NULL;
            $testReportUpdate['id_pengujian_status_pengajuan'] = 16;

            Test::where('uuid', $request['uuid'])->update($testReportUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data pengujian LHU berhasil diubah'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function print(Request $request) 
    {
        $test = VwTestReport::with(['user', 'sample' => ['parameter' => ['parameter_test']]])->where('uuid', $request->uuid)->first();
        
        return response()->json([
            'status' => 200,
            'data' => $test,
            'info' => 'Berhasil get data print LHU'
        ], 200);
    }
}
