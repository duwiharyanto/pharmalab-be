<?php

namespace App\Http\Controllers;

use App\Mail\InvoiceMail;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Laboratory;
use App\Models\Research;
use App\Models\ResearchUsage;
use App\Models\ResearchUsageHistory;
use App\Models\Tool;
use App\Models\User;
use App\Models\VwDetailInvoice;
use App\Models\VwInvoiceUser;
use App\Models\VwResearchBill;
use App\Models\VwResearchPayment;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ResearchPaymentController extends Controller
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
        // if (isset($request->search)) {
        //     $where[] = ['judul', 'like', '%'.$request->search.'%'];
        // }
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->id_jenis_penelitian) && $request->id_jenis_penelitian != 'all') {
            $where[] = ['id_jenis_penelitian', $request->id_jenis_penelitian];
        }
        $researchPayment = VwResearchPayment::where('flag_aktif', 1)->where($where)->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('judul', 'like', '%'.$request->search.'%')
                ->orWhere('nama_user', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        })->orderBy('updated_at', 'desc')->get();

        return response()->json([
            'status' => 200,
            'data' => $researchPayment,
            'info' => 'Berhasil get data penelitian pembayaran'
        ], 200);
    }

    public function bill(Request $request) 
    {
        $research = Research::where('uuid', $request->uuid_penelitian)->first();
        $bill = [];
        $where = [];
        if ($research) {
            if (isset($request->search)) {
                $where[] = ['nama_tagihan', 'like', '%'.$request->search.'%'];
            }
            $bill = VwResearchBill::where('id_penelitian', $research->id)->where($where)->orderBy('created_at', 'desc')->get();

            foreach ($bill as $key => $value) {
                if ($value->tgl_penggunaan) {
                    $value->nama_detail_tagihan = \Carbon\Carbon::parse($value->tgl_penggunaan)->locale('id')->isoFormat('DD MMMM YYYY');
                }
                $value->tagihan = $value->nama_tagihan . ' ' . $value->nama_detail_tagihan;
            }
        }

        return response()->json([
            'status' => 200,
            'data' => $bill,
            'info' => 'Berhasil get data penelitian tagihan'
        ], 200);
    }

    public function invoice(Request $request)
    {
        $invoice = [];
        $where = [];
        $whereResearch = [];
        // if (isset($request->search)) {
        //     $where[] = ['no_invoice', 'like', '%'.$request->search.'%'];
        // }
        if (isset($request->uuid)) {
            $where[] = ['uuid', $request->uuid];
        }
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $whereResearch[] = ['id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->id_jenis_penggunaan) && $request->id_jenis_penggunaan != 'all') {
            $whereResearch[] = ['id_jenis_penggunaan', $request->id_jenis_penggunaan];
        }
        if (isset($request->id_status_pembayaran) && $request->id_status_pembayaran != 'all') {
            $where[] = ['id_status_pembayaran', $request->id_status_pembayaran];
        }
        if (isset($request->uuid_penelitian)) {
            $whereResearch[] = ['uuid', $request->uuid_penelitian];
        }
        
        $research = Research::where($whereResearch)->pluck('id')->toArray();
        if ($research) {
            $invoice = VwInvoiceUser::with(['status_payment', 'research' => ['usage_type', 'user']])->whereIn('id_penelitian', $research)->where($where)->where(function ($query) use ($request) {
                if (isset($request->search)) {
                    return $query->where('no_invoice', 'like', '%'.$request->search.'%')
                    ->orWhere('nama', 'like', '%'.$request->search.'%');
                } else {
                    return $query;
                }
            })->orderBy('created_at', 'desc')->get();
        }

        return response()->json([
            'status' => 200,
            'data' => $invoice,
            'info' => 'Berhasil get data penelitian invoice'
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
            'info' => 'Berhasil get data penelitian invoice detail'
        ], 200);
    }

    public function createInvoice(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid_penelitian' => 'required',
            'uuid_tagihan' => 'array',
            'id_jenis_pembiayaan' => 'required',
            'nik_dosen_pembiayaan' => '',
            'nama_dosen_pembiayaan' => '',
            'nama_pembiayaan' => ''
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

            $research = Research::with(['user'])->where('uuid', $request->uuid_penelitian)->first();

            $totalBill = 0;
            $invoiceDetail = [];
            $researchUsageHistoryIds = []; //? TAMBAHAN: koleksi id riwayat yang dipilih
            foreach ($request->uuid_tagihan as $key => $value) {
                $findResearchUsageHistory = ResearchUsageHistory::where('uuid', $value)->where('id_status_pengajuan', 11)->where('flag_sudah_generate_invoice', 0)->first();
                if ($findResearchUsageHistory) {
                      $researchUsageHistoryIds[] = $findResearchUsageHistory->id; //? TAMBAHAN: menambahkan id riwayat yang dipilih ke dalam array
                    $findResearchUsage = ResearchUsage::where('id_riwayat_penggunaan', $findResearchUsageHistory->id)->get();
                    foreach ($findResearchUsage as $keyRU => $valueRU) {
                        $invDetail['tgl_penambahan_barang'] = $valueRU->created_at;
                        $invDetail['id_jenis_barang'] = $valueRU->id_jenis_barang;
                        $invDetail['kd_barang'] = $valueRU->kd_barang;
                        $invDetail['nama_barang'] = $valueRU->nama_barang;
                        $invDetail['jlh_penggunaan'] = $valueRU->jlh_penggunaan;
                        $invDetail['satuan'] = $valueRU->satuan;
                        $invDetail['harga_satuan'] = $valueRU->harga_satuan;
                        $invDetail['harga_total'] = $valueRU->harga_total;
                        array_push($invoiceDetail, $invDetail);
                        $totalBill = $totalBill + $valueRU->harga_total;
                    }
                    //? Dipindah ke bagian akhir setelah invoice berhasil dibuat
                    // ResearchUsageHistory::where('uuid', $value)->update(['flag_sudah_generate_invoice' => 1]);
                }
            }

            if ($totalBill > 0) {
                $depositLeft = $research->sisa_deposit ? $research->sisa_deposit : 0;
                $mustPay = $totalBill;
                $discount = 0;
                if ($research->sisa_deposit) {
                    if ($research->sisa_deposit > $totalBill) {
                        $mustPay = 0;
                        $depositLeft = $research->sisa_deposit - $totalBill;
                        $discount = $totalBill;
                    } else {
                        $mustPay = $totalBill - $research->sisa_deposit;
                        $depositLeft = 0;
                        $discount = $research->sisa_deposit;
                    }
                    Research::where('uuid', $request->uuid_penelitian)->update(['sisa_deposit' => $depositLeft]);
                }
                $invoicePost = [];
                $invoicePost['id_penelitian'] = $research->id;
                $invoicePost['kd_jenis_tagihan'] = '02';
                $invoicePost['besar_invoice'] = $totalBill;
                $invoicePost['potongan_deposit'] = $discount;
                $invoicePost['total_tagihan'] = $mustPay;
                $invoicePost['id_jenis_pembiayaan'] = $requestData['id_jenis_pembiayaan'];
                $invoicePost['nik_dosen_pembiayaan'] = isset($requestData['nik_dosen_pembiayaan']) ? $requestData['nik_dosen_pembiayaan'] : NULL;
                $invoicePost['nama_dosen_pembiayaan'] = isset($requestData['nama_dosen_pembiayaan']) ? $requestData['nama_dosen_pembiayaan'] : NULL;
                $invoicePost['nama_pembiayaan'] = isset($requestData['nama_pembiayaan']) ? $requestData['nama_pembiayaan'] : NULL;
                if ($mustPay == 0) {
                    $invoicePost['id_status_pembayaran'] = 3;
                }
                $invoiceInsertId = DB::table('invoice')->insertGetId($invoicePost);

                //? TAMBAHAN: relasi invoice -> research usage history
                //? Update flag_sudah_generate_invoice menjadi 1 untuk semua riwayat yang dipilih
                if (!empty($researchUsageHistoryIds)) {
                    ResearchUsageHistory::whereIn('id', $researchUsageHistoryIds)
                        ->update([
                            'id_invoice' => $invoiceInsertId,
                            'flag_sudah_generate_invoice' => 1,
                            ]);
                }

                foreach ($invoiceDetail as $keyID => $valueID) {
                    $valueID['id_invoice'] = $invoiceInsertId;
                    InvoiceDetail::insert($valueID);
                }

                if ($mustPay > 0) {
                    $invoice = VwDetailInvoice::with(['invoice_detail' => ['jenis_barang']])->where('id', $invoiceInsertId)->first();
                    foreach ($invoice['invoice_detail'] as $keyInv => $valueInv) {
                        $valueInv->tgl_penambahan_barang = \Carbon\Carbon::parse($valueInv->tgl_penambahan_barang)->locale('id')->isoFormat('DD MMMM YYYY HH.mm');
                    }
                    if ($research->id_jenis_pembiayaan == '2') {
                        $sendTo = $research->nik_dosen_pembiayaan.'@uii.ac.id';
                        Mail::to($sendTo)->send(new InvoiceMail($invoice));
                        // Mail::to("luthfikurniawan134@gmail.com")->send(new InvoiceMail($invoice));
                    }

                    $sendTo = $research->user->email;
                    Mail::to($sendTo)->send(new InvoiceMail($invoice));
                    // Mail::to("luthfikurniawan134@gmail.com")->send(new InvoiceMail($invoice));
                }
            }

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data invoice berhasil disimpan'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function payInvoice(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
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

            Invoice::where('uuid', $requestData['uuid'])->update($invoicePost);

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

            Invoice::where('uuid', $requestData['uuid'])->update($invoicePost);

            $findInvoice = Invoice::where('uuid', $requestData['uuid'])->first();
            if ($findInvoice) {
                if ($requestData['flag_verifikasi'] == 1 && $findInvoice->kd_jenis_tagihan == '01') {
                    $findResearch = Research::with(['lab','user'])->where('id', $findInvoice->id_penelitian)->first();
                    if ($findResearch) {
                        $researchPost['id_status_pengajuan'] = 4;
    
                        if ($findResearch['sisa_deposit'] == 0) {
                            $researchPost['sisa_deposit'] = $findInvoice->total_tagihan;
                        }
                        Research::where('id', $findInvoice->id_penelitian)->update($researchPost);

                        $findInvoice = Invoice::where('uuid', $requestData['uuid'])->first();
                        $findResearch = Research::with(['lab','user'])->where('id', $findInvoice->id_penelitian)->first();

                        // Generate invoice sewa lab
                        $laboratoryData = Laboratory::where('id', $findResearch->id_laboratorium)->first();

                        $from = \Carbon\Carbon::parse($findResearch->tgl_mulai)->startOfDay();
                        $to = \Carbon\Carbon::parse($findResearch->tgl_selesai)->startOfDay();
                        // $countMonthUsage = $to->diffInMonths($from) + 1;
                        $countMonthUsage = (int) ceil(($from->diffInDays($to) + 1) / 31);;
                        
                        $depositLeft = $findResearch->sisa_deposit ? $findResearch->sisa_deposit : 0;
                        $mustPay = $findResearch->lab['tarif_eksternal'] * $countMonthUsage;
                        $discount = 0;
                        if ($findResearch->sisa_deposit) {
                            if ($findResearch->sisa_deposit > $mustPay) {
                                $depositLeft = $findResearch->sisa_deposit - $mustPay;
                                $discount = $mustPay;
                                $mustPay = 0;
                            } else {
                                $mustPay = $mustPay - $findResearch->sisa_deposit;
                                $depositLeft = 0;
                                $discount = $findResearch->sisa_deposit;
                            }
                            Research::where('id', $findInvoice->id_penelitian)->update(['sisa_deposit' => $depositLeft]);
                        }

                        $checkHasInvoice = Invoice::where('id_penelitian', $findResearch->id)->where('id_status_pembayaran', '!=', 4)->where('kd_jenis_tagihan', '03')->first();
                        if (is_null($checkHasInvoice)) {
                            $invoicePost = [];
                            $invoicePost['id_penelitian'] = $findResearch->id;
                            $invoicePost['kd_jenis_tagihan'] = '03';
                            $invoicePost['besar_invoice'] = $findResearch->lab['tarif_eksternal'] * $countMonthUsage;
                            $invoicePost['potongan_deposit'] = $discount;
                            $invoicePost['total_tagihan'] = $mustPay;
                            $invoicePost['uuid'] = Str::uuid()->toString();
                            if ($mustPay == 0) {
                                $invoicePost['id_status_pembayaran'] = 3;
                            }
                            Invoice::insert($invoicePost);

                            $lastInvoiceCreate = Invoice::where('uuid', $invoicePost['uuid'])->first();
                            $checkHasInvoiceDetail = InvoiceDetail::where('id_invoice', $lastInvoiceCreate->id)->first();
                            if (is_null($checkHasInvoiceDetail)) {
                                $invoiceDetailPost = [];
                                $invoiceDetailPost['id_invoice'] = $lastInvoiceCreate->id;
                                $invoiceDetailPost['satuan'] = $countMonthUsage;
                                $invoiceDetailPost['harga_satuan'] = $findResearch->lab['tarif_eksternal'];
                                $invoiceDetailPost['harga_total'] = $findResearch->lab['tarif_eksternal'] * $countMonthUsage;
                                InvoiceDetail::insert($invoiceDetailPost);
                            } else {
                                $invoiceDetailPost = [];
                                $invoiceDetailPost['satuan'] = $countMonthUsage;
                                $invoiceDetailPost['harga_satuan'] = $findResearch->lab['tarif_eksternal'];
                                $invoiceDetailPost['harga_total'] = $findResearch->lab['tarif_eksternal'] * $countMonthUsage;
                                InvoiceDetail::where('uuid', $checkHasInvoiceDetail->uuid)->update($invoiceDetailPost);
                            }

                            $checkHasResearchUsage = ResearchUsage::where('id_penelitian', $findResearch->id)->where('id_jenis_barang', 4)->first();
                            $researchUsagePost['id_penelitian'] = $findResearch->id;
                            $researchUsagePost['id_jenis_barang'] = 4;
                            $researchUsagePost['kd_barang'] = $laboratoryData->kd_laboratorium;
                            $researchUsagePost['nama_barang'] = $laboratoryData->nama_laboratorium . ' ' . \Carbon\Carbon::parse($findResearch->tgl_mulai)->locale('id')->isoFormat('DD MMMM YYYY') . ' - ' . \Carbon\Carbon::parse($findResearch->tgl_selesai)->locale('id')->isoFormat('DD MMMM YYYY');
                            $researchUsagePost['tgl_penggunaan'] = \Carbon\Carbon::parse($findResearch->tgl_mulai);
                            $researchUsagePost['jlh_penggunaan'] = $countMonthUsage;
                            $researchUsagePost['satuan'] = 'bulan';
                            $researchUsagePost['harga_satuan'] = $invoiceDetailPost['harga_satuan'];
                            $researchUsagePost['harga_total'] = $invoiceDetailPost['harga_total'];
                            if (is_null($checkHasResearchUsage)) {
                                ResearchUsage::insert($researchUsagePost);
                            } else {
                                ResearchUsage::where('uuid', $checkHasResearchUsage->uuid)->update($researchUsagePost);
                            }
                        } else if ($checkHasInvoice && $checkHasInvoice->id_status_pembayaran == 1){
                            $invoicePost = [];
                            $invoicePost['besar_invoice'] = $findResearch->lab['tarif_eksternal'] * $countMonthUsage;
                            $invoicePost['potongan_deposit'] = $discount;
                            $invoicePost['total_tagihan'] = $mustPay;
                            if ($mustPay == 0) {
                                $invoicePost['id_status_pembayaran'] = 3;
                            }
                            Invoice::where('uuid', $checkHasInvoice->uuid)->update($invoicePost);

                            $checkHasInvoiceDetail = InvoiceDetail::where('id_invoice', $checkHasInvoice->id)->first();
                            if (is_null($checkHasInvoiceDetail)) {
                                $invoiceDetailPost = [];
                                $invoiceDetailPost['id_invoice'] = $checkHasInvoice->id;
                                $invoiceDetailPost['satuan'] = $countMonthUsage;
                                $invoiceDetailPost['harga_satuan'] = $findResearch->lab['tarif_eksternal'];
                                $invoiceDetailPost['harga_total'] = $findResearch->lab['tarif_eksternal'] * $countMonthUsage;
                                InvoiceDetail::insert($invoiceDetailPost);
                            } else {
                                $invoiceDetailPost = [];
                                $invoiceDetailPost['satuan'] = $countMonthUsage;
                                $invoiceDetailPost['harga_satuan'] = $findResearch->lab['tarif_eksternal'];
                                $invoiceDetailPost['harga_total'] = $findResearch->lab['tarif_eksternal'] * $countMonthUsage;
                                InvoiceDetail::where('uuid', $checkHasInvoiceDetail->uuid)->update($invoiceDetailPost);
                            }

                            $checkHasResearchUsage = ResearchUsage::where('id_penelitian', $findResearch->id)->where('id_jenis_barang', 4)->first();
                            $researchUsagePost['id_penelitian'] = $findResearch->id;
                            $researchUsagePost['id_jenis_barang'] = 4;
                            $researchUsagePost['kd_barang'] = $laboratoryData->kd_laboratorium;
                            $researchUsagePost['nama_barang'] = $laboratoryData->nama_laboratorium . ' ' . \Carbon\Carbon::parse($findResearch->tgl_mulai)->locale('id')->isoFormat('DD MMMM YYYY') . ' - ' . \Carbon\Carbon::parse($findResearch->tgl_selesai)->locale('id')->isoFormat('DD MMMM YYYY');
                            $researchUsagePost['tgl_penggunaan'] = \Carbon\Carbon::parse($findResearch->tgl_mulai);
                            $researchUsagePost['jlh_penggunaan'] = $countMonthUsage;
                            $researchUsagePost['satuan'] = 'bulan';
                            $researchUsagePost['harga_satuan'] = $invoiceDetailPost['harga_satuan'];
                            $researchUsagePost['harga_total'] = $invoiceDetailPost['harga_total'];
                            if (is_null($checkHasResearchUsage)) {
                                ResearchUsage::insert($researchUsagePost);
                            } else {
                                ResearchUsage::where('uuid', $checkHasResearchUsage->uuid)->update($researchUsagePost);
                            }
                        }

                        // Cek generate tagihan atau tidak
                        if ($mustPay > 0) {
                            $invoice = VwDetailInvoice::with(['invoice_detail' => ['jenis_barang']])->where('uuid', $invoicePost['uuid'])->first();
                            foreach ($invoice['invoice_detail'] as $keyInv => $valueInv) {
                                $valueInv->tgl_penambahan_barang = \Carbon\Carbon::parse($valueInv->tgl_penambahan_barang)->locale('id')->isoFormat('DD MMMM YYYY HH.mm');
                            }
                            if ($findResearch->id_jenis_pembiayaan == '2') {
                                $sendTo = $findResearch->nik_dosen_pembiayaan.'@uii.ac.id';
                                Mail::to($sendTo)->send(new InvoiceMail($invoice));
                                // Mail::to("luthfikurniawan134@gmail.com")->send(new InvoiceMail($invoice));
                            }

                            $sendTo = $findResearch->user->email;
                            Mail::to($sendTo)->send(new InvoiceMail($invoice));
                            // Mail::to("luthfikurniawan134@gmail.com")->send(new InvoiceMail($invoice));
                        }
                    } else {
                        DB::rollBack();
                        return response()->json([
                            'status' => 500,
                            'info' => 'Penelitian tidak ditemukan'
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

    public function cancelInvoice(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid_invoice' => 'required'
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

            $invoice = Invoice::where('uuid', $requestData['uuid_invoice'])->where('id_status_pembayaran', 1)->first();

            if ($invoice) {
                Invoice::where('id', $invoice->id)->delete();
                InvoiceDetail::where('id_invoice', $invoice->id)->delete();

                ResearchUsageHistory::where('updated_at', $invoice->created_at)
                ->where('id_penelitian', $invoice->id_penelitian)
                ->update(['flag_sudah_generate_invoice' => 0]);

                DB::commit();
                return response()->json([
                    'status' => 200,
                    'data' => $request->all(),
                    'info' => 'Data invoice berhasil dihapus'
                ], 200);
            } else {
                return response()->json([
                    'status' => 500,
                    'info' => 'Data invoice tidak dapat dihapus'
                ],500);
            }

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function printInvoice(Request $request)
    {
        $invoice = VwDetailInvoice::with(['invoice_detail' => ['jenis_barang']])->where('uuid', $request->uuid)->first();

        return response()->json([
            'status' => 200,
            'data' => $invoice,
            'info' => 'Berhasil get data penelitian invoice detail print'
        ], 200);
    }
}
