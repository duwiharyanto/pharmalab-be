<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ReturnDeposit;
use App\Models\Test;
use App\Models\TestParameterProgressHistory;
use App\Models\TestSampleParameter;
use App\Models\User;
use App\Models\VwTestAnalysis;
use App\Utils\FuncValidation;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class TestSampleAnalysisController extends Controller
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
        $testAnalysis = VwTestAnalysis::with(['user', 'user_analyst', 'user_supervisor', 'status_progres', 'history' => ['status_progres'], 'parameter' => ['status', 'parameter_test', 'sample' => ['condition', 'phase', 'storage', 'status']]])->where('flag_aktif', 1)
        ->where($where);
        if (!isset($request->flag_officer) || $request->flag_officer != '1') {
            $testAnalysis = $testAnalysis->where('id_user', $user->id);
        }
        $testAnalysis = $testAnalysis->orderBy('created_at', 'desc')->get();
        return response()->json([
            'status' => 200,
            'data' => $testAnalysis,
            'info' => 'Berhasil get data pengujian analisis'
        ], 200);
    }

    public function indexAnalyst(Request $request)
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
        $testAnalysis = VwTestAnalysis::with(['user', 'user_analyst', 'user_supervisor', 'status_progres', 'history' => ['status_progres'], 'parameter' => ['status', 'parameter_test', 'sample' => ['condition', 'phase', 'storage', 'status']]])->where('flag_aktif', 1)
        ->where($where);
        if (!isset($request->flag_officer) || $request->flag_officer != '1') {
            $testAnalysis = $testAnalysis->where('id_user', $user->id);
        } else {
            $officer = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();
            $testAnalysis = $testAnalysis->where('id_user_analisis', $officer->id);
        }
        $testAnalysis = $testAnalysis->orderBy('created_at', 'desc')->get();
        return response()->json([
            'status' => 200,
            'data' => $testAnalysis,
            'info' => 'Berhasil get data pengujian analisis'
        ], 200);
    }

    public function indexSupervisor(Request $request)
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
        $testAnalysis = VwTestAnalysis::with(['user', 'user_analyst', 'user_supervisor', 'status_progres', 'history' => ['status_progres'], 'parameter' => ['status', 'parameter_test', 'sample' => ['condition', 'phase', 'storage', 'status']]])->where('flag_aktif', 1)
        ->where($where);
        if (!isset($request->flag_officer) || $request->flag_officer != '1') {
            $testAnalysis = $testAnalysis->where('id_user', $user->id);
        } else {
            $officer = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();
            $testAnalysis = $testAnalysis->where('id_user_penyelia', $officer->id);
        }
        $testAnalysis = $testAnalysis->orderBy('created_at', 'desc')->get();
        return response()->json([
            'status' => 200,
            'data' => $testAnalysis,
            'info' => 'Berhasil get data pengujian analisis'
        ], 200);
    }

    public function progressDetail(Request $request)
    {
        $where = [];
        if (isset($request->uuid)) {
            $where[] = ['uuid', $request->uuid];
        }
        $testAnalysis = TestParameterProgressHistory::with(['status_progres', 'parameter' => ['parameter_test']])->where('flag_aktif', 1)->where($where)->get();
        return response()->json([
            'status' => 200,
            'data' => $testAnalysis,
            'info' => 'Berhasil get data pengujian analisis detail progres'
        ], 200);
    }

    public function updateStart(Request $request)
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

            $response = Http::withHeaders([
                'Authorization' => $request->header('Authorization')
            ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
            $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();

            $testSampleParameterUpdate = [];
            $testSampleParameterUpdate['updated_at'] = Carbon::now();
            $testSampleParameterUpdate['user_updated'] = $user->nama;
            $testSampleParameterUpdate['catatan_tambahan'] = NULL;
            $testSampleParameterUpdate['id_status_progres_parameter'] = 1;

            TestSampleParameter::where('uuid', $request['uuid'])->update($testSampleParameterUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data laporan analisis berhasil dimulai'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function updateCancel(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'catatan' => 'required',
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

            $testSampleParameterUpdate = [];
            $testSampleParameterUpdate['updated_at'] = Carbon::now();
            $testSampleParameterUpdate['user_updated'] = $user->nama;
            $testSampleParameterUpdate['catatan_tambahan'] = $requestData['catatan'];
            $testSampleParameterUpdate['id_status_progres_parameter'] = 7;

            TestSampleParameter::where('uuid', $request['uuid'])->update($testSampleParameterUpdate);

            $findPengujian = VwTestAnalysis::where('uuid', $request['uuid'])->first();

            if (isset($findPengujian)) {
                $findOtherParameterNotCanceled = DB::table('vw_pengujian_analisis')->where('id', $findPengujian->id)->whereNot('id_status_progres_parameter', 7)->first();
                if (!isset($findOtherParameterNotCanceled)) {
                    Test::where('id', $findPengujian->id)->update(['id_pengujian_status_pengajuan' => 17]);

                    $findInvoice = Invoice::where('id_pengujian', $findPengujian->id)->where('kd_jenis_tagihan', '04')->first();
                    $findInvoiceRefund = Invoice::where('id_pengujian', $findPengujian->id)->where('kd_jenis_tagihan', '05')->first();
                    if ($findInvoice && !isset($findInvoiceRefund)) {
                        $returnDepositInsert = [];
                        $returnDepositInsert['id_invoice'] = $findInvoice->id;
                        $returnDepositInsert['id_status_pengembalian_deposit'] = 1;
                        $returnDepositInsert['nominal_pengembalian'] = $findInvoice->total_tagihan;
                        $returnDepositInsert['no_rekening_tujuan'] = $findInvoice->no_rekening_pembayaran;
                        $returnDepositInsert['nama_bank_tujuan'] = $findInvoice->bank_pembayaran;
                        $returnDepositInsert['nama_pemilik_rekening_tujuan'] = $findInvoice->nama_rekening_pembayaran;

                        ReturnDeposit::insert($returnDepositInsert);
                    }
                }
            }

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data laporan analisis berhasil dibatalkan'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function updateRequestDone(Request $request)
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

            $response = Http::withHeaders([
                'Authorization' => $request->header('Authorization')
            ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
            $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();

            $testSampleParameterUpdate = [];
            $testSampleParameterUpdate['updated_at'] = Carbon::now();
            $testSampleParameterUpdate['user_updated'] = $user->nama;
            $testSampleParameterUpdate['catatan_tambahan'] = NULL;
            $testSampleParameterUpdate['id_status_progres_parameter'] = 5;

            TestSampleParameter::where('uuid', $request['uuid'])->update($testSampleParameterUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data laporan analisis pengajuan selesai berhasil diajukan'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function verificationRequestDone(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'flag_disetujui' => 'required',
            'catatan' => '',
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

            $testSampleParameterUpdate = [];
            $testSampleParameterUpdate['updated_at'] = Carbon::now();
            $testSampleParameterUpdate['user_updated'] = $user->nama;
            $testSampleParameterUpdate['catatan_tambahan'] = $requestData['catatan'];
            $testSampleParameterUpdate['id_status_progres_parameter'] = $requestData['flag_disetujui'] == 1 ? 6 : 8;

            TestSampleParameter::where('uuid', $request['uuid'])->update($testSampleParameterUpdate);

            $findPengujian = VwTestAnalysis::where('uuid', $request['uuid'])->first();

            if (isset($findPengujian)) {
                $findOtherParameterNotDone = DB::table('vw_pengujian_analisis')->where('id', $findPengujian->id)->where('id_status_sampel_parameter', 3)->where(function ($query) {
                    $query->whereNotIn('id_status_progres_parameter', [6,7])->orWhereNull('id_status_progres_parameter');
                })->first();
                if (!isset($findOtherParameterNotDone)) {
                    Test::where('id', $findPengujian->id)->update(['id_pengujian_status_pengajuan' => 8]);
                }
            }

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data laporan analisis pengajuan selesai berhasil diverifikasi'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function updateMethod(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'metode_uji' => 'required',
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

            $testSampleParameterUpdate = [];
            $testSampleParameterUpdate['metode_uji'] = $requestData['metode_uji'];

            TestSampleParameter::where('uuid', $request['uuid'])->update($testSampleParameterUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data laporan analisis pengajuan metode uji berhasil diupdate'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function createReport(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'jenis_laporan' => 'required',
            'tanggal' => 'required',
            'jam' => 'required',
            'isi' => 'required',
            'hasil_pengujian' => '',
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

            $testSampleParameterUpdate = [];
            $testSampleParameterUpdate['updated_at'] = Carbon::parse($requestData['tanggal'] . ' ' . $requestData['jam']);
            $testSampleParameterUpdate['user_updated'] = $user->nama;
            $testSampleParameterUpdate['catatan_tambahan'] = $requestData['isi'];
            if (strtolower($requestData['jenis_laporan']) === 'akhir' ) {
                $testSampleParameterUpdate['id_status_progres_parameter'] = 4;
                $testSampleParameterUpdate['hasil_pengujian'] = $requestData['hasil_pengujian'];
            } else if (strtolower($requestData['jenis_laporan']) === 'review' ) {
                $testSampleParameterUpdate['id_status_progres_parameter'] = 3;
            } else {
                $testSampleParameterUpdate['id_status_progres_parameter'] = 2;
                $testSampleParameterUpdate['catatan_tambahan'] = $requestData['isi'];
            }
            TestSampleParameter::where('uuid', $request['uuid'])->update($testSampleParameterUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data laporan analisis berhasil disimpan'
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
