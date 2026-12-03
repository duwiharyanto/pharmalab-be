<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ReturnDeposit;
use App\Models\Role;
use App\Models\Status;
use App\Models\Test;
use App\Models\TestInvoiceDetail;
use App\Models\TestParameter;
use App\Models\TestSample;
use App\Models\TestSampleParameter;
use App\Models\User;
use App\Models\VwTest;
use App\Models\VwTestBillDetail;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TestController extends Controller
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
        // if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
        //     $where[] = ['id_laboratorium', $request->id_laboratorium];
        // }
        if (isset($request->search)) {
            $where[] = ['nama_sampel', 'like', '%'.$request->search.'%'];
        }
        $test = VwTest::with(['user', 'bill', 'invoice', 'invoice_dp', 'history' => ['status_submission'], 'usage_type', 'status_submission', 'sample' => ['condition', 'phase', 'storage', 'status', 'parameter' => ['status', 'parameter_test', 'user_analyst', 'user_supervisor', 'history_progres' => ['status_progres']]]])->where('flag_aktif', 1)
        ->where($where);
        if (!isset($request->flag_officer) || $request->flag_officer != '1') {
            $test = $test->where('id_user', $user->id);
        } else {
            $officer = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();
            if ($officer->id_role == '2') {
                $test = $test->where('id_user_verifikasi_kalab', $officer->id);
            }
        }
        $test = $test->orderBy('created_at', 'desc')->get();
        foreach ($test as $key => $value) {
            $value['total_harga'] = 0;
            foreach ($value['bill'] as $keyBill => $valueBill) {
                $valueBill->harga_total = $valueBill->harga_pengujian + $valueBill->harga_replikasi;
                $value['total_harga'] += ($valueBill->harga_pengujian + $valueBill->harga_replikasi);
            }
            $value['total_harga_dp'] = $value['total_harga'] / 2;

            $value['total_terbayar'] = 0;
            if (isset($value['invoice_dp'])) {
                $value['total_terbayar'] = $value['invoice_dp']['id_status_pembayaran'] == 3 ? $value['invoice_dp']['total_tagihan'] : 0;
            }
        }
        return response()->json([
            'status' => 200,
            'data' => $test,
            'info' => 'Berhasil get data pengujian parameter'
        ], 200);
    }

    public function create(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'id_jenis_penggunaan' => 'required',
            'catatan_tambahan' => '',
            'sampel.*.nama' => '',
            'sampel.*.jumlah' => '',
            'sampel.*.id_pengujian_bentuk_sampel' => '',
            'sampel.*.id_pengujian_penyimpanan_sampel' => '',
            'sampel.*.id_pengujian_kondisi_sampel' => '',
            'sampel.*.kemasan' => '',
            'sampel.*.file_gambar' => '',
            'sampel.*.parameter_uji.*.id_pengujian_parameter_uji' => '',
            'sampel.*.parameter_uji.*.jumlah_replikasi' => '',
            'sampel.*.parameter_uji.*.flag_replikasi' => '',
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

            $requestData['id_user'] = $user->id;
            
            $testUuid = Str::uuid()->toString();

            Test::insert([
                'id_user' => $requestData['id_user'],
                'id_jenis_penggunaan' => $requestData['id_jenis_penggunaan'],
                'id_pengujian_status_pengajuan' => 1,
                'catatan_tambahan' => $requestData['catatan_tambahan'],
                'uuid' => $testUuid
            ]);

            $findTest = Test::where('uuid', $testUuid)->first();

            foreach ($requestData['sampel'] as $key => $value) {
                if ($request->hasFile('sampel.' . $key . '.file_gambar')) { 

                    $fileExtension = $request->file('sampel.' . $key . '.file_gambar')->getClientOriginalName(); 
                    $file = pathinfo($fileExtension, PATHINFO_FILENAME); 
                    $extension = $request->file('sampel.' . $key . '.file_gambar')->getClientOriginalExtension(); 
                    $fileStore = $file . '_' . time() . '.' . $extension; 
                    $path = $request->file('sampel.' . $key . '.file_gambar')->storeAs('document/submission-test', $fileStore, []); 
                    $value['file_gambar'] = $file . '_' . time() . '.' . $extension;
                }

                $value['id_pengujian'] = $findTest->id;
                $testSampleUuid = Str::uuid()->toString();
                $value['uuid'] = $testSampleUuid;

                $testSamplePost = [];
                foreach ($value as $keysp => $valuesp) {
                    if (!is_array($valuesp)) {
                        $testSamplePost[$keysp] = $valuesp;
                    }
                }

                TestSample::insert($testSamplePost);

                $findTestSample = TestSample::where('uuid', $testSampleUuid)->first();

                foreach ($value['parameter_uji'] as $keyParam => $valueParam) {
                    $valueParam['id_pengujian_sampel'] = $findTestSample->id;
                    $valueParam['id_status_sampel_parameter'] = 1;
                    if ($valueParam['flag_replikasi'] == '0') {
                        $valueParam['jumlah_replikasi'] = 0;
                    }

                    TestSampleParameter::insert($valueParam);
                }
            }

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data pengujian berhasil disimpan'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }


    public function verification(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'role' => 'required',
            'flag_persetujuan' => 'required',
            'catatan_tambahan' => '',
            'id_user_verifikasi_kalab' => '',
            'sampel.*.uuid' => '',
            'sampel.*.file_gambar' => '',
            'sampel.*.id_pengujian_status_sampel' => '',
            'sampel.*.tgl_penerimaan_sampel' => '',
            'sampel.*.parameter_uji.*.uuid' => '',
            'sampel.*.parameter_uji.*.id_status_sampel_parameter' => '',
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

            $totalBill = 0;

            if (strtolower($requestData['role']) == 'admin' || strtolower($requestData['role']) == 'laboran') {
                $statusSelected = 0;
                $verificatorKalabSelected = null;
                switch ($requestData['flag_persetujuan']) {
                    // Disetujui
                    case 1:
                        $statusSelected = 4;
                        $verificatorKalabSelected = null;
                        break;
                    // Ditolak
                    case 0:
                        $statusSelected = 18;
                        $verificatorKalabSelected = null;
                        break;
                    // Perlu verifikasi kalab
                    case 2:
                        $statusSelected = 2;
                        $verificatorKalabSelected = $requestData['id_user_verifikasi_kalab'];
                        break;
                    default:
                        $statusSelected = 1;
                        $verificatorKalabSelected = null;
                        break;
                }

                $testPost = [];
                $testPost['id_pengujian_status_pengajuan'] = $statusSelected;
                $testPost['catatan_tambahan'] = $requestData['catatan_tambahan'];
                $testPost['id_user_verifikasi_kalab'] = $verificatorKalabSelected;
                $testPost['user_updated'] = $user->nama;

                Test::where('uuid', $requestData['uuid'])->update($testPost);
                $test = Test::where('uuid', $requestData['uuid'])->first();

                foreach ($requestData['sampel'] as $keySample => $valueSample) {
                    $testSamplePost = [];
                    $testSamplePost['id_pengujian_status_sampel'] = $valueSample['id_pengujian_status_sampel'];
                    $testSamplePost['tgl_penerimaan_sampel'] = $valueSample['id_pengujian_status_sampel'] == 2 ? $valueSample['tgl_penerimaan_sampel'] : null;

                    if ($request->hasFile('sampel.' . $keySample . '.file_gambar')) { 

                        $fileExtension = $request->file('sampel.' . $keySample . '.file_gambar')->getClientOriginalName(); 
                        $file = pathinfo($fileExtension, PATHINFO_FILENAME); 
                        $extension = $request->file('sampel.' . $keySample . '.file_gambar')->getClientOriginalExtension(); 
                        $fileStore = $file . '_' . time() . '.' . $extension; 
                        $path = $request->file('sampel.' . $keySample . '.file_gambar')->storeAs('document/submission-test', $fileStore, []); 
                        $valueSample['file_gambar'] = $file . '_' . time() . '.' . $extension;
                        $testSamplePost['file_gambar'] = $valueSample['file_gambar'];
                    }

                    TestSample::where('uuid', $valueSample['uuid'])->update($testSamplePost);
                    $testSample = TestSample::where('uuid', $valueSample['uuid'])->first();

                    $invoiceDetail = [];
                    foreach ($valueSample['parameter_uji'] as $keyParam => $valueParam) {
                        $billDetail = VwTestBillDetail::where('uuid_sampel_parameter', $valueParam['uuid'])->first();
                        $testSampleParameterPost = [];
                        if ($testSamplePost['id_pengujian_status_sampel'] == '3') {
                            // Status sampel tidak memenuhi syarat
                            $testSampleParameterPost['id_status_sampel_parameter'] = 4;
                            $testSampleParameterPost['harga_pengujian'] = 0;
                            $testSampleParameterPost['harga_replikasi'] = 0;
                            $testSampleParameterPost['harga_total'] = 0;
                        } else {
                            $testSampleParameterPost['id_status_sampel_parameter'] = $valueParam['id_status_sampel_parameter'];
                            if ($testSampleParameterPost['id_status_sampel_parameter'] == '4') {
                                // Status parameter tidak dapat diterapkan
                                $testSampleParameterPost['harga_pengujian'] = 0;
                                $testSampleParameterPost['harga_replikasi'] = 0;
                                $testSampleParameterPost['harga_total'] = 0;
                            } else {
                                $testSampleParameterPost['harga_pengujian'] = $billDetail->harga_pengujian;
                                $testSampleParameterPost['harga_replikasi'] = $billDetail->harga_replikasi;
                                $testSampleParameterPost['harga_total'] = $billDetail->harga_pengujian + $billDetail->harga_replikasi;
                            }
                        }

                        TestSampleParameter::where('uuid', $valueParam['uuid'])->update($testSampleParameterPost);

                        // prepare bill detail
                        $testSampleParameter = TestSampleParameter::where('uuid', $valueParam['uuid'])->first();
                        $invoiceDetail[] = [
                            'id_pengujian' => $test->id,
                            'id_pengujian_sampel' => $testSample->id,
                            'id_pengujian_sampel_parameter' => $testSampleParameter->id,
                            'id_pengujian_parameter_uji' => $testSampleParameter->id_pengujian_parameter_uji,
                            'jumlah_replikasi' => $testSampleParameter->jumlah_replikasi,
                            'flag_replikasi' => $testSampleParameter->flag_replikasi,
                            'harga_pengujian' => $testSampleParameter->harga_pengujian,
                            'harga_per_replikasi' => $testSampleParameter->harga_replikasi,
                            'harga_replikasi' => $testSampleParameter->flag_replikasi == 1 ? $testSampleParameter->harga_replikasi * $testSampleParameter->jumlah_replikasi : 0,
                            'harga_total' => $testSampleParameter->harga_total,
                        ];

                        // Prepare bill
                        $totalBill += $testSampleParameterPost['harga_total'];
                    }
                }

                if ($statusSelected == 4) {
                    $findTest = Test::where('uuid', $requestData['uuid'])->first();
                    $invoiceUuid = Str::uuid()->toString();

                    $invoicePost = [];
                    $invoicePost['id_pengujian'] = $findTest->id;
                    $invoicePost['kd_jenis_tagihan'] = '04';
                    $invoicePost['besar_invoice'] = $totalBill / 2;
                    $invoicePost['potongan_deposit'] = 0;
                    $invoicePost['total_tagihan'] = $totalBill / 2;
                    $invoicePost['id_jenis_pembiayaan'] = 1;
                    $invoicePost['uuid'] = $invoiceUuid;

                    Invoice::insert($invoicePost);

                    $findInvoice = Invoice::where('uuid', $invoiceUuid)->first();

                    foreach ($invoiceDetail as $key => $value) {
                        $value['id_invoice'] = $findInvoice->id;
                        TestInvoiceDetail::insert($value);
                    }
                }
            } else if (strtolower($requestData['role']) == 'kalab') {
                $statusSelected = 0;
                $verificatorKalabSelected = null;
                switch ($requestData['flag_persetujuan']) {
                    // Disetujui
                    case 1:
                        $statusSelected = 4;
                        $verificatorKalabSelected = null;
                        break;
                    // Ditolak
                    case 0:
                        $statusSelected = 18;
                        $verificatorKalabSelected = null;
                        break;
                    default:
                        $statusSelected = 1;
                        $verificatorKalabSelected = null;
                        break;
                }

                $testPost = [];
                $testPost['id_pengujian_status_pengajuan'] = $statusSelected;
                $testPost['catatan_tambahan'] = $requestData['catatan_tambahan'];
                $testPost['id_user_verifikasi_kalab'] = $verificatorKalabSelected;
                $testPost['user_updated'] = $user->nama;

                Test::where('uuid', $requestData['uuid'])->update($testPost);
                $test = Test::where('uuid', $requestData['uuid'])->first();

                foreach ($requestData['sampel'] as $keySample => $valueSample) {
                    $testSamplePost = [];
                    if ($request->hasFile('sampel.' . $keySample . '.file_gambar')) { 

                        $fileExtension = $request->file('sampel.' . $keySample . '.file_gambar')->getClientOriginalName(); 
                        $file = pathinfo($fileExtension, PATHINFO_FILENAME); 
                        $extension = $request->file('sampel.' . $keySample . '.file_gambar')->getClientOriginalExtension(); 
                        $fileStore = $file . '_' . time() . '.' . $extension; 
                        $path = $request->file('sampel.' . $keySample . '.file_gambar')->storeAs('document/submission-test', $fileStore, []); 
                        $valueSample['file_gambar'] = $file . '_' . time() . '.' . $extension;
                        $testSamplePost['file_gambar'] = $valueSample['file_gambar'];
                    }

                    TestSample::where('uuid', $valueSample['uuid'])->update($testSamplePost);
                    $testSample = TestSample::where('uuid', $valueSample['uuid'])->first();

                    foreach ($valueSample['parameter_uji'] as $keyParam => $valueParam) {
                        $billDetail = VwTestBillDetail::where('uuid_sampel_parameter', $valueParam['uuid'])->first();
                        $testSampleParameterPost = [];
                        if ($testSample->id_pengujian_status_sampel == '3') {
                            // Status sampel tidak memenuhi syarat
                            $testSampleParameterPost['id_status_sampel_parameter'] = 4;
                            $testSampleParameterPost['harga_pengujian'] = 0;
                            $testSampleParameterPost['harga_replikasi'] = 0;
                            $testSampleParameterPost['harga_total'] = 0;
                        } else {
                            $testSampleParameterPost['id_status_sampel_parameter'] = $valueParam['id_status_sampel_parameter'];
                            if ($testSampleParameterPost['id_status_sampel_parameter'] == '4') {
                                // Status parameter tidak dapat diterapkan
                                $testSampleParameterPost['harga_pengujian'] = 0;
                                $testSampleParameterPost['harga_replikasi'] = 0;
                                $testSampleParameterPost['harga_total'] = 0;
                            } else {
                                $testSampleParameterPost['harga_pengujian'] = $billDetail->harga_pengujian;
                                $testSampleParameterPost['harga_replikasi'] = $billDetail->harga_replikasi;
                                $testSampleParameterPost['harga_total'] = $billDetail->harga_pengujian + $billDetail->harga_replikasi;
                            }
                        }

                        TestSampleParameter::where('uuid', $valueParam['uuid'])->update($testSampleParameterPost);

                        // prepare bill detail
                        $testSampleParameter = TestSampleParameter::where('uuid', $valueParam['uuid'])->first();
                        $invoiceDetail[] = [
                            'id_pengujian' => $test->id,
                            'id_pengujian_sampel' => $testSample->id,
                            'id_pengujian_sampel_parameter' => $testSampleParameter->id,
                            'id_pengujian_parameter_uji' => $testSampleParameter->id_pengujian_parameter_uji,
                            'jumlah_replikasi' => $testSampleParameter->jumlah_replikasi,
                            'flag_replikasi' => $testSampleParameter->flag_replikasi,
                            'harga_pengujian' => $testSampleParameter->harga_pengujian,
                            'harga_per_replikasi' => $testSampleParameter->harga_replikasi,
                            'harga_replikasi' => $testSampleParameter->flag_replikasi == 1 ? $testSampleParameter->harga_replikasi * $testSampleParameter->jumlah_replikasi : 0,
                            'harga_total' => $testSampleParameter->harga_total,
                        ];

                        // Prepare bill
                        $totalBill += $testSampleParameterPost['harga_total'];
                    }
                }

                if ($statusSelected == 4) {
                    $findTest = Test::where('uuid', $requestData['uuid'])->first();
                    $invoiceUuid = Str::uuid()->toString();

                    $invoicePost = [];
                    $invoicePost['id_pengujian'] = $findTest->id;
                    $invoicePost['kd_jenis_tagihan'] = '04';
                    $invoicePost['besar_invoice'] = $totalBill / 2;
                    $invoicePost['potongan_deposit'] = 0;
                    $invoicePost['total_tagihan'] = $totalBill / 2;
                    $invoicePost['id_jenis_pembiayaan'] = 1;
                    $invoicePost['uuid'] = $invoiceUuid;

                    Invoice::insert($invoicePost);

                    $findInvoice = Invoice::where('uuid', $invoiceUuid)->first();

                    foreach ($invoiceDetail as $key => $value) {
                        $value['id_invoice'] = $findInvoice->id;
                        TestInvoiceDetail::insert($value);
                    }
                }
            }
            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data pengujian berhasil diverif'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function generateSampleCode(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'sampel.*.uuid' => '',
            'sampel.*.file_gambar' => '',
            'sampel.*.id_pengujian_status_sampel' => '',
            'sampel.*.tgl_penerimaan_sampel' => '',
            'sampel.*.parameter_uji.*.uuid' => '',
            'sampel.*.parameter_uji.*.id_user_analisis' => '',
            'sampel.*.parameter_uji.*.id_user_penyelia' => '',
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

            $statusSelected = 7;

            $testPost = [];
            $testPost['id_pengujian_status_pengajuan'] = $statusSelected;
            $testPost['user_updated'] = $user->nama;

            Test::where('uuid', $requestData['uuid'])->update($testPost);

            foreach ($requestData['sampel'] as $keySample => $valueSample) {
                $testSamplePost = [];
                $testSamplePost['id_pengujian_status_sampel'] = $valueSample['id_pengujian_status_sampel'];
                $testSamplePost['tgl_penerimaan_sampel'] = $valueSample['id_pengujian_status_sampel'] == 2 ? $valueSample['tgl_penerimaan_sampel'] : null;

                if ($request->hasFile('sampel.' . $keySample . '.file_gambar')) { 

                    $fileExtension = $request->file('sampel.' . $keySample . '.file_gambar')->getClientOriginalName(); 
                    $file = pathinfo($fileExtension, PATHINFO_FILENAME); 
                    $extension = $request->file('sampel.' . $keySample . '.file_gambar')->getClientOriginalExtension(); 
                    $fileStore = $file . '_' . time() . '.' . $extension; 
                    $path = $request->file('sampel.' . $keySample . '.file_gambar')->storeAs('document/submission-test', $fileStore, []); 
                    $valueSample['file_gambar'] = $file . '_' . time() . '.' . $extension;
                    $testSamplePost['file_gambar'] = $valueSample['file_gambar'];
                }

                TestSample::where('uuid', $valueSample['uuid'])->update($testSamplePost);

                foreach ($valueSample['parameter_uji'] as $keyParam => $valueParam) {
                    $testSampleParameterPost = [];
                    $testSampleParameterPost['id_user_analisis'] = $valueParam['id_user_analisis'];
                    $testSampleParameterPost['id_user_penyelia'] = $valueParam['id_user_penyelia'];

                    TestSampleParameter::where('uuid', $valueParam['uuid'])->update($testSampleParameterPost);
                }
            }
            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data pengujian berhasil generate kode'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function generateRepaymentInvoice(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'catatan_tambahan' => '',
            'nominal_akhir' => 'required',
            'tagihan.*.uuid' => '',
            'tagihan.*.harga_pengujian' => '',
            'tagihan.*.harga_replikasi' => '',
            'tagihan.*.harga_total' => '',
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

            $findTest = Test::where('uuid', $requestData['uuid'])->first();
            foreach ($requestData['tagihan'] as $keyParam => $valueParam) {
                $testParameterUpdate = [];
                $testParameterUpdate['harga_pengujian'] = $valueParam['harga_pengujian'];
                $testParameterUpdate['harga_replikasi'] = $valueParam['harga_replikasi'];
                $testParameterUpdate['harga_total'] = $valueParam['harga_total'];
                TestSampleParameter::where('uuid', $valueParam['uuid'])->update($testParameterUpdate);

                $testSampleParameter = TestSampleParameter::where('uuid', $valueParam['uuid'])->first();
                $testParameter = TestParameter::where('id', $testSampleParameter['id_pengujian_parameter_uji'])->first();
                $userInvoice = User::where('id', $findTest->id_user)->first();
                $invoiceDetail[] = [
                    'id_pengujian_sampel' => $testSampleParameter['id_pengujian_sampel'],
                    'id_pengujian_sampel_parameter' => $testSampleParameter['id'],
                    'id_pengujian_parameter_uji' => $testSampleParameter['id_pengujian_parameter_uji'],
                    'jumlah_replikasi' => $testSampleParameter['jumlah_replikasi'],
                    'flag_replikasi' => $testSampleParameter['flag_replikasi'],
                    'harga_pengujian' => $testSampleParameter['harga_pengujian'],
                    'harga_per_replikasi' => $userInvoice['kd_program_studi'] == '613' || $userInvoice['kd_program_studi'] == '615' || $userInvoice['kd_program_studi'] == '616' || $userInvoice['kd_program_studi'] == '924' || $userInvoice['kd_program_studi'] == '939' ? $testParameter['harga_replikasi_internal'] : $testParameter['harga_replikasi_eksternal'],
                    'harga_replikasi' => $testSampleParameter['harga_replikasi'],
                    'harga_total' => $testSampleParameter['harga_total'],
                ];
            }

            $testUpdate = [];
            $testUpdate['catatan_tambahan'] = $requestData['catatan_tambahan'];

            if ($requestData['nominal_akhir'] > 0) {
                // Generate invoice pelunasan
                $testUpdate['id_pengujian_status_pengajuan'] = 11;

                $findTest = Test::where('uuid', $requestData['uuid'])->first();
                $invoiceUuid = Str::uuid()->toString();

                $invoicePost = [];
                $invoicePost['id_pengujian'] = $findTest->id;
                $invoicePost['kd_jenis_tagihan'] = '05';
                $invoicePost['besar_invoice'] = $requestData['nominal_akhir'];
                $invoicePost['potongan_deposit'] = 0;
                $invoicePost['total_tagihan'] = $requestData['nominal_akhir'];
                $invoicePost['id_jenis_pembiayaan'] = 1;
                $invoicePost['uuid'] = $invoiceUuid;

                Invoice::insert($invoicePost);

                $findInvoice = Invoice::where('uuid', $invoiceUuid)->first();

                foreach ($invoiceDetail as $key => $value) {
                    $value['id_invoice'] = $findInvoice->id;
                    $value['id_pengujian'] = $findTest->id;
                    TestInvoiceDetail::insert($value);
                }
            } else {
                // Pengembalian dana
                $testUpdate['id_pengujian_status_pengajuan'] = 9;

                $findTest = Test::where('uuid', $requestData['uuid'])->first();
                $findInvoice = Invoice::where('id_pengujian', $findTest->id)->where('kd_jenis_tagihan', '04')->first();
                $findInvoiceRefund = Invoice::where('id_pengujian', $findTest->id)->where('kd_jenis_tagihan', '05')->first();
                if ($findInvoice && !isset($findInvoiceRefund)) {
                    $returnDepositInsert = [];
                    $returnDepositInsert['id_invoice'] = $findInvoice->id;
                    $returnDepositInsert['id_status_pengembalian_deposit'] = 1;
                    $returnDepositInsert['nominal_pengembalian'] = abs($requestData['nominal_akhir']);
                    $returnDepositInsert['no_rekening_tujuan'] = $findInvoice->no_rekening_pembayaran;
                    $returnDepositInsert['nama_bank_tujuan'] = $findInvoice->bank_pembayaran;
                    $returnDepositInsert['nama_pemilik_rekening_tujuan'] = $findInvoice->nama_rekening_pembayaran;

                    ReturnDeposit::insert($returnDepositInsert);
                }
            }

            Test::where('uuid', $requestData['uuid'])->update($testUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data pengujian generate tagihan pelunasan berhasil'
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
