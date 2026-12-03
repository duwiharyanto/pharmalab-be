<?php

namespace App\Http\Controllers;

use App\Mail\InvoiceMail;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Test;
use App\Models\User;
use App\Models\VwDetailInvoice;
use App\Models\VwTest;
use App\Models\VwTestPayment;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class TestPaymentController extends Controller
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
        if (!isset($request->flag_officer) || $request->flag_officer != '1') {
            $where[] = ['id_user', $user->id];
        }
        if (isset($request->uuid)) {
            $where[] = ['uuid', $request->uuid];
        }
        if (isset($request->search)) {
            $where[] = ['nama_sampel', 'like', '%'.$request->search.'%'];
        }
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id_laboratorium', $request->id_laboratorium];
        }
        $researchPayment = VwTest::where('flag_aktif', 1)->where($where)->whereNotNull('id_status_pembayaran')->orderBy('updated_at', 'desc')->get();

        return response()->json([
            'status' => 200,
            'data' => $researchPayment,
            'info' => 'Berhasil get data pengujian pembayaran'
        ], 200);
    }

    // public function bill(Request $request) 
    // {
    //     $research = Research::where('uuid', $request->uuid_penelitian)->first();
    //     $bill = [];
    //     $where = [];
    //     if ($research) {
    //         if (isset($request->search)) {
    //             $where[] = ['nama_tagihan', 'like', '%'.$request->search.'%'];
    //         }
    //         $bill = VwResearchBill::where('id_penelitian', $research->id)->where($where)->orderBy('created_at', 'desc')->get();

    //         foreach ($bill as $key => $value) {
    //             if ($value->tgl_penggunaan) {
    //                 $value->nama_detail_tagihan = \Carbon\Carbon::parse($value->tgl_penggunaan)->locale('id')->isoFormat('DD MMMM YYYY');
    //             }
    //             $value->tagihan = $value->nama_tagihan . ' ' . $value->nama_detail_tagihan;
    //         }
    //     }

    //     return response()->json([
    //         'status' => 200,
    //         'data' => $bill,
    //         'info' => 'Berhasil get data penelitian tagihan'
    //     ], 200);
    // }

    public function bill(Request $request)
    {
        $invoice = null;
        if (isset($request->uuid)) {
            $invoice = VwTestPayment::where('uuid_invoice', $request->uuid)->first();
        }

        return response()->json([
            'status' => 200,
            'data' => $invoice,
            'info' => 'Berhasil get data pengujian invoice bill'
        ], 200);
    }

    public function invoice(Request $request)
    {
        $invoice = [];
        $where = [];
        $whereTest = [];
        if (isset($request->search)) {
            $where[] = ['no_invoice', 'like', '%'.$request->search.'%'];
        }
        if (isset($request->no_invoice)) {
            $where[] = ['no_invoice', $request->no_invoice];
        }
        if (isset($request->uuid)) {
            $where[] = ['uuid', $request->uuid];
        }
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $whereTest[] = ['id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->id_jenis_penggunaan) && $request->id_jenis_penggunaan != 'all') {
            $whereTest[] = ['id_jenis_penggunaan', $request->id_jenis_penggunaan];
        }
        if (isset($request->id_status_pembayaran) && $request->id_status_pembayaran != 'all') {
            $where[] = ['id_status_pembayaran', $request->id_status_pembayaran];
        }
        if (isset($request->uuid_pengujian)) {
            $whereTest[] = ['uuid', $request->uuid_pengujian];
        }
        
        $test = Test::where($whereTest)->pluck('id')->toArray();
        if ($test) {
            $invoice = Invoice::with(['status_payment'])->whereIn('id_pengujian', $test)->where($where)->orderBy('created_at', 'desc')->get();
        }

        return response()->json([
            'status' => 200,
            'data' => $invoice,
            'info' => 'Berhasil get data pengujian invoice'
        ], 200);
    }

    public function detailInvoice(Request $request)
    {
        $invoice = null;
        if (isset($request->uuid)) {
            $invoice = Invoice::with(['status_payment'])->where('uuid', $request->uuid)->first();
        }

        return response()->json([
            'status' => 200,
            'data' => $invoice,
            'info' => 'Berhasil get data pengujian invoice detail'
        ], 200);
    }

    // public function createInvoice(Request $request)
    // {
    //     $requestData = $request->all();
    //     $rules = [
    //         'uuid_penelitian' => 'required',
    //         'uuid_tagihan' => 'array',
    //         'id_jenis_pembiayaan' => 'required',
    //         'nik_dosen_pembiayaan' => '',
    //         'nama_dosen_pembiayaan' => '',
    //         'nama_pembiayaan' => ''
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

    //         $response = Http::withHeaders([
    //             'Authorization' => $request->header('Authorization')
    //         ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
    //         $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();

    //         $research = Research::with(['user'])->where('uuid', $request->uuid_penelitian)->first();

    //         $totalBill = 0;
    //         $invoiceDetail = [];
    //         foreach ($request->uuid_tagihan as $key => $value) {
    //             $findResearchUsageHistory = ResearchUsageHistory::where('uuid', $value)->where('id_status_pengajuan', 11)->where('flag_sudah_generate_invoice', 0)->first();
    //             if ($findResearchUsageHistory) {
    //                 $findResearchUsage = ResearchUsage::where('id_riwayat_penggunaan', $findResearchUsageHistory->id)->get();
    //                 foreach ($findResearchUsage as $keyRU => $valueRU) {
    //                     $invDetail['tgl_penambahan_barang'] = $valueRU->created_at;
    //                     $invDetail['id_jenis_barang'] = $valueRU->id_jenis_barang;
    //                     $invDetail['kd_barang'] = $valueRU->kd_barang;
    //                     $invDetail['nama_barang'] = $valueRU->nama_barang;
    //                     $invDetail['jlh_penggunaan'] = $valueRU->jlh_penggunaan;
    //                     $invDetail['satuan'] = $valueRU->satuan;
    //                     $invDetail['harga_satuan'] = $valueRU->harga_satuan;
    //                     $invDetail['harga_total'] = $valueRU->harga_total;
    //                     array_push($invoiceDetail, $invDetail);
    //                     $totalBill = $totalBill + $valueRU->harga_total;
    //                 }
    //                 ResearchUsageHistory::where('uuid', $value)->update(['flag_sudah_generate_invoice' => 1]);
    //             }
    //         }

    //         if ($totalBill > 0) {
    //             $depositLeft = $research->sisa_deposit ? $research->sisa_deposit : 0;
    //             $mustPay = $totalBill;
    //             $discount = 0;
    //             if ($research->sisa_deposit) {
    //                 if ($research->sisa_deposit > $totalBill) {
    //                     $mustPay = 0;
    //                     $depositLeft = $research->sisa_deposit - $totalBill;
    //                     $discount = $totalBill;
    //                 } else {
    //                     $mustPay = $totalBill - $research->sisa_deposit;
    //                     $depositLeft = 0;
    //                     $discount = $research->sisa_deposit;
    //                 }
    //                 Research::where('uuid', $request->uuid_penelitian)->update(['sisa_deposit' => $depositLeft]);
    //             }
    //             $invoicePost = [];
    //             $invoicePost['id_penelitian'] = $research->id;
    //             $invoicePost['kd_jenis_tagihan'] = '02';
    //             $invoicePost['besar_invoice'] = $totalBill;
    //             $invoicePost['potongan_deposit'] = $discount;
    //             $invoicePost['total_tagihan'] = $mustPay;
    //             $invoicePost['id_jenis_pembiayaan'] = $requestData['id_jenis_pembiayaan'];
    //             $invoicePost['nik_dosen_pembiayaan'] = isset($requestData['nik_dosen_pembiayaan']) ? $requestData['nik_dosen_pembiayaan'] : NULL;
    //             $invoicePost['nama_dosen_pembiayaan'] = isset($requestData['nama_dosen_pembiayaan']) ? $requestData['nama_dosen_pembiayaan'] : NULL;
    //             $invoicePost['nama_pembiayaan'] = isset($requestData['nama_pembiayaan']) ? $requestData['nama_pembiayaan'] : NULL;
    //             if ($mustPay == 0) {
    //                 $invoicePost['id_status_pembayaran'] = 3;
    //             }
    //             $invoiceInsertId = DB::table('invoice')->insertGetId($invoicePost);

    //             foreach ($invoiceDetail as $keyID => $valueID) {
    //                 $valueID['id_invoice'] = $invoiceInsertId;
    //                 InvoiceDetail::insert($valueID);
    //             }

    //             if ($mustPay > 0) {
    //                 $invoice = VwDetailInvoice::with(['invoice_detail' => ['jenis_barang']])->where('uuid', $request->uuid_penelitian)->first();
    //                 foreach ($invoice['invoice_detail'] as $key => $value) {
    //                     $value['tgl_penambahan_barang'] = \Carbon\Carbon::parse($value['tgl_penambahan_barang'])->locale('id')->isoFormat('DD MMMM YYYY HH.mm');
    //                 }
    //                 if ($research->id_jenis_pembiayaan == '2') {
    //                     $sendTo = $research->nik_dosen_pembiayaan.'@uii.ac.id';
    //                     // Mail::to($sendTo)->send(new InvoiceMail($invoice));
    //                     Mail::to("luthfikurniawan134@gmail.com")->send(new InvoiceMail($invoice));
    //                 }

    //                 $sendTo = $research->user->email;
    //                 // Mail::to($sendTo)->send(new InvoiceMail($invoice));
    //                 Mail::to("luthfikurniawan134@gmail.com")->send(new InvoiceMail($invoice));
    //             }
    //         }

    //         DB::commit();
    //         return response()->json([
    //             'status' => 201,
    //             'data' => $request->all(),
    //             'info' => 'Data invoice berhasil disimpan'
    //         ], 201);

    //     }catch (Exception $e) {
    //         DB::rollBack();
    //         return response()->json([
    //             'status' => 500,
    //             'info' => $e->getMessage()
    //         ],500);
    //     }
    // }

    public function payInvoice(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'no_invoice' => 'required',
            'tgl_bayar' => 'required',
            'no_rekening' => 'required',
            'nama_bank' => 'required',
            'nama_pemilik_rekening' => 'required',
            'file_bukti_pembayaran' => 'required',
            'keterangan' => ''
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

            if ($request->hasFile('file_bukti_pembayaran')) { 
                $fileExtension = $request->file('file_bukti_pembayaran')->getClientOriginalName(); 
                $file = pathinfo($fileExtension, PATHINFO_FILENAME); 
                $extension = $request->file('file_bukti_pembayaran')->getClientOriginalExtension(); 
                $fileStore = $file . '_' . time() . '.' . $extension; 
                $path = $request->file('file_bukti_pembayaran')->storeAs('document/invoice', $fileStore, []); 
                $requestData['file_bukti_pembayaran'] = $file . '_' . time() . '.' . $extension;
            }

            $invoicePost = [];
            $invoicePost['id_status_pembayaran'] = 2;
            // $invoicePost['tgl_pembayaran'] = \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $requestData['tgl_bayar'])->timezone('GMT-7');
            $invoicePost['tgl_pembayaran'] = \Carbon\Carbon::parse($requestData['tgl_bayar']);
            $invoicePost['no_rekening_pembayaran'] = $requestData['no_rekening'];
            $invoicePost['bank_pembayaran'] = $requestData['nama_bank'];
            $invoicePost['nama_rekening_pembayaran'] = $requestData['nama_pemilik_rekening'];
            $invoicePost['file_bukti_pembayaran'] = $requestData['file_bukti_pembayaran'];
            $invoicePost['keterangan_pembayaran'] = $requestData['keterangan'] ? $requestData['keterangan'] : NULL;
            $invoicePost['user_updated'] = $user->nama;

            Invoice::where('no_invoice', $requestData['no_invoice'])->update($invoicePost);

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data pembayaran invoice berhasil disimpan'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function verificationInvoice(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'no_invoice' => 'required',
            'flag_verifikasi' => 'required',
            'catatan' => ''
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

            $invoicePost = [];
            $invoicePost['id_status_pembayaran'] = $requestData['flag_verifikasi'] == 1 ? 3 : 1;
            $invoicePost['catatan'] = $requestData['catatan'] ? $requestData['catatan'] : NULL;
            $invoicePost['user_updated'] = $user->nama;

            Invoice::where('no_invoice', $requestData['no_invoice'])->update($invoicePost);

            $findInvoice = Invoice::where('no_invoice', $requestData['no_invoice'])->first();
            if ($findInvoice) {
                if ($findInvoice['kd_jenis_tagihan'] == '04') {
                    // Tagihan DP 50%
                    $findTest = Test::where('id', $findInvoice['id_pengujian'])->first();
                    if ($findTest) {
                        $testPost['id_pengujian_status_pengajuan'] = 6;
                        Test::where('id', $findInvoice['id_pengujian'])->update($testPost);
                    } else {
                        DB::rollBack();
                        return response()->json([
                            'status' => 500,
                            'info' => 'Pengujian tidak ditemukan'
                        ],500);
                    }
                } else if ($findInvoice['kd_jenis_tagihan'] == '05') {
                    // Tagihan pelunasan
                    $findTest = Test::where('id', $findInvoice['id_pengujian'])->first();
                    if ($findTest) {
                        $testPost['id_pengujian_status_pengajuan'] = 13;
                        Test::where('id', $findInvoice['id_pengujian'])->update($testPost);
                    } else {
                        DB::rollBack();
                        return response()->json([
                            'status' => 500,
                            'info' => 'Pengujian tidak ditemukan'
                        ],500);
                    }
                }
            }

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data pembayaran invoice berhasil diverif'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function printInvoice(Request $request)
    {
        $invoice = VwDetailInvoice::with(['invoice_detail_test'])->where('no_invoice', $request->no_invoice)->first();

        $totalBill = 0;
        if (isset($invoice)) {
            foreach ($invoice->invoice_detail_test as $key => $value) {
                $totalBill += $value->harga_total;
            }
            $invoice->total_harga = $totalBill;
        }

        return response()->json([
            'status' => 200,
            'data' => $invoice,
            'info' => 'Berhasil get data pengujian invoice detail print'
        ], 200);
    }
}
