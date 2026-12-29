<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Laboratory;
use App\Models\Research;
use App\Models\ResearchLab;
use App\Models\ResearchLabInstrument;
use App\Models\ResearchLabItem;
use App\Models\ResearchLabTool;
use App\Models\ResearchReturn;
use App\Models\ResearchUsage;
use App\Models\ResearchUsageHistory;
use App\Models\ReturnDeposit;
use App\Models\User;
use App\Models\UserAdmin;
use App\Models\VwResearchUsageGroup;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ResearchController extends Controller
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
        $whereIn = [1,2,3,4,5,6,7,8,9,10,11,12];
        if (isset($request->uuid)) {
            $where[] = ['penelitian.uuid', $request->uuid];
        }
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['penelitian.id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->id_jenis_penelitian) && $request->id_jenis_penelitian != 'all') {
            $where[] = ['penelitian.id_jenis_penelitian', $request->id_jenis_penelitian];
        }
        if (isset($request->id_jenis_penggunaan) && $request->id_jenis_penggunaan != 'all') {
            $where[] = ['penelitian.id_jenis_penggunaan', $request->id_jenis_penggunaan];
        }
        if (isset($request->id_status_pengajuan) && $request->id_status_pengajuan != 'all') {
            $where[] = ['penelitian.id_status_pengajuan', $request->id_status_pengajuan];
        } else {
            if (isset($request->flag_penggunaan) && $request->flag_penggunaan == '1') {
                $whereIn = [3,4,5,10,11,12];
            } else if (isset($request->role) && $request->role == 'Kalab') {
                $whereIn = [1];
            } else if (isset($request->role) && $request->role == 'Laboran') {
                $whereIn = [1,2];
            } else if (isset($request->role) && $request->role == 'Petugas pembayaran') {
                $whereIn = [1,2];
            }
        }
        $returnData = [];
        $research = [];
        $research = Research::select('penelitian.*', 'user.nama')
        ->join('user', 'user.id', 'penelitian.id_user')
        ->with([
            'user',
            'map',
            'payment_type',
            'research_type',
            'usage_type',
            'lab',
            'research_lab_instrument' => [ 'instrument' ],
            'research_lab_item' => [ 'item' ],
            'research_lab_tool' => [ 'tool' ],
            'research_history' => [ 'status_submission' ],
            'invoice' => [ 'invoice_detail' ],
            'status_submission',
            'research_purpose']
            )
        ->where('penelitian.flag_aktif', 1)->where($where)->whereIn('penelitian.id_status_pengajuan', $whereIn);
        if (!isset($request->flag_officer) || $request->flag_officer != '1') {
            $research = $research->where('id_user', $user->id);
        }
        if (isset($request->search)) {
            $research = $research->where(function ($query) use ($request) {
                $query->where('penelitian.judul', 'like', '%'.$request->search.'%');
                $query->orWhere('user.nama', 'like', '%'.$request->search.'%');
            });
        }
        $research = $research->orderBy('penelitian.created_at', 'desc')->get();
        foreach ($research as $key => $value) {
            // if ($value->id_jenis_penelitian == '2' && $value->id_status_pengajuan == '3') {
            //     $value->status_submission->proses_selanjutnya = 'Selesai';
            // }


            // $usage = VwResearchUsageGroup::where('id_penelitian', $value->id)->get();
            // $value->total_biaya = 0;
            // foreach ($usage as $keyUs => $valueUs) {
            //     $value->total_biaya = $value->total_biaya + $valueUs->harga_total;
            // }

            // $invoicePaid = Invoice::where('id_penelitian', $value->id)->where('id_status_pembayaran', 3)->whereIn('kd_jenis_tagihan', ['02', '03'])->get();
            // $value->total_biaya_terbayar = 0;
            // foreach ($invoicePaid as $keyIP => $valueIP) {
            //     $value->total_biaya_terbayar = $value->total_biaya_terbayar + $valueIP->total_tagihan;
            // }
            // $value->flag_dapat_mengajukan_selesai = $value->total_biaya_terbayar >= $value->total_biaya && $value->id_status_pengajuan != 8;

            // $invoiceNotPaid = Invoice::where('id_penelitian', $value->id)->whereNot('id_status_pembayaran', 3)->whereIn('kd_jenis_tagihan', ['02', '03'])->first();
            // $historyUsageNotGeneratedInvoice = ResearchUsageHistory::where('id_penelitian', $value->id)->whereNot('flag_sudah_generate_invoice', 1)->first();

            // $value->flag_dapat_mengajukan_selesai = !isset($invoiceNotPaid) && !isset($historyUsageNotGeneratedInvoice) && $value->id_status_pengajuan != 8;

            $invoicePaid = Invoice::select(DB::raw('SUM(besar_invoice) as total_invoice_terbayar'))->where('id_penelitian', $value->id)->where('id_status_pembayaran', 3)->whereIn('kd_jenis_tagihan', ['02', '03'])->first();
            $usageBill = ResearchUsage::select(DB::raw('SUM(harga_total) as total_tagihan_penggunaan'))->where('id_penelitian', $value->id)->first();
            $allItemReturn = ResearchReturn::where('id_penelitian', $value->id)->where('id_jenis_barang', 1)->get();

            $hasItemNotReturned = false;
            foreach ($allItemReturn as $key1 => $value1) {
                if ($value1->jlh_penggunaan > ($value1->jlh_kembali + $value1->jlh_diganti)) {
                    $hasItemNotReturned = true;
                }
            }

            $value->flag_dapat_mengajukan_selesai = ($usageBill->total_tagihan_penggunaan - $invoicePaid->total_invoice_terbayar <= 0) && $value->id_status_pengajuan != 8 && !$hasItemNotReturned;

            $paidInvoiceDeposit = Invoice::where('id_penelitian', $value->id)->where('id_status_pembayaran', 3)->whereIn('kd_jenis_tagihan', ['01'])->first();
            if (!(($value->user->kd_program_studi == '613' || $value->user->kd_program_studi == '615' || $value->user->kd_program_studi == '616' || $value->user->kd_program_studi == '924' || $value->user->kd_program_studi == '939') || $value->user->kd_status == '5') && $value->id_status_pengajuan == '3') {
                if (isset($paidInvoiceDeposit)) {
                    $value->flag_dapat_mengajukan_penggunaan = true;
                    $returnData[] = $value;
                } else {
                    $value->status_submission->proses_selanjutnya = 'Melakukan pembayaran deposit Rp1.000.000 ke Mandiri 1370007470210 (a.n Universitas Islam Indonesia - Lab Farmasi)';
                    $value->flag_dapat_mengajukan_penggunaan = false;
                    if (!(isset($request->flag_penggunaan) && $request->flag_penggunaan == '1')) {
                        $returnData[] = $value;
                    }
                }
            } else {
                $value->flag_dapat_mengajukan_penggunaan = true;
                $returnData[] = $value;
            }
        }
        return response()->json([
            'status' => 200,
            'data' => $returnData,
            'info' => 'Berhasil get data penelitian'
        ], 200);
    }

    public function create(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'id_jenis_penggunaan' => '',
            'id_jenis_penelitian' => '',
            'kd_tujuan_penelitian' => '',
            'keterangan_jenis_penelitian' => '',
            'judul' => 'required',
            'judul_payung' => '',
            'id_peta_penelitian' => '',
            'id_laboratorium' => '',
            'nik_dosen' => '',
            'nama_dosen' => '',
            'file_persetujuan_dosen' => '',
            'file_proposal' => '',
            'file_sertifikat_pelatihan' => '',
            'id_jenis_pembiayaan' => '',
            'nik_dosen_pembiayaan' => '',
            'nama_dosen_pembiayaan' => '',
            'nama_pembiayaan' => '',
            'rencana_penggunaan.*.id_laboratorium' => '',
            'rencana_penggunaan.*.tgl_mulai' => '',
            'rencana_penggunaan.*.tgl_selesai' => '',
            'rencana_penggunaan.*.jam_mulai' => '',
            'rencana_penggunaan.*.jam_selesai' => '',
            'rencana_penggunaan.*.alat.*.id_alat' => '',
            'rencana_penggunaan.*.bahan.*.id_bahan' => '',
            'rencana_penggunaan.*.instrumen.*.id_instrumen' => '',
            'tempat_penelitian' => '',
            'tgl_mulai' => '',
            'tgl_selesai' => '',
            'jam_mulai' => '',
            'jam_selesai' => '',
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

            if ($request->hasFile('file_persetujuan_dosen')) { 
                $fileExtension = $request->file('file_persetujuan_dosen')->getClientOriginalName(); 
                $file = pathinfo($fileExtension, PATHINFO_FILENAME); 
                $extension = $request->file('file_persetujuan_dosen')->getClientOriginalExtension(); 
                $fileStore = $file . '_' . time() . '.' . $extension; 
                $path = $request->file('file_persetujuan_dosen')->storeAs('document/submission', $fileStore, []); 
                $requestData['file_persetujuan_dosen'] = $file . '_' . time() . '.' . $extension;
            }

            if ($request->hasFile('file_proposal')) { 
                $fileExtension = $request->file('file_proposal')->getClientOriginalName(); 
                $file = pathinfo($fileExtension, PATHINFO_FILENAME); 
                $extension = $request->file('file_proposal')->getClientOriginalExtension(); 
                $fileStore = $file . '_' . time() . '.' . $extension; 
                $path = $request->file('file_proposal')->storeAs('document/submission', $fileStore, []); 
                $requestData['file_proposal'] = $file . '_' . time() . '.' . $extension;
            }

            if ($request->hasFile('file_sertifikat_pelatihan')) { 
                $fileExtension = $request->file('file_sertifikat_pelatihan')->getClientOriginalName(); 
                $file = pathinfo($fileExtension, PATHINFO_FILENAME); 
                $extension = $request->file('file_sertifikat_pelatihan')->getClientOriginalExtension(); 
                $fileStore = $file . '_' . time() . '.' . $extension; 
                $path = $request->file('file_sertifikat_pelatihan')->storeAs('document/submission', $fileStore, []); 
                $requestData['file_sertifikat_pelatihan'] = $file . '_' . time() . '.' . $extension;
            }

            $researchPost = [];
            foreach ($requestData as $key => $value) {
                if (!is_array($value)) {
                    $researchPost[$key] = $value;
                }
            }
            unset($researchPost['uuid_user']);

            if (isset($requestData['rencana_penggunaan'])) {
                foreach ($requestData['rencana_penggunaan'] as $keyRL => $valueRL) {
                    $researchUuid = Str::uuid()->toString();
                    $researchPost['uuid'] = $researchUuid;
    
                    $researchLabPost = [];
                    foreach ($valueRL as $key => $value) {
                        if (!is_array($value)) {
                            $researchLabPost[$key] = $value;
                        }
                    }
                    $researchPost = array_merge($researchPost, $researchLabPost);
                    Research::insert($researchPost);
    
                    $research = Research::where('uuid', $researchUuid)->first();
    
                    if (isset($valueRL['alat'])) {
                        foreach ($valueRL['alat'] as $keyAL => $valueAL) {
                            $valueAL['id_penelitian'] = $research->id;
        
                            ResearchLabTool::insert($valueAL);
                        }
                    }
    
                    if (isset($valueRL['bahan'])) {
                        foreach ($valueRL['bahan'] as $keyBH => $valueBH) {
                            $valueBH['id_penelitian'] = $research->id;
        
                            ResearchLabItem::insert($valueBH);
                        }
                    }
    
                    if (isset($valueRL['instrumen'])) {
                        foreach ($valueRL['instrumen'] as $keyIN => $valueIN) {
                            $valueIN['id_penelitian'] = $research->id;
        
                            ResearchLabInstrument::insert($valueIN);
                        }
                    }
                }
            } else {
                $researchUuid = Str::uuid()->toString();
                $researchPost['uuid'] = $researchUuid;
                Research::insert($researchPost);
            }
            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data penelitian berhasil disimpan'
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
            'uuid_penelitian' => 'required',
            'id_jenis_penggunaan' => '',
            'id_jenis_penelitian' => '',
            'kd_tujuan_penelitian' => '',
            'keterangan_jenis_penelitian' => '',
            'judul' => 'required',
            'judul_payung' => '',
            'id_peta_penelitian' => '',
            'id_laboratorium' => '',
            'nik_dosen' => '',
            'nama_dosen' => '',
            'file_persetujuan_dosen' => '',
            'file_proposal' => '',
            'file_sertifikat_pelatihan' => '',
            'id_jenis_pembiayaan' => '',
            'nik_dosen_pembiayaan' => '',
            'nama_dosen_pembiayaan' => '',
            'nama_pembiayaan' => '',
            'rencana_penggunaan.*.id_laboratorium' => '',
            'rencana_penggunaan.*.tgl_mulai' => '',
            'rencana_penggunaan.*.tgl_selesai' => '',
            'rencana_penggunaan.*.jam_mulai' => '',
            'rencana_penggunaan.*.jam_selesai' => '',
            'rencana_penggunaan.*.alat.*.id_alat' => '',
            'rencana_penggunaan.*.bahan.*.id_bahan' => '',
            'rencana_penggunaan.*.instrumen.*.id_instrumen' => '',
            'tempat_penelitian' => '',
            'tgl_mulai' => '',
            'tgl_selesai' => '',
            'jam_mulai' => '',
            'jam_selesai' => '',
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

            if ($request->hasFile('file_persetujuan_dosen')) { 
                $fileExtension = $request->file('file_persetujuan_dosen')->getClientOriginalName(); 
                $file = pathinfo($fileExtension, PATHINFO_FILENAME); 
                $extension = $request->file('file_persetujuan_dosen')->getClientOriginalExtension(); 
                $fileStore = $file . '_' . time() . '.' . $extension; 
                $path = $request->file('file_persetujuan_dosen')->storeAs('document/submission', $fileStore, []); 
                $requestData['file_persetujuan_dosen'] = $file . '_' . time() . '.' . $extension;
            }

            if ($request->hasFile('file_proposal')) { 
                $fileExtension = $request->file('file_proposal')->getClientOriginalName(); 
                $file = pathinfo($fileExtension, PATHINFO_FILENAME); 
                $extension = $request->file('file_proposal')->getClientOriginalExtension(); 
                $fileStore = $file . '_' . time() . '.' . $extension; 
                $path = $request->file('file_proposal')->storeAs('document/submission', $fileStore, []); 
                $requestData['file_proposal'] = $file . '_' . time() . '.' . $extension;
            }

            if ($request->hasFile('file_sertifikat_pelatihan')) { 
                $fileExtension = $request->file('file_sertifikat_pelatihan')->getClientOriginalName(); 
                $file = pathinfo($fileExtension, PATHINFO_FILENAME); 
                $extension = $request->file('file_sertifikat_pelatihan')->getClientOriginalExtension(); 
                $fileStore = $file . '_' . time() . '.' . $extension; 
                $path = $request->file('file_sertifikat_pelatihan')->storeAs('document/submission', $fileStore, []); 
                $requestData['file_sertifikat_pelatihan'] = $file . '_' . time() . '.' . $extension;
            }

            $researchPost = [];
            foreach ($requestData as $key => $value) {
                if (!is_array($value)) {
                    $researchPost[$key] = $value;
                }
            }
            $researchUuid = $researchPost['uuid_penelitian'];
            unset($researchPost['uuid_user']);
            unset($researchPost['uuid_penelitian']);

            $research = Research::where('uuid', $researchUuid)->first();

            ResearchLabTool::where('id_penelitian', $research->id)->delete();
            ResearchLabItem::where('id_penelitian', $research->id)->delete();
            ResearchLabInstrument::where('id_penelitian', $research->id)->delete();

            if (isset($requestData['rencana_penggunaan'])) {
                foreach ($requestData['rencana_penggunaan'] as $keyRL => $valueRL) {
                    // $researchUuid = Str::uuid()->toString();
                    // $researchPost['uuid'] = $researchUuid;
    
                    $researchLabPost = [];
                    foreach ($valueRL as $key => $value) {
                        if (!is_array($value)) {
                            $researchLabPost[$key] = $value;
                        }
                    }
                    $researchPost = array_merge($researchPost, $researchLabPost);
                    Research::where('uuid', $researchUuid)->update($researchPost);
    
                    if (isset($valueRL['alat'])) {
                        foreach ($valueRL['alat'] as $keyAL => $valueAL) {
                            $valueAL['id_penelitian'] = $research->id;
        
                            ResearchLabTool::insert($valueAL);
                        }
                    }
    
                    if (isset($valueRL['bahan'])) {
                        foreach ($valueRL['bahan'] as $keyBH => $valueBH) {
                            $valueBH['id_penelitian'] = $research->id;
        
                            ResearchLabItem::insert($valueBH);
                        }
                    }
    
                    if (isset($valueRL['instrumen'])) {
                        foreach ($valueRL['instrumen'] as $keyIN => $valueIN) {
                            $valueIN['id_penelitian'] = $research->id;
        
                            ResearchLabInstrument::insert($valueIN);
                        }
                    }
                }
            } else {
                // $researchUuid = Str::uuid()->toString();
                // $researchPost['uuid'] = $researchUuid;
                Research::where('uuid', $researchUuid)->update($researchPost);
            }
            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data penelitian berhasil disimpan'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function updateUsagePeriod(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid_penelitian' => 'required',
            'tgl_mulai' => '',
            'tgl_selesai' => '',
            'jam_mulai' => '',
            'jam_selesai' => '',
            'alat.*.id_alat' => '',
            'bahan.*.id_bahan' => '',
            'instrumen.*.id_instrumen' => '',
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

            $researchPost = [];
            $researchPost['tgl_mulai'] = $requestData['tgl_mulai'];
            $researchPost['tgl_selesai'] = $requestData['tgl_selesai'];
            $researchPost['jam_mulai'] = $requestData['jam_mulai'];
            $researchPost['jam_selesai'] = $requestData['jam_selesai'];
            $researchPost['user_updated'] = $user->nama;
            $researchPost['updated_at'] = \Carbon\Carbon::now();

            Research::where('uuid', $requestData['uuid_penelitian'])->update($researchPost);

            $research = Research::where('uuid', $requestData['uuid_penelitian'])->first();

            $allResearchLabTool = ResearchLabTool::where('id_penelitian', $research->id)->pluck('id')->toArray();
            if (isset($requestData['alat'])) {
                foreach ($requestData['alat'] as $keyAL => $valueAL) {
                    $findResearchLabTool = ResearchLabTool::where('id_penelitian', $research->id)->where('id_alat', $valueAL['id_alat'])->first();
                    if (!$findResearchLabTool) {
                        $valueAL['id_penelitian'] = $research->id;
                        ResearchLabTool::insert($valueAL);
                    } else {
                        $allResearchLabTool = array_diff($allResearchLabTool, [$findResearchLabTool->id]);
                    }
                }
            }

            foreach ($allResearchLabTool as $key => $valueAllAL) {
                ResearchLabTool::where('id', $valueAllAL)->delete();
            }

            $allResearchLabItem = ResearchLabItem::where('id_penelitian', $research->id)->pluck('id')->toArray();
            if (isset($requestData['bahan'])) {
                foreach ($requestData['bahan'] as $keyBH => $valueBH) {
                    $findResearchLabItem = ResearchLabItem::where('id_penelitian', $research->id)->where('id_bahan', $valueBH['id_bahan'])->first();
                    if (!$findResearchLabItem) {
                        $valueBH['id_penelitian'] = $research->id;
                        ResearchLabItem::insert($valueBH);
                    } else {
                        $allResearchLabItem = array_diff($allResearchLabItem, [$findResearchLabItem->id]);
                    }
                }
            }

            foreach ($allResearchLabItem as $key => $valueAllBH) {
                ResearchLabItem::where('id', $valueAllBH)->delete();
            }

            $allResearchLabInstrument = ResearchLabInstrument::where('id_penelitian', $research->id)->pluck('id')->toArray();
            if (isset($requestData['instrumen'])) {
                foreach ($requestData['instrumen'] as $keyIN => $valueIN) {
                    $findResearchLabInstrument = ResearchLabInstrument::where('id_penelitian', $research->id)->where('id_instrumen', $valueIN['id_instrumen'])->first();
                    if (!$findResearchLabInstrument) {
                        $valueIN['id_penelitian'] = $research->id;
                        ResearchLabInstrument::insert($valueIN);
                    } else {
                        $allResearchLabInstrument = array_diff($allResearchLabInstrument, [$findResearchLabInstrument->id]);
                    }
                }
            }

            foreach ($allResearchLabInstrument as $key => $valueAllIN) {
                ResearchLabInstrument::where('id', $valueAllIN)->delete();
            }

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data penelitian berhasil diupdate'
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    /**
     * Cek otoritas user login sebagai Petugas Pembayaran untuk suatu penelitian.
     * User harus terdaftar di laboratorium_admin pada laboratorium yang dituju penelitian.
     *
     * @param  \App\Models\User      $user
     * @param  \App\Models\Research  $research
     * @return bool
     */
    private function isAuthorizedPetugasPembayaran($user, $research)
    {
        if (!$research || !$research->id_laboratorium) {
            return false;
        }

        return UserAdmin::where('id_user', $user->id)
            ->where('id_laboratorium', $research->id_laboratorium)
            ->where('flag_aktif', 1)
            ->exists();
    }

    public function verification(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid_penelitian' => 'required',
            'role' => 'required',
            'flag_persetujuan' => 'required',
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

            $researchPost = [];
            $researchPost['uuid'] = $requestData['uuid_penelitian'];
            $researchPost['catatan'] = $requestData['catatan'] ? $requestData['catatan'] : NULL;
            $researchPost['user_updated'] = $user->nama;
            $researchPost['updated_at'] = \Carbon\Carbon::now();

            //? normalisasi role: lowercase & hilangkan spasi agar percabangan aman
            $role = strtolower(str_replace(' ', '', $requestData['role']));

            if ($role == 'kalab') {
                if ($request->flag_persetujuan == '1') {
                    $researchPost['id_status_pengajuan'] = 2;
                } else {
                    $researchPost['id_status_pengajuan'] = 9;
                }
                Research::where('uuid', $requestData['uuid_penelitian'])->update($researchPost);
            } else if ($role == 'laboran' || $role == 'petugaspembayaran') {

                //? guard khusus petugas pembayaran: hanya user yang terdaftar sebagai admin laboratorium yang dituju penelitian
                if ($role == 'petugaspembayaran') {
                    $researchGuard = Research::where('uuid', $requestData['uuid_penelitian'])->first();
                    if (!$this->isAuthorizedPetugasPembayaran($user, $researchGuard)) {
                        DB::rollBack();
                        Log::warning('Unauthorized access attempt by user ID ' . $user->id . ' for research UUID ' . $requestData['uuid_penelitian']);
                        return response()->json([
                            'status' => 403,
                            'info' => 'Anda tidak berhak memverifikasi pengajuan ini, karena laboratorium yang dituju penelitian bukan laboratorium yang Anda kelola.'
                        ], 403);
                    }
                }

                if ($request->flag_persetujuan == '1') {
                    $researchPost['id_status_pengajuan'] = 3;

                    $researchData = Research::with(['lab','user'])->where('uuid', $requestData['uuid_penelitian'])->first();
                    $isUII = false;
                    if (($researchData->user['kd_program_studi'] == '613' || $researchData->user['kd_program_studi'] == '615' || $researchData->user['kd_program_studi'] == '616' || $researchData->user['kd_program_studi'] == '924' || $researchData->user['kd_program_studi'] == '939') || $researchData->user['kd_status'] == '5') {
                        $isUII = true;
                    }
                    if ($isUII) {
                        // Penelitian uii
                        $laboratoryData = Laboratory::where('id', $researchData->id_laboratorium)->first();

                        $from = \Carbon\Carbon::parse($researchData->tgl_mulai)->startOfDay();
                        $to = \Carbon\Carbon::parse($researchData->tgl_selesai)->startOfDay();
                        // $countMonthUsage = $to->diffInMonths($from) + 1;
                        $countMonthUsage = (int) ceil(($from->diffInDays($to) + 1) / 31);;
                        
                        $checkHasInvoice = Invoice::where('id_penelitian', $researchData->id)->where('id_status_pembayaran', '!=', 4)->where('kd_jenis_tagihan', '03')->first();
                        if (is_null($checkHasInvoice)) {

                            $invoicePost = [];
                            $invoicePost['id_penelitian'] = $researchData->id;
                            $invoicePost['kd_jenis_tagihan'] = '03';
                            $invoicePost['total_tagihan'] = $researchData->lab['tarif_internal'] * $countMonthUsage;
                            $invoicePost['uuid'] = Str::uuid()->toString();
                            Invoice::insert($invoicePost);

                            $lastInvoiceCreate = Invoice::where('uuid', $invoicePost['uuid'])->first();
                            $checkHasInvoiceDetail = InvoiceDetail::where('id_invoice', $lastInvoiceCreate->id)->first();
                            if (is_null($checkHasInvoiceDetail)) {
                                $invoiceDetailPost = [];
                                $invoiceDetailPost['id_invoice'] = $lastInvoiceCreate->id;
                                $invoiceDetailPost['satuan'] = $countMonthUsage;
                                $invoiceDetailPost['harga_satuan'] = $researchData->lab['tarif_internal'];
                                $invoiceDetailPost['harga_total'] = $researchData->lab['tarif_internal'] * $countMonthUsage;
                                InvoiceDetail::insert($invoiceDetailPost);
                            } else {
                                $invoiceDetailPost = [];
                                $invoiceDetailPost['satuan'] = $countMonthUsage;
                                $invoiceDetailPost['harga_satuan'] = $researchData->lab['tarif_internal'];
                                $invoiceDetailPost['harga_total'] = $researchData->lab['tarif_internal'] * $countMonthUsage;
                                InvoiceDetail::where('uuid', $checkHasInvoiceDetail->uuid)->update($invoiceDetailPost);
                            }

                            $checkHasResearchUsage = ResearchUsage::where('id_penelitian', $researchData->id)->where('id_jenis_barang', 4)->first();
                            $researchUsagePost['id_penelitian'] = $researchData->id;
                            $researchUsagePost['id_jenis_barang'] = 4;
                            $researchUsagePost['kd_barang'] = $laboratoryData->kd_laboratorium;
                            $researchUsagePost['nama_barang'] = $laboratoryData->nama_laboratorium . ' ' . \Carbon\Carbon::parse($researchData->tgl_mulai)->locale('id')->isoFormat('DD MMMM YYYY') . ' - ' . \Carbon\Carbon::parse($researchData->tgl_selesai)->locale('id')->isoFormat('DD MMMM YYYY');
                            $researchUsagePost['tgl_penggunaan'] = \Carbon\Carbon::parse($researchData->tgl_mulai);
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
                            $invoicePost['total_tagihan'] = $researchData->lab['tarif_internal'] * $countMonthUsage;
                            Invoice::where('uuid', $checkHasInvoice->uuid)->update($invoicePost);

                            $checkHasInvoiceDetail = InvoiceDetail::where('id_invoice', $checkHasInvoice->id)->first();
                            if (is_null($checkHasInvoiceDetail)) {
                                $invoiceDetailPost = [];
                                $invoiceDetailPost['id_invoice'] = $checkHasInvoice->id;
                                $invoiceDetailPost['satuan'] = $countMonthUsage;
                                $invoiceDetailPost['harga_satuan'] = $researchData->lab['tarif_internal'];
                                $invoiceDetailPost['harga_total'] = $researchData->lab['tarif_internal'] * $countMonthUsage;
                                InvoiceDetail::insert($invoiceDetailPost);
                            } else {
                                $invoiceDetailPost = [];
                                $invoiceDetailPost['satuan'] = $countMonthUsage;
                                $invoiceDetailPost['harga_satuan'] = $researchData->lab['tarif_internal'];
                                $invoiceDetailPost['harga_total'] = $researchData->lab['tarif_internal'] * $countMonthUsage;
                                InvoiceDetail::where('uuid', $checkHasInvoiceDetail->uuid)->update($invoiceDetailPost);
                            }

                            $checkHasResearchUsage = ResearchUsage::where('id_penelitian', $researchData->id)->where('id_jenis_barang', 4)->first();
                            $researchUsagePost['id_penelitian'] = $researchData->id;
                            $researchUsagePost['id_jenis_barang'] = 4;
                            $researchUsagePost['kd_barang'] = $laboratoryData->kd_laboratorium;
                            $researchUsagePost['nama_barang'] = $laboratoryData->nama_laboratorium . ' ' . \Carbon\Carbon::parse($researchData->tgl_mulai)->locale('id')->isoFormat('DD MMMM YYYY') . ' - ' . \Carbon\Carbon::parse($researchData->tgl_selesai)->locale('id')->isoFormat('DD MMMM YYYY');
                            $researchUsagePost['tgl_penggunaan'] = \Carbon\Carbon::parse($researchData->tgl_mulai);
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
                    } else {
                        // Penelitian non uii
                        $checkHasInvoice = Invoice::where('id_penelitian', $researchData->id)->where('id_status_pembayaran', '!=', 4)->where('kd_jenis_tagihan', '01')->first();
                        if (is_null($checkHasInvoice)) {
                            $invoicePost = [];
                            $invoicePost['id_penelitian'] = $researchData->id;
                            $invoicePost['kd_jenis_tagihan'] = '01';
                            $invoicePost['total_tagihan'] = $researchData->lab['tarif_deposit'];
                            $invoicePost['uuid'] = Str::uuid()->toString();
                            Invoice::insert($invoicePost);

                            $lastInvoiceCreate = Invoice::where('uuid', $invoicePost['uuid'])->first();
                            $checkHasInvoiceDetail = InvoiceDetail::where('id_invoice', $lastInvoiceCreate->id)->first();
                            if (is_null($checkHasInvoiceDetail)) {
                                $lastInvoiceCreate = Invoice::where('uuid', $invoicePost['uuid'])->first();
                                $invoiceDetailPost = [];
                                $invoiceDetailPost['id_invoice'] = $lastInvoiceCreate->id;
                                $invoiceDetailPost['satuan'] = 1;
                                $invoiceDetailPost['harga_satuan'] = $researchData->lab['tarif_deposit'];
                                $invoiceDetailPost['harga_total'] = $researchData->lab['tarif_deposit'];
                                InvoiceDetail::insert($invoiceDetailPost);
                            } else {
                                $invoiceDetailPost = [];
                                $invoiceDetailPost['satuan'] = 1;
                                $invoiceDetailPost['harga_satuan'] = $researchData->lab['tarif_deposit'];
                                $invoiceDetailPost['harga_total'] = $researchData->lab['tarif_deposit'];
                                InvoiceDetail::where('uuid', $checkHasInvoiceDetail->uuid)->update($invoiceDetailPost);
                            }
                        } else if ($checkHasInvoice && $checkHasInvoice->id_status_pembayaran == 1){
                            $invoicePost = [];
                            $invoicePost['total_tagihan'] = $researchData->lab['tarif_deposit'];
                            Invoice::where('uuid', $checkHasInvoice->uuid)->update($invoicePost);

                            $checkHasInvoiceDetail = InvoiceDetail::where('id_invoice', $checkHasInvoice->id)->first();
                            if (!$checkHasInvoiceDetail) {
                                $invoiceDetailPost = [];
                                $invoiceDetailPost['id_invoice'] = $checkHasInvoice->id;
                                $invoiceDetailPost['satuan'] = 1;
                                $invoiceDetailPost['harga_satuan'] = $researchData->lab['tarif_deposit'];
                                $invoiceDetailPost['harga_total'] = $researchData->lab['tarif_deposit'];
                                InvoiceDetail::insert($invoiceDetailPost);
                            } else {
                                $invoiceDetailPost = [];
                                $invoiceDetailPost['satuan'] = 1;
                                $invoiceDetailPost['harga_satuan'] = $researchData->lab['tarif_deposit'];
                                $invoiceDetailPost['harga_total'] = $researchData->lab['tarif_deposit'];
                                InvoiceDetail::where('uuid', $checkHasInvoiceDetail->uuid)->update($invoiceDetailPost);
                            }
                        }
                    }
                } else {
                    $researchPost['id_status_pengajuan'] = 9;
                }
                Research::where('uuid', $requestData['uuid_penelitian'])->update($researchPost);
            }

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data penelitian berhasil diverif'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function requestDoneUsage(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid_penelitian' => 'required',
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

            Research::where('uuid', $requestData['uuid_penelitian'])->where('id_status_pengajuan', '!=', 8)->update([
                'id_status_pengajuan' => 5,
                'user_updated' => $user->nama,
                'updated_at' => \Carbon\Carbon::now()
            ]);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Request selesai penggunaan berhasil diupdate'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function doneUsage(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid_penelitian' => 'required',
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

            Research::where('uuid', $requestData['uuid_penelitian'])->update([
                'id_status_pengajuan' => 8,
                'user_updated' => $user->nama,
                'updated_at' => \Carbon\Carbon::now(),
                'catatan' => $requestData['catatan'] ? $requestData['catatan'] : NULL
            ]);

            // Create pengembalian dana
            $research = Research::where('uuid', $requestData['uuid_penelitian'])->first();
            if ($research->sisa_deposit) {
                $findInvoice = Invoice::where('kd_jenis_tagihan', '01')->where('id_penelitian', $research->id)->first();
                if ($findInvoice) {
                    ReturnDeposit::insert([
                        'id_invoice' => $findInvoice->id,
                        'id_status_pengembalian_deposit' => 1,
                        'nominal_pengembalian' => $research->sisa_deposit,
                        'no_rekening_tujuan' => $findInvoice->no_rekening_pembayaran,
                        'nama_bank_tujuan' => $findInvoice->bank_pembayaran,
                        'nama_pemilik_rekening_tujuan' => $findInvoice->nama_rekening_pembayaran
                    ]);
                } else {
                    DB::rollBack();
                    return response()->json([
                        'status' => 500,
                        'data' => $request->all(),
                        'info' => 'Invoice deposit tidak ditemukan'
                    ], 500);
                }
            }

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Selesai penggunaan berhasil diupdate'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function revertToUsageStatus(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid_penelitian' => 'required',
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

            $research = Research::where('uuid', $requestData['uuid_penelitian'])->first();
            $userResearch = User::where('id', $research->id_user)->first();

            if (($userResearch->kd_program_studi == '613' || $userResearch->kd_program_studi == '615' || $userResearch->kd_program_studi == '616' || $userResearch->kd_program_studi == '924' || $userResearch->kd_program_studi == '939')) {
                Research::where('uuid', $requestData['uuid_penelitian'])->update([
                    'id_status_pengajuan' => 3,
                    'user_updated' => $user->nama,
                    'updated_at' => \Carbon\Carbon::now()
                ]);
            } else {
                Research::where('uuid', $requestData['uuid_penelitian'])->update([
                    'id_status_pengajuan' => 4,
                    'user_updated' => $user->nama,
                    'updated_at' => \Carbon\Carbon::now()
                ]);
            }

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Revert berhasil dilakukan'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }
}
