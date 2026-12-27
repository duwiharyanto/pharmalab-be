<?php

namespace App\Http\Controllers;

use App\Models\Laboratory;
use App\Models\Research;
use App\Models\SubmissionLabFree;
use App\Models\SubmissionLabFreeDetail;
use App\Models\User;
use App\Utils\FuncValidation;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SubmissionLabFreeController extends Controller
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

    /**
     * Generate nomor surat bebas lab
     * Format: [Urut]/LabFar/[BulanRomawi]/[Tahun 2 digit], contoh: 3/LabFar/VII/26
     * Nomor urut increment dari nomor surat yang sudah ada pada bulan & tahun berjalan
     */
    private function generateNomorSurat()
    {
        $now = Carbon::now();
        $bulanRomawi = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'][$now->month - 1];
        $tahun = $now->format('y');

        //? Ambil nomor urut terbesar yang sudah ada pada bulan & tahun berjalan
        $lastUrut = SubmissionLabFree::whereNotNull('no_surat')
            ->where('no_surat', 'like', '%/LabFar/'.$bulanRomawi.'/'.$tahun)
            ->get()
            ->map(function ($item) {
                return (int) explode('/', $item->no_surat)[0];
            })
            ->max();

        //? Ambil nomor urut terbesar dari semua data (tidak reset per bulan/tahun)
        // $lastUrut = SubmissionLabFree::whereNotNull('no_surat')
        //     ->get()
        //     ->map(function ($item) {
        //         return (int) explode('/', $item->no_surat)[0];
        //     })
        //     ->max();

        $urut = ($lastUrut ?? 0) + 1;

        return $urut.'/LabFar/'.$bulanRomawi.'/'.$tahun;
    }

    public function index(Request $request)
    {
        $response = Http::withHeaders([
            'Authorization' => $request->header('Authorization')
        ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
        $user = null;
        //? Jika flag_officer tidak ada atau tidak sama dengan 1, maka user akan diambil dari google_id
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
        if (isset($request->id_status_bebas_lab) && $request->id_status_bebas_lab != 'all') {
            $where[] = ['id_status_bebas_lab', $request->id_status_bebas_lab];
        }
        $submission = SubmissionLabFree::with(['user','status_submission','history_submission' => ['status_submission_lab_free'],'detail' => ['user', 'laboratory']])
        ->whereHas('detail', function($q) use ($request) {
            if (isset($request->kd_status_verif) && $request->kd_status_verif != 'all') {
                $q->where('flag_verif', $request->kd_status_verif);
            }
            $q->whereHas('laboratory', function($r) use ($request) {
                if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
                    $r->where('id', $request->id_laboratorium);
                }
            });
        })->whereHas('user', function ($s) use ($request) {
            if (isset($request->search)) {
                $s->where(function ($query) use ($request) {
                    $query->where('nama', 'like', '%'.$request->search.'%');
                    $query->orWhere('no_induk', 'like', '%'.$request->search.'%');
                });
            }
        })
        ->where($where)->where('flag_aktif', 1)->orderBy('created_at', 'desc')->get();
        foreach ($submission as $key => $value) {
            foreach ($value['detail'] as $key1 => $value1) {
                $value1['user_request'] = $value['user'];
            }
        }
        return response()->json([
            'status' => 200,
            'data' => $submission,
            'info' => 'Berhasil get data status bebas lab'
        ], 200);
    }

    public function show(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'id_laboratorium' => 'required',
            'search' => ''
        ];

        $error = $this->validation($request->all(), $rules);

        if($error != null) {
            return response()->json([
                'status' => 400,
                'info' => $error,
            ], 400);
        }

        try {
            $where = [];
            if (isset($request->search)) {
                $where[] = ['nama_laboratorium', 'like', '%'.$request->search.'%'];
            }
            $submissionLabFree = SubmissionLabFree::with(['user'])->where('uuid', $request->uuid)->first();
            if (isset($submissionLabFree)) {
                $submissionDetail = SubmissionLabFreeDetail::with(['laboratory'])->where('id_pengajuan_bebas_lab', $submissionLabFree->id)
                ->whereHas('laboratory', function($r) use ($request,$where) {
                    if (isset($request->search)) {
                        $r->where($where);
                    }
                })->get();
                foreach ($submissionDetail as $key => $value) {
                    $countResearch = Research::where('id_user', $submissionLabFree->id_user)->where('id_laboratorium', $value->id_laboratorium)->where('flag_aktif', 1)->count();
                    $value['jlh_penelitian'] = $countResearch;
                    $value['user'] = $submissionLabFree->user;
                }
                if (isset($submissionDetail)) {
                    return response()->json([
                        'status' => 200,
                        'data' => $submissionDetail,
                        'info' => 'Berhasil get data status bebas lab'
                    ], 200);
                } else {
                    return response()->json([
                        'status' => 500,
                        'info' => 'Pengajuan bebas lab detail tidak ditemukan'
                    ],500);
                }
            } else {
                return response()->json([
                    'status' => 500,
                    'info' => 'Pengajuan bebas lab tidak ditemukan'
                ],500);
            }

        }catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function create(Request $request)
    {
        try {
            DB::beginTransaction();

            $response = Http::withHeaders([
                'Authorization' => $request->header('Authorization')
            ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
            $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();

            $findSubmissionLabFree = SubmissionLabFree::where('id_user', $user->id)
            ->where('id_status_bebas_lab', '<>', 5)
            ->where('flag_aktif', 1)
            ->first();

            if (!$findSubmissionLabFree) {
                $findNotDoneResearch = Research::where('id_user', $user->id)
                ->where(function ($query1) {
                    return $query1->orWhere(function ($query) {
                        return $query->where('id_jenis_penelitian', '1')->whereNotIn('id_status_pengajuan', [8,9]);
                    })->orWhere(function ($query) {
                        return $query->where('id_jenis_penelitian', '2')->whereNotIn('id_status_pengajuan', [3,9]);
                    });
                })->get();
                if ($findNotDoneResearch->count() > 0) {
                    return response()->json([
                        'status' => 500,
                        'info' => 'Terdapat penelitian yang belum selesai'
                    ],500);
                } else {
                    $labFreePost = [];
                    $labFreePost['id_user'] = $user->id;
                    $labFreePost['id_status_bebas_lab'] = 1;
                    $labFreeInsertId = DB::table('pengajuan_bebas_lab')->insertGetId($labFreePost);

                    $laboratory = Laboratory::select('id')->where('flag_aktif', 1)->whereNotIn('kd_laboratorium', ['LN'])->get();
                    foreach ($laboratory as $key => $value) {
                        if ($value->id) {
                            $labFreeDetailPost = [
                                'id_pengajuan_bebas_lab' => $labFreeInsertId,
                                'id_laboratorium' => $value->id,
                                'flag_verif' => 0,
                            ];
                            SubmissionLabFreeDetail::insert($labFreeDetailPost);
                        }
                    }

                    // $laboratory = Research::select('id_laboratorium')->where('id_user', $user->id)->whereNotIn('id_status_pengajuan', [8,9])->groupBy(['id_user','id_laboratorium'])->get();
                    // foreach ($laboratory as $key => $value) {
                    //     if ($value->id_laboratorium) {
                    //         $labFreeDetailPost = [
                    //             'id_pengajuan_bebas_lab' => $labFreeInsertId,
                    //             'id_laboratorium' => $value->id_laboratorium,
                    //             'flag_verif' => 0,
                    //         ];
                    //         SubmissionLabFreeDetail::insert($labFreeDetailPost);
                    //     }
                    // }
                }
            } else {
                return response()->json([
                    'status' => 500,
                    'info' => 'Terdapat pengajuan bebas lab yang belum selesai'
                ],500);
            }

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data pengajuan bebas lab berhasil disimpan'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function labHistory(Request $request)
    {
        $where = [];
        if (isset($request->search)) {
            $where[] = ['nama_laboratorium', 'like', '%'.$request->search.'%'];
        }
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id', $request->id_laboratorium];
        }
        $laboratory = Laboratory::where('flag_aktif', 1)->where($where)->get();
        $returnData = [];
        foreach ($laboratory as $key => $value) {
            $findResearchLab = Research::where('id_user', $request->id_user)->where('id_laboratorium', $value->id)->where('flag_aktif', 1)->get();
            $returnData[] = [
                'id_laboratorium' => $value->id,
                'laboratorium' => $value->nama_laboratorium,
                'jlh_penelitian' => $findResearchLab->count()
            ];
        }
        return response()->json([
            'status' => 200,
            'data' => $returnData,
            'info' => 'Berhasil get data pengajuan bebas lab'
        ], 200);
    }

    public function verificationList(Request $request)
    {
        $where = [];
        if (isset($request->uuid)) {
            $where[] = ['uuid', $request->uuid];
        }
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id_laboratorium', $request->id_laboratorium];
        }
        $verif = SubmissionLabFreeDetail::with(['submission' => ['status_submission', 'history_submission'], 'laboratory'])
        ->whereHas('laboratory', function($q) use ($request) {
            if (isset($request->search)) {
                $q->where('nama_laboratorium', 'like', '%'.$request->search.'%');
            }
        })
        ->whereHas('submission', function($q) use ($request) {
            if (isset($request->id_status_bebas_lab)) {
                $q->where('id_status_bebas_lab', $request->id_status_bebas_lab);
            }
        })
        ->where($where)->get();
        return response()->json([
            'status' => 200,
            'data' => $verif,
            'info' => 'Berhasil get data pengajuan bebas lab'
        ], 200);
    }

    public function verification(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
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

            if (strtolower($requestData['role']) == 'laboran') {
                // uuid = uuid_pengajuan_bebas_lab_detail
                $verification['id_user_verifikator'] = $user->id;
                $verification['tgl_verif'] = Carbon::now();
                $verification['flag_verif'] = $requestData['flag_persetujuan'];
                $verification['catatan'] = $requestData['catatan'];
                $verification['user_updated'] = $user->id;
                SubmissionLabFreeDetail::where('uuid', $requestData['uuid'])->update($verification);
    
                $latestUpdateLabFree = SubmissionLabFreeDetail::where('uuid', $requestData['uuid'])->first();
                if ($requestData['flag_persetujuan'] == 1) {
                    if ($latestUpdateLabFree) {
                        $allDetail = SubmissionLabFreeDetail::where('id_pengajuan_bebas_lab', $latestUpdateLabFree->id_pengajuan_bebas_lab)->get();
                        $hasUnverifed = false;
                        foreach ($allDetail as $key => $value) {
                            if ($value->flag_verif != 1) {
                                $hasUnverifed = true;
                            }
                        }
        
                        if (!$hasUnverifed) {
                            $submissionLabFreeUpdate = [
                                'id_status_bebas_lab' => 2,
                            ];
                            SubmissionLabFree::where('id', $latestUpdateLabFree->id_pengajuan_bebas_lab)->update($submissionLabFreeUpdate);
                        }
                    }
                } else {
                    $submissionLabFreeUpdate = [
                        'id_status_bebas_lab' => 4
                    ];
                    SubmissionLabFree::where('id', $latestUpdateLabFree->id_pengajuan_bebas_lab)->update($submissionLabFreeUpdate);
                }
            } else if (strtolower($requestData['role']) == 'petugas pembayaran') {
                // uuid = uuid_pengajuan_bebas_lab
                $verification['id_status_bebas_lab'] = $requestData['flag_persetujuan'] == 1 ? 3 : 4;
                $verification['catatan'] = $requestData['catatan'];
                $verification['user_updated'] = $user->id;
                SubmissionLabFree::where('uuid', $requestData['uuid'])->update($verification);
            }
            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data pengajuan bebas lab berhasil diverif'
            ], 201);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function checkCanSubmission(Request $request)
    {
        $response = Http::withHeaders([
            'Authorization' => $request->header('Authorization')
        ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
        $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();

        $findNotDoneResearch = Research::where('id_user', $user->id)
        ->where(function ($query1) {
            return $query1->orWhere(function ($query) {
                return $query->where('id_jenis_penelitian', '1')->whereNotIn('id_status_pengajuan', [8,9]);
            })->orWhere(function ($query) {
                return $query->where('id_jenis_penelitian', '2')->whereNotIn('id_status_pengajuan', [3,9]);
            });
        })->get();
        if ($findNotDoneResearch->count() > 0) {
            $data['flag_dapat_mengajukan'] = false;
        } else {
            $data['flag_dapat_mengajukan'] = true;
        }
        return response()->json([
            'status' => 200,
            'data' => $data,
            'info' => 'Berhasil get data check dapat mengajukan'
        ], 200);
    }
    //? Fungsi aproval pengajuan bebas lab oleh petugas pembayaran sebagai laboran
    public function verificationAsLaboran(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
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

            //? aproval pengajuan bebas lab oleh petugas pembayaran sebagai laboran
            if (strtolower($requestData['role']) == 'petugas pembayaran'){
                $verification['id_user_verifikator'] = $user->id;
                $verification['tgl_verif'] = Carbon::now();
                $verification['flag_verif'] = $requestData['flag_persetujuan'];
                $verification['catatan'] = $requestData['catatan'];
                $verification['user_updated'] = $user->id;
                SubmissionLabFreeDetail::where('uuid', $requestData['uuid'])->update($verification);

                $latestUpdateLabFree = SubmissionLabFreeDetail::where('uuid', $requestData['uuid'])->first();
                if ($requestData['flag_persetujuan'] == 1) {
                    //? Jika semua detail pengajuan bebas lab sudah diverifikasi, maka status pengajuan bebas lab akan berubah menjadi 2 (disetujui)
                    if ($latestUpdateLabFree) {
                        //? Cek apakah semua detail pengajuan bebas lab sudah diverifikasi
                        $allDetail = SubmissionLabFreeDetail::where('id_pengajuan_bebas_lab', $latestUpdateLabFree->id_pengajuan_bebas_lab)->get();
                        $hasUnverifed = false;
                        //? Cek apakah ada detail pengajuan bebas lab yang belum diverifikasi
                        foreach ($allDetail as $key => $value) {
                            if ($value->flag_verif != 1) {
                                $hasUnverifed = true;
                            }
                        }
                        //? Jika semua detail pengajuan bebas lab sudah diverifikasi, maka status pengajuan bebas lab akan berubah menjadi 2 (disetujui)
                        if (!$hasUnverifed) {
                            //? Generate nomor surat sebelum update pengajuan bebas lab
                            $submissionLabFreeUpdate = [
                                'id_status_bebas_lab' => 2,
                                'no_surat' => $this->generateNomorSurat()
                            ];
                            SubmissionLabFree::where('id', $latestUpdateLabFree->id_pengajuan_bebas_lab)->update($submissionLabFreeUpdate);
                        }
                    }
                } else {
                    $submissionLabFreeUpdate = [
                        'id_status_bebas_lab' => 4
                    ];
                    SubmissionLabFree::where('id', $latestUpdateLabFree->id_pengajuan_bebas_lab)->update($submissionLabFreeUpdate);
                }
            }
            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data pengajuan bebas lab berhasil diverif'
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
