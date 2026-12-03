<?php

namespace App\Http\Controllers;

use App\Models\Instrument;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Item;
use App\Models\Laboratory;
use App\Models\Research;
use App\Models\ResearchReturn;
use App\Models\ResearchUsage;
use App\Models\ResearchUsageHistory;
use App\Models\SubmissionHistory;
use App\Models\Tool;
use App\Models\User;
use App\Models\VwResearchReturn;
use App\Models\VwResearchUsage;
use App\Models\VwResearchUsageGroup;
use App\Models\VwResearchUsageHistory;
use App\Utils\FuncValidation;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ResearchUsageController extends Controller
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
        $research = Research::where('uuid', $request->uuid)->first();
        if (isset($research)) {
            $where[] = ['id_penelitian', $research->id];
            if (isset($request->search)) {
                $where[] = ['nama_barang', 'like', '%'.$request->search.'%'];
            }
            $research['penggunaan'] = [];
            $research['penggunaan'] = ResearchUsage::with('jenis_barang')->where('flag_aktif', 1)->where($where);
            if (!isset($request->flag_officer) || $request->flag_officer != '1') {
                $research['penggunaan'] = $research['penggunaan']->where('id_user', $user->id);
            }
            if (isset($request->flag_alat) && $request->flag_alat == '1') {
                $research['penggunaan'] = $research['penggunaan']->where('id_jenis_barang', 1);
            }
            if (isset($request->flag_selain_alat) && $request->flag_selain_alat == '1') {
                $research['penggunaan'] = $research['penggunaan']->whereIn('id_jenis_barang', [2,3]);
            }
            $research['penggunaan'] = $research['penggunaan']->orderBy('created_at', 'desc')->get();

            $research['riwayat_penggunaan'] = ResearchUsageHistory::with('status_submission')->where('id_penelitian', $research->id)->get();

            $research['pengembalian'] = ResearchReturn::with('jenis_barang')->where('id_penelitian', $research->id)->get();
            
            $research['total'] = 0;
            foreach ($research['penggunaan'] as $key => $valuePg) {
                $research['total'] += $valuePg->harga_total;
            }
        }
        
        return response()->json([
            'status' => 200,
            'data' => $research,
            'info' => 'Berhasil get data penggunaan penelitian'
        ], 200);
    }

    public function create(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid_penelitian' => 'required',
            'tgl_penggunaan' => 'required',
            'penggunaan' => 'required',
            'penggunaan.*.id_laboratorium' => '',
            'penggunaan.*.id_jenis_barang' => 'required',
            'penggunaan.*.id_barang' => 'required',
            'penggunaan.*.jlh_penggunaan' => '',
            'penggunaan.*.jam_mulai' => '',
            'penggunaan.*.jam_selesai' => '',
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

            $isUII = false;
            if (($user->kd_program_studi == '613' || $user->kd_program_studi == '615' || $user->kd_program_studi == '616' || $user->kd_program_studi == '924' || $user->kd_program_studi == '939') || $user->kd_status == '5') {
                $isUII = true;
            }

            $requestData['id_user'] = $user->id;

            $findResearch = Research::where('uuid', $requestData['uuid_penelitian'])->first();
            $historyReserachUsagePost = [];
            $historyResearchUuid = Str::uuid()->toString();
            $historyReserachUsagePost['uuid'] = $historyResearchUuid;
            $historyReserachUsagePost['id_penelitian'] = $findResearch->id;
            $historyReserachUsagePost['id_status_pengajuan'] = 10;
            ResearchUsageHistory::insert($historyReserachUsagePost);

            $findResearchUsageHistory = ResearchUsageHistory::where('uuid', $historyResearchUuid)->first();

            foreach ($requestData['penggunaan'] as $key => $value) {

                $researchUsagePost = [];
                switch ($value['id_jenis_barang']) {
                    case 1:
                        $findItem = Tool::where('id', $value['id_barang'])->first();
                        $researchUsagePost['nama_barang'] = $findItem->nama_alat;
                        $researchUsagePost['kd_barang'] = $findItem->kd_alat;
                        $researchUsagePost['satuan'] = '';
                        $researchUsagePost['jlh_penggunaan'] = $value['jlh_penggunaan'];
                        $researchUsagePost['harga_satuan'] = 0;
                        $researchUsagePost['harga_total'] = $researchUsagePost['harga_satuan'] * $value['jlh_penggunaan'];

                        // $findResearchToolReturn = ResearchReturn::where('id_penelitian', $findResearch->id)
                        // ->where('id_jenis_barang', $value['id_jenis_barang'])
                        // ->where('kd_barang', $findItem->kd_alat)
                        // ->first();

                        // if ($findResearchToolReturn) {
                        //     ResearchReturn::where('id', $findResearchToolReturn->id)->update([
                        //         'jlh_penggunaan' => $findResearchToolReturn->jlh_penggunaan + $researchUsagePost['jlh_penggunaan'],
                        //     ]);
                        // } else {
                        //     ResearchReturn::insert([
                        //         'id_penelitian' => $findResearch->id,
                        //         'id_jenis_barang' => $value['id_jenis_barang'],
                        //         'kd_barang' => $findItem->kd_alat,
                        //         'nama_barang' => $findItem->nama_instrumen,
                        //         'jlh_penggunaan' => $researchUsagePost['jlh_penggunaan'],
                        //     ]);
                        // }
                        break;
                    case 2:
                        $findItem = Item::where('id', $value['id_barang'])->first();
                        $researchUsagePost['nama_barang'] = $findItem->nama_bahan;
                        $researchUsagePost['kd_barang'] = $findItem->kd_bahan;
                        $researchUsagePost['satuan'] = $findItem->satuan;
                        $researchUsagePost['jlh_penggunaan'] = $value['jlh_penggunaan'];
                        $researchUsagePost['harga_satuan'] = $isUII ? $findItem->tarif_internal : $findItem->tarif_eksternal;
                        $researchUsagePost['harga_total'] = $researchUsagePost['harga_satuan'] * $value['jlh_penggunaan'];
                        break;
                    case 3:
                        $findItem = Instrument::where('id', $value['id_barang'])->first();
                        $researchUsagePost['nama_barang'] = $findItem->nama_instrumen;
                        $researchUsagePost['kd_barang'] = $findItem->kd_instrumen;
                        $researchUsagePost['satuan'] = $findItem->satuan;
                        $usageCount = 0;
                        if ($findItem->satuan == 'formula' || $findItem->satuan == 'plate') {
                            $researchUsagePost['jlh_penggunaan'] = $value['jlh_penggunaan'] / $findItem->durasi;
                            $usageCount = $researchUsagePost['jlh_penggunaan'];
                        } else {
                            $researchUsagePost['jam_mulai'] = $value['jam_mulai'];
                            $researchUsagePost['jam_selesai'] = $value['jam_selesai'];
                            $to = Carbon::createFromFormat('Y-m-d H:i:s', '2023-5-5 '.$value['jam_mulai'].':00');
                            $from = Carbon::createFromFormat('Y-m-d H:i:s', '2023-5-5 '.$value['jam_selesai'].':00');
                            $diffMinutes = $from->diffInMinutes($to);
                            $diffSession = intval($diffMinutes / $findItem->durasi);
                            if ($diffMinutes % $findItem->durasi != 0) {
                                $diffSession = $diffSession + 1;
                            }
                            $researchUsagePost['jlh_penggunaan'] = $diffMinutes;
                            $usageCount = $diffSession;
                        }
                        $researchUsagePost['harga_satuan'] = $isUII ? $findItem->tarif_internal : $findItem->tarif_eksternal;
                        $researchUsagePost['harga_total'] = $researchUsagePost['harga_satuan'] * $usageCount;
                        break;
                    default:
                        # code...
                        break;
                }
                $researchUsagePost['id_penelitian'] = $findResearch->id;
                $researchUsagePost['id_riwayat_penggunaan'] = $findResearchUsageHistory->id;
                $researchUsagePost['id_jenis_barang'] = $value['id_jenis_barang'];
                $researchUsagePost['id_laboratorium'] = $value['id_laboratorium'];
                $researchUsagePost['tgl_penggunaan'] = $requestData['tgl_penggunaan'];
                ResearchUsage::insert($researchUsagePost);

                $researchPost = [];
                $researchPost['id_status_pengajuan'] = 10;
                $researchPost['user_updated'] = $user->nama;
                $researchPost['updated_at'] = \Carbon\Carbon::now();
                Research::where('uuid', $requestData['uuid_penelitian'])->update($researchPost);
            }

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data penggunaan berhasil disimpan'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function createByAdmin(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid_penelitian' => 'required',
            'tgl_penggunaan' => 'required',
            'penggunaan' => 'required',
            'penggunaan.*.id_jenis_barang' => 'required',
            'penggunaan.*.id_barang' => 'required',
            'penggunaan.*.jlh_penggunaan' => '',
            'penggunaan.*.jam_mulai' => '',
            'penggunaan.*.jam_selesai' => '',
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

            $findResearch = Research::where('uuid', $requestData['uuid_penelitian'])->first();

            $findUser = User::where('id', $findResearch->id_user)->first();

            $isUII = false;
            if (($findUser->kd_program_studi == '613' || $findUser->kd_program_studi == '615' || $findUser->kd_program_studi == '616' || $findUser->kd_program_studi == '924' || $findUser->kd_program_studi == '939') || $findUser->kd_status == '5') {
                $isUII = true;
            }

            $requestData['id_user'] = $findResearch->id_user;

            $historyReserachUsagePost = [];
            $historyResearchUuid = Str::uuid()->toString();
            $historyReserachUsagePost['uuid'] = $historyResearchUuid;
            $historyReserachUsagePost['id_penelitian'] = $findResearch->id;
            $historyReserachUsagePost['id_status_pengajuan'] = 10;
            ResearchUsageHistory::insert($historyReserachUsagePost);

            $findResearchUsageHistory = ResearchUsageHistory::where('uuid', $historyResearchUuid)->first();

            foreach ($requestData['penggunaan'] as $key => $value) {

                $researchUsagePost = [];
                switch ($value['id_jenis_barang']) {
                    case 1:
                        $findItem = Tool::where('id', $value['id_barang'])->first();
                        $researchUsagePost['nama_barang'] = $findItem->nama_alat;
                        $researchUsagePost['kd_barang'] = $findItem->kd_alat;
                        $researchUsagePost['satuan'] = '';
                        $researchUsagePost['jlh_penggunaan'] = $value['jlh_penggunaan'];
                        $researchUsagePost['harga_satuan'] = 0;
                        $researchUsagePost['harga_total'] = $researchUsagePost['harga_satuan'] * $value['jlh_penggunaan'];

                        // $findResearchToolReturn = ResearchReturn::where('id_penelitian', $findResearch->id)
                        // ->where('id_jenis_barang', $value['id_jenis_barang'])
                        // ->where('kd_barang', $findItem->kd_alat)
                        // ->first();

                        // if ($findResearchToolReturn) {
                        //     ResearchReturn::where('id', $findResearchToolReturn->id)->update([
                        //         'jlh_penggunaan' => $findResearchToolReturn->jlh_penggunaan + $researchUsagePost['jlh_penggunaan'],
                        //     ]);
                        // } else {
                        //     ResearchReturn::insert([
                        //         'id_penelitian' => $findResearch->id,
                        //         'id_jenis_barang' => $value['id_jenis_barang'],
                        //         'kd_barang' => $findItem->kd_alat,
                        //         'nama_barang' => $findItem->nama_instrumen,
                        //         'jlh_penggunaan' => $researchUsagePost['jlh_penggunaan'],
                        //     ]);
                        // }
                        break;
                    case 2:
                        $findItem = Item::where('id', $value['id_barang'])->first();
                        $researchUsagePost['nama_barang'] = $findItem->nama_bahan;
                        $researchUsagePost['kd_barang'] = $findItem->kd_bahan;
                        $researchUsagePost['satuan'] = $findItem->satuan;
                        $researchUsagePost['jlh_penggunaan'] = $value['jlh_penggunaan'];
                        $researchUsagePost['harga_satuan'] = $isUII ? $findItem->tarif_internal : $findItem->tarif_eksternal;
                        $researchUsagePost['harga_total'] = $researchUsagePost['harga_satuan'] * $value['jlh_penggunaan'];
                        break;
                    case 3:
                        $findItem = Instrument::where('id', $value['id_barang'])->first();
                        $researchUsagePost['nama_barang'] = $findItem->nama_instrumen;
                        $researchUsagePost['kd_barang'] = $findItem->kd_instrumen;
                        $researchUsagePost['satuan'] = $findItem->satuan;
                        $usageCount = 0;
                        if ($findItem->satuan == 'formula' || $findItem->satuan == 'plate') {
                            $researchUsagePost['jlh_penggunaan'] = $value['jlh_penggunaan'] / $findItem->durasi;
                            $usageCount = $researchUsagePost['jlh_penggunaan'];
                        } else {
                            $researchUsagePost['jam_mulai'] = $value['jam_mulai'];
                            $researchUsagePost['jam_selesai'] = $value['jam_selesai'];
                            $to = Carbon::createFromFormat('Y-m-d H:i:s', '2023-5-5 '.$value['jam_mulai'].':00');
                            $from = Carbon::createFromFormat('Y-m-d H:i:s', '2023-5-5 '.$value['jam_selesai'].':00');
                            $diffMinutes = $from->diffInMinutes($to);
                            $diffSession = intval($diffMinutes / $findItem->durasi);
                            if ($diffMinutes % $findItem->durasi != 0) {
                                $diffSession = $diffSession + 1;
                            }
                            $researchUsagePost['jlh_penggunaan'] = $diffMinutes;
                            $usageCount = $diffSession;
                        }
                        $researchUsagePost['harga_satuan'] = $isUII ? $findItem->tarif_internal : $findItem->tarif_eksternal;
                        $researchUsagePost['harga_total'] = $researchUsagePost['harga_satuan'] * $usageCount;
                        break;
                    default:
                        # code...
                        break;
                }
                $researchUsagePost['id_penelitian'] = $findResearch->id;
                $researchUsagePost['id_riwayat_penggunaan'] = $findResearchUsageHistory->id;
                $researchUsagePost['id_jenis_barang'] = $value['id_jenis_barang'];
                $researchUsagePost['tgl_penggunaan'] = $requestData['tgl_penggunaan'];
                ResearchUsage::insert($researchUsagePost);

                $researchPost = [];
                $researchPost['id_status_pengajuan'] = 10;
                $researchPost['user_updated'] = $user->nama;
                $researchPost['updated_at'] = \Carbon\Carbon::now();
                Research::where('uuid', $requestData['uuid_penelitian'])->update($researchPost);
            }

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data penggunaan berhasil disimpan'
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
            'tgl_penggunaan' => 'required',
            'penggunaan' => 'required',
            'penggunaan.*.id_jenis_barang' => 'required',
            'penggunaan.*.id_laboratorium' => '',
            'penggunaan.*.id_barang' => 'required',
            'penggunaan.*.jlh_penggunaan' => '',
            'penggunaan.*.jam_mulai' => '',
            'penggunaan.*.jam_selesai' => '',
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

            $findResearchUsageHistory = ResearchUsageHistory::where('uuid', $requestData['uuid'])->first();

            $findResearch = Research::where('id', $findResearchUsageHistory->id_penelitian)->first();

            $findUser = User::where('id', $findResearch->id_user)->first();

            $findResearchUsageAll = ResearchUsage::where('id_penelitian', $findResearch->id)
            ->where('id_riwayat_penggunaan', $findResearchUsageHistory->id)->first();

            // delete existing usage
            ResearchUsage::where('id_penelitian', $findResearch->id)
            ->where('id_riwayat_penggunaan', $findResearchUsageHistory->id)->delete();

            $isUII = false;
            if (($findUser->kd_program_studi == '613' || $findUser->kd_program_studi == '615' || $findUser->kd_program_studi == '616' || $findUser->kd_program_studi == '924' || $findUser->kd_program_studi == '939') || $findUser->kd_status == '5') {
                $isUII = true;
            }

            $requestData['id_user'] = $findResearch->id_user;
            foreach ($requestData['penggunaan'] as $key => $value) {

                $researchUsagePost = [];
                switch ($value['id_jenis_barang']) {
                    case 1:
                        $findItem = Tool::where('id', $value['id_barang'])->first();
                        $researchUsagePost['nama_barang'] = $findItem->nama_alat;
                        $researchUsagePost['kd_barang'] = $findItem->kd_alat;
                        $researchUsagePost['satuan'] = '';
                        $researchUsagePost['jlh_penggunaan'] = $value['jlh_penggunaan'];
                        $researchUsagePost['harga_satuan'] = 0;
                        $researchUsagePost['harga_total'] = $researchUsagePost['harga_satuan'] * $value['jlh_penggunaan'];
                        break;
                    case 2:
                        $findItem = Item::where('id', $value['id_barang'])->first();
                        $researchUsagePost['nama_barang'] = $findItem->nama_bahan;
                        $researchUsagePost['kd_barang'] = $findItem->kd_bahan;
                        $researchUsagePost['satuan'] = $findItem->satuan;
                        $researchUsagePost['jlh_penggunaan'] = $value['jlh_penggunaan'];
                        $researchUsagePost['harga_satuan'] = $isUII ? $findItem->tarif_internal : $findItem->tarif_eksternal;
                        $researchUsagePost['harga_total'] = $researchUsagePost['harga_satuan'] * $value['jlh_penggunaan'];
                        break;
                    case 3:
                        $findItem = Instrument::where('id', $value['id_barang'])->first();
                        $researchUsagePost['nama_barang'] = $findItem->nama_instrumen;
                        $researchUsagePost['kd_barang'] = $findItem->kd_instrumen;
                        $researchUsagePost['satuan'] = $findItem->satuan;
                        $usageCount = 0;
                        if ($findItem->satuan == 'formula' || $findItem->satuan == 'plate') {
                            $researchUsagePost['jlh_penggunaan'] = $value['jlh_penggunaan'] / $findItem->durasi;
                            $usageCount = $researchUsagePost['jlh_penggunaan'];
                        } else {
                            $researchUsagePost['jam_mulai'] = $value['jam_mulai'];
                            $researchUsagePost['jam_selesai'] = $value['jam_selesai'];
                            $to = Carbon::createFromFormat('Y-m-d H:i:s', '2023-5-5 '.$value['jam_mulai'].':00');
                            $from = Carbon::createFromFormat('Y-m-d H:i:s', '2023-5-5 '.$value['jam_selesai'].':00');
                            $diffMinutes = $from->diffInMinutes($to);
                            $diffSession = intval($diffMinutes / $findItem->durasi);
                            if ($diffMinutes % $findItem->durasi != 0) {
                                $diffSession = $diffSession + 1;
                            }
                            $researchUsagePost['jlh_penggunaan'] = $diffMinutes;
                            $usageCount = $diffSession;
                        }
                        $researchUsagePost['harga_satuan'] = $isUII ? $findItem->tarif_internal : $findItem->tarif_eksternal;
                        $researchUsagePost['harga_total'] = $researchUsagePost['harga_satuan'] * $usageCount;
                        break;
                    default:
                        # code...
                        break;
                }
                $researchUsagePost['id_penelitian'] = $findResearch->id;
                $researchUsagePost['id_riwayat_penggunaan'] = $findResearchUsageHistory->id;
                $researchUsagePost['id_jenis_barang'] = $value['id_jenis_barang'];
                $researchUsagePost['id_laboratorium'] = $value['id_laboratorium'];
                $researchUsagePost['tgl_penggunaan'] = $requestData['tgl_penggunaan'];
                $researchUsagePost['created_at'] = $findResearchUsageAll->created_at;

                // $findResearchUsage = ResearchUsage::where('id_penelitian', $findResearch->id)
                // ->where('id_riwayat_penggunaan', $findResearchUsageHistory->id)
                // ->where('id_jenis_barang', $value['id_jenis_barang'])
                // ->where('kd_barang', $researchUsagePost['kd_barang'])
                // ->first();
                // if ($findResearchUsage) {
                //     ResearchUsage::where('id', $findResearchUsage->id)->update($researchUsagePost);
                // } else {
                //     ResearchUsage::insert($researchUsagePost);
                // }

                ResearchUsage::insert($researchUsagePost);

                $researchPost = [];
                $researchPost['user_updated'] = $user->nama;
                $researchPost['updated_at'] = \Carbon\Carbon::now();
                Research::where('id', $findResearchUsageHistory->id_penelitian)->update($researchPost);
            }

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data penggunaan berhasil diupdate'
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
            'tgl_penggunaan' => 'required',
            'flag_persetujuan' => 'required',
            'penggunaan' => 'required',
            'penggunaan.*.id_jenis_barang' => 'required',
            'penggunaan.*.id_laboratorium' => '',
            'penggunaan.*.id_barang' => 'required',
            'penggunaan.*.jlh_penggunaan' => '',
            'penggunaan.*.jam_mulai' => '',
            'penggunaan.*.jam_selesai' => '',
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

            $historyReserachUsagePost = [];
            $historyReserachUsagePost['id_status_pengajuan'] = ($requestData['flag_persetujuan'] == '1' ? 11 : 12);
            ResearchUsageHistory::where('uuid', $requestData['uuid'])->update($historyReserachUsagePost);

            $findResearchUsageHistory = ResearchUsageHistory::where('uuid', $requestData['uuid'])->first();

            $findResearch = Research::where('id', $findResearchUsageHistory->id_penelitian)->first();

            $findUser = User::where('id', $findResearch->id_user)->first();

            $findResearchUsageAll = ResearchUsage::where('id_penelitian', $findResearch->id)
            ->where('id_riwayat_penggunaan', $findResearchUsageHistory->id)->first();

            // delete existing usage
            ResearchUsage::where('id_penelitian', $findResearch->id)
            ->where('id_riwayat_penggunaan', $findResearchUsageHistory->id)->delete();

            $isUII = false;
            if (($findUser->kd_program_studi == '613' || $findUser->kd_program_studi == '615' || $findUser->kd_program_studi == '616' || $findUser->kd_program_studi == '924' || $findUser->kd_program_studi == '939') || $findUser->kd_status == '5') {
                $isUII = true;
            }

            $requestData['id_user'] = $findResearch->id_user;
            foreach ($requestData['penggunaan'] as $key => $value) {

                $researchUsagePost = [];
                switch ($value['id_jenis_barang']) {
                    case 1:
                        $findItem = Tool::where('id', $value['id_barang'])->first();
                        $researchUsagePost['nama_barang'] = $findItem->nama_alat;
                        $researchUsagePost['kd_barang'] = $findItem->kd_alat;
                        $researchUsagePost['satuan'] = '';
                        $researchUsagePost['jlh_penggunaan'] = $value['jlh_penggunaan'];
                        $researchUsagePost['harga_satuan'] = 0;
                        $researchUsagePost['harga_total'] = $researchUsagePost['harga_satuan'] * $value['jlh_penggunaan'];

                        if ($requestData['flag_persetujuan'] == '1') {
                            $findResearchToolReturn = ResearchReturn::where('id_penelitian', $findResearch->id)
                            ->where('id_jenis_barang', $value['id_jenis_barang'])
                            ->where('kd_barang', $findItem->kd_alat)
                            ->first();
    
                            if ($findResearchToolReturn) {
                                ResearchReturn::where('id', $findResearchToolReturn->id)->update([
                                    'jlh_penggunaan' => $findResearchToolReturn->jlh_penggunaan + $researchUsagePost['jlh_penggunaan'],
                                ]);
                            } else {
                                ResearchReturn::insert([
                                    'id_penelitian' => $findResearch->id,
                                    'id_jenis_barang' => $value['id_jenis_barang'],
                                    'kd_barang' => $findItem->kd_alat,
                                    'nama_barang' => $findItem->nama_alat,
                                    'jlh_penggunaan' => $researchUsagePost['jlh_penggunaan'],
                                ]);
                            }
                        }
                        break;
                    case 2:
                        $findItem = Item::where('id', $value['id_barang'])->first();
                        $researchUsagePost['nama_barang'] = $findItem->nama_bahan;
                        $researchUsagePost['kd_barang'] = $findItem->kd_bahan;
                        $researchUsagePost['satuan'] = $findItem->satuan;
                        $researchUsagePost['jlh_penggunaan'] = $value['jlh_penggunaan'];
                        $researchUsagePost['harga_satuan'] = $isUII ? $findItem->tarif_internal : $findItem->tarif_eksternal;
                        $researchUsagePost['harga_total'] = $researchUsagePost['harga_satuan'] * $value['jlh_penggunaan'];
                        break;
                    case 3:
                        $findItem = Instrument::where('id', $value['id_barang'])->first();
                        $researchUsagePost['nama_barang'] = $findItem->nama_instrumen;
                        $researchUsagePost['kd_barang'] = $findItem->kd_instrumen;
                        $researchUsagePost['satuan'] = $findItem->satuan;
                        $usageCount = 0;
                        if ($findItem->satuan == 'formula' || $findItem->satuan == 'plate') {
                            $researchUsagePost['jlh_penggunaan'] = $value['jlh_penggunaan'] / $findItem->durasi;
                            $usageCount = $researchUsagePost['jlh_penggunaan'];
                        } else {
                            $researchUsagePost['jam_mulai'] = $value['jam_mulai'];
                            $researchUsagePost['jam_selesai'] = $value['jam_selesai'];
                            $to = Carbon::createFromFormat('Y-m-d H:i:s', '2023-5-5 '.$value['jam_mulai'].':00');
                            $from = Carbon::createFromFormat('Y-m-d H:i:s', '2023-5-5 '.$value['jam_selesai'].':00');
                            $diffMinutes = $from->diffInMinutes($to);
                            $diffSession = intval($diffMinutes / $findItem->durasi);
                            if ($diffMinutes % $findItem->durasi != 0) {
                                $diffSession = $diffSession + 1;
                            }
                            $researchUsagePost['jlh_penggunaan'] = $diffMinutes;
                            $usageCount = $diffSession;
                        }
                        $researchUsagePost['harga_satuan'] = $isUII ? $findItem->tarif_internal : $findItem->tarif_eksternal;
                        $researchUsagePost['harga_total'] = $researchUsagePost['harga_satuan'] * $usageCount;
                        break;
                    default:
                        # code...
                        break;
                }
                $researchUsagePost['id_penelitian'] = $findResearch->id;
                $researchUsagePost['id_riwayat_penggunaan'] = $findResearchUsageHistory->id;
                $researchUsagePost['id_laboratorium'] = $value['id_laboratorium'];
                $researchUsagePost['id_jenis_barang'] = $value['id_jenis_barang'];
                $researchUsagePost['tgl_penggunaan'] = $requestData['tgl_penggunaan'];
                $researchUsagePost['created_at'] = $findResearchUsageAll->created_at;

                // $findResearchUsage = ResearchUsage::where('id_penelitian', $findResearch->id)
                // ->where('id_riwayat_penggunaan', $findResearchUsageHistory->id)
                // ->where('id_jenis_barang', $value['id_jenis_barang'])
                // ->where('kd_barang', $researchUsagePost['kd_barang'])
                // ->first();
                // if ($findResearchUsage) {
                //     ResearchUsage::where('id', $findResearchUsage->id)->update($researchUsagePost);
                // } else {
                //     ResearchUsage::insert($researchUsagePost);
                // }

                ResearchUsage::insert($researchUsagePost);

                $researchPost = [];
                $researchPost['id_status_pengajuan'] = ($requestData['flag_persetujuan'] == '1' ? 11 : 12);;
                $researchPost['user_updated'] = $user->nama;
                $researchPost['updated_at'] = \Carbon\Carbon::now();
                Research::where('id', $findResearchUsageHistory->id_penelitian)->update($researchPost);
            }

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data penggunaan berhasil diverif'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function returnTool(Request $request)
    {
        // $response = Http::withHeaders([
        //     'Authorization' => $request->header('Authorization')
        // ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
        // $user = null;
        // if (!isset($request->flag_officer) || $request->flag_officer != '1') {
        //     $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();
        // }
        
        $research = [];
        $findResearch = Research::where('uuid', $request->uuid)->first();
        if (isset($findResearch)) {
            $research = VwResearchReturn::where(function ($query) use ($request) {
                if (isset($request->search)) {
                    return $query->where('kd_barang', 'like', '%'.$request->search.'%')->orWhere('nama_barang', 'like', '%'.$request->search.'%');
                } else {
                    return $query;
                }
            })->where('id_penelitian', $findResearch->id)->get();
        }
        
        return response()->json([
            'status' => 200,
            'data' => $research,
            'info' => 'Berhasil get data pengembalian penggunaan penelitian'
        ], 200);
    }

    public function returnToolUpdate(Request $request) 
    {

        $requestData = $request->all();
        $rules = [
            'pengembalian' => 'required',
            'pengembalian.*.uuid' => 'required',
            'pengembalian.*.jlh_kembali' => 'required',
            'pengembalian.*.jlh_rusak' => 'required',
            'pengembalian.*.jlh_diganti' => 'required',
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

            foreach ($requestData['pengembalian'] as $key => $value) {
                ResearchReturn::where('uuid', $value['uuid'])->update([
                    'jlh_kembali' => $value['jlh_kembali'],
                    'jlh_rusak' => $value['jlh_rusak'],
                    'jlh_diganti' => $value['jlh_diganti'],
                    'user_updated' => $user->nama
                ]);
            }

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data pengembalian berhasil disimpan'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function historyUsage(Request $request)
    {
        // $response = Http::withHeaders([
        //     'Authorization' => $request->header('Authorization')
        // ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
        // $user = null;
        // if (!isset($request->flag_officer) || $request->flag_officer != '1') {
        //     $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();
        // }
        
        $research = [];
        $findResearch = Research::where('uuid', $request->uuid)->first();
        if (isset($findResearch)) {
            $research = VwResearchUsageHistory::where(function ($query) use ($request) {
                if (isset($request->search)) {
                    return $query->where('status_pengajuan', 'like', '%'.$request->search.'%')->orWhere('created_at', 'like', '%'.$request->search.'%');
                } else {
                    return $query;
                }
            })->where('id_penelitian', $findResearch->id)->orderBy('tgl_input', 'DESC')->get();
        }

        return response()->json([
            'status' => 200,
            'data' => $research,
            'info' => 'Berhasil get data riwayat penggunaan penelitian'
        ], 200);
    }

    public function historyUsageDetail(Request $request)
    {
        // $response = Http::withHeaders([
        //     'Authorization' => $request->header('Authorization')
        // ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
        // $user = null;
        // if (!isset($request->flag_officer) || $request->flag_officer != '1') {
        //     $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();
        // }
        
        $research = [];
        $total = 0;
        $findHistoryOnly = ResearchUsageHistory::where('uuid', $request->uuid)->get();
        foreach ($findHistoryOnly as $key => $value) {
            $research = VwResearchUsage::where(function ($query) use ($request) {
                if (isset($request->search)) {
                    return $query->where('kd_barang', 'like', '%'.$request->search.'%')->orWhere('nama_barang', 'like', '%'.$request->search.'%');
                } else {
                    return $query;
                }
            })->where('id_riwayat_penggunaan', $value->id)->whereIn('id_jenis_barang', [1,2,3])->get();

            foreach ($research as $key => $valuePg) {
                $total += $valuePg->harga_total;
            }
        }
        
        return response()->json([
            'status' => 200,
            'data' => $research,
            'total' => $total,
            'info' => 'Berhasil get data barang penggunaan penelitian'
        ], 200);
    }

    public function verifiedUsage(Request $request)
    {
        // $response = Http::withHeaders([
        //     'Authorization' => $request->header('Authorization')
        // ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
        // $user = null;
        // if (!isset($request->flag_officer) || $request->flag_officer != '1') {
        //     $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();
        // }
        
        $research = [];
        $total = 0;
        $findResearch = Research::where('uuid', $request->uuid)->first();
        if (isset($findResearch)) {
            $research = VwResearchUsageGroup::where(function ($query) use ($request) {
                if (isset($request->search)) {
                    return $query->where('kd_barang', 'like', '%'.$request->search.'%')->orWhere('nama_barang', 'like', '%'.$request->search.'%');
                } else {
                    return $query;
                }
            })->where('id_penelitian', $findResearch->id)->whereIn('id_jenis_barang', [2,3,4])->get();

            foreach ($research as $key => $valuePg) {
                $total += $valuePg->harga_total;
            }
        }

        return response()->json([
            'status' => 200,
            'data' => $research,
            'total' => $total,
            'info' => 'Berhasil get data barang penggunaan penelitian'
        ], 200);
    }

    public function verifiedUsageTool(Request $request)
    {
        // $response = Http::withHeaders([
        //     'Authorization' => $request->header('Authorization')
        // ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
        // $user = null;
        // if (!isset($request->flag_officer) || $request->flag_officer != '1') {
        //     $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();
        // }
        
        $research = [];
        $findResearch = Research::where('uuid', $request->uuid)->first();
        if (isset($findResearch)) {
            $research = VwResearchUsageGroup::where(function ($query) use ($request) {
                if (isset($request->search)) {
                    return $query->where('kd_barang', 'like', '%'.$request->search.'%')->orWhere('nama_barang', 'like', '%'.$request->search.'%');
                } else {
                    return $query;
                }
            })->where('id_penelitian', $findResearch->id)->whereIn('id_jenis_barang', [1])->get();
        }
        
        return response()->json([
            'status' => 200,
            'data' => $research,
            'info' => 'Berhasil get data alat penggunaan penelitian'
        ], 200);
    }

    public function extend(Request $request)
    {

        $requestData = $request->all();
        $rules = [
            'uuid_penelitian' => 'required',
            'tgl_mulai' => 'required',
            'tgl_selesai' => 'required',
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

            // $response = Http::withHeaders([
            //     'Authorization' => $request->header('Authorization')
            // ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
            // $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();
            $research = Research::with(['lab','user'])->where('uuid', $requestData['uuid_penelitian'])->first();

            // Hitung pemakaian awal dan seluruh Extend yang sudah tercatat.
            // Pembulatan dilakukan setelah seluruh hari dijumlahkan, agar sisa hari
            // dari pemakaian sebelumnya dapat dipakai oleh Extend berikutnya.
            $researchUsage = ResearchUsage::where('id_penelitian', $research->id)
                ->where('id_jenis_barang', 4)
                ->get();

            $totalDaysSpent = 0;
            $totalMonthRecorded = 0;
            foreach ($researchUsage as $key => $value) {
                $totalMonthRecorded += $value['jlh_penggunaan']; // 2

                $prevFrom = \Carbon\Carbon::parse($value['tgl_penggunaan'])->startOfDay();
                $explodeNameUsage = explode('-', $value['nama_barang']);
                $dateString = trim(end($explodeNameUsage));
                $prevTo = \Carbon\Carbon::parseFromLocale($dateString, 'id')->startOfDay();

                // Kedua tanggal termasuk dalam masa pemakaian.
                $totalDaysSpent += $prevFrom->diffInDays($prevTo) + 1;
            }

            $from = \Carbon\Carbon::parse($requestData['tgl_mulai'])->startOfDay();
            $to = \Carbon\Carbon::parse($requestData['tgl_selesai'])->startOfDay();
            $totalDaysUsage = $totalDaysSpent + $from->diffInDays($to) + 1;
            $totalMonthUsage = (int) ceil($totalDaysUsage / 31);
            $countMonthUsage = max(0, $totalMonthUsage - $totalMonthRecorded);

            $researchData = Research::with(['lab','user'])->where('uuid', $requestData['uuid_penelitian'])->first();
            $isUII = false;
            if (($researchData->user['kd_program_studi'] == '613' || $researchData->user['kd_program_studi'] == '615' || $researchData->user['kd_program_studi'] == '616' || $researchData->user['kd_program_studi'] == '924' || $researchData->user['kd_program_studi'] == '939') || $researchData->user['kd_status'] == '5') {
                $isUII = true;
            }

            $historyReserachUsagePost = [];
            $historyResearchUuid = Str::uuid()->toString();
            $historyReserachUsagePost['uuid'] = $historyResearchUuid;
            $historyReserachUsagePost['id_penelitian'] = $research->id;
            $historyReserachUsagePost['id_status_pengajuan'] = 11;
            $historyReserachUsagePost['flag_sudah_generate_invoice'] = 1;
            ResearchUsageHistory::insert($historyReserachUsagePost);

            $findResearchUsageHistory = ResearchUsageHistory::where('uuid', $historyResearchUuid)->first();

            if ($countMonthUsage != 0) {
                $depositLeft = $research->sisa_deposit ? $research->sisa_deposit : 0;
                $mustPay = ($isUII ? $research->lab['tarif_internal'] : $research->lab['tarif_eksternal']) * $countMonthUsage;
                $discount = 0;
                if ($research->sisa_deposit) {
                    if ($research->sisa_deposit > $mustPay) {
                        $depositLeft = $research->sisa_deposit - $mustPay;
                        $mustPay = 0;
                        $discount = $mustPay;
                    } else {
                        $mustPay = $mustPay - $research->sisa_deposit;
                        $depositLeft = 0;
                        $discount = $research->sisa_deposit;
                    }
                    Research::where('uuid', $requestData['uuid_penelitian'])->update(['sisa_deposit' => $depositLeft]);
                }

                $invoicePost = [];
                $invoicePost['id_penelitian'] = $research->id;
                $invoicePost['kd_jenis_tagihan'] = '03';
                $invoicePost['besar_invoice'] = ($isUII ? $research->lab['tarif_internal'] : $research->lab['tarif_eksternal']) * $countMonthUsage;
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
                    $invoiceDetailPost['harga_satuan'] = ($isUII ? $research->lab['tarif_internal'] : $research->lab['tarif_eksternal']);
                    $invoiceDetailPost['harga_total'] = ($isUII ? $research->lab['tarif_internal'] : $research->lab['tarif_eksternal']) * $countMonthUsage;
                    InvoiceDetail::insert($invoiceDetailPost);
                } else {
                    $invoiceDetailPost = [];
                    $invoiceDetailPost['satuan'] = $countMonthUsage;
                    $invoiceDetailPost['harga_satuan'] = ($isUII ? $research->lab['tarif_internal'] : $research->lab['tarif_eksternal']);
                    $invoiceDetailPost['harga_total'] = ($isUII ? $research->lab['tarif_internal'] : $research->lab['tarif_eksternal']) * $countMonthUsage;
                    InvoiceDetail::where('uuid', $checkHasInvoiceDetail->uuid)->update($invoiceDetailPost);
                }
            }
            
            $laboratoryData = Laboratory::where('id', $research->id_laboratorium)->first();

            $researchUsagePost['id_penelitian'] = $research->id;
            $researchUsagePost['id_jenis_barang'] = 4;
            $researchUsagePost['kd_barang'] = $laboratoryData->kd_laboratorium;
            $researchUsagePost['nama_barang'] = 'Extend ' . $laboratoryData->nama_laboratorium . ' ' . $from->locale('id')->isoFormat('DD MMMM YYYY') . ' - ' . $to->locale('id')->isoFormat('DD MMMM YYYY');
            $researchUsagePost['tgl_penggunaan'] = $from;
            $researchUsagePost['jlh_penggunaan'] = $countMonthUsage;
            $researchUsagePost['satuan'] = 'bulan';
            $researchUsagePost['harga_satuan'] = $countMonthUsage == 0 ? 0 : $invoiceDetailPost['harga_satuan'];
            $researchUsagePost['harga_total'] = $countMonthUsage == 0 ? 0 : $invoiceDetailPost['harga_total'];
            $researchUsagePost['id_riwayat_penggunaan'] = $findResearchUsageHistory->id;
            $researchUsagePost['id_laboratorium'] = $research->id_laboratorium;

            ResearchUsage::insert($researchUsagePost);

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data extend sewa lab berhasil disimpan'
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
