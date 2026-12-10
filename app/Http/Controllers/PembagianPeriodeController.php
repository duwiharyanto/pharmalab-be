<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Utils\FuncValidation;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PembagianPeriodeController extends Controller
{
    use FuncValidation;

    public function detail(Request $request)
    {
        $error = $this->validation($request->all(), [
            'uuid' => 'required|string',
        ]);
        if ($error) {
            return response()->json(['status' => 400, 'info' => $error], 400);
        }

        $periode = DB::table('pembagian_periode')
            ->where('uuid', $request->uuid)
            ->where('flag_aktif', 1)
            ->first();

        if (!$periode) {
            return response()->json(['status' => 404, 'info' => 'Periode pembagian tidak ditemukan'], 404);
        }

        $instrument = DB::table('pembagian_instrumen')
            ->where('id_periode_pembagian', $periode->id)
            ->where('flag_aktif', 1)
            ->orderBy('id', 'desc')
            ->first();
        $sewaLab = DB::table('pembagian_sewa_lab')
            ->where('id_periode_pembagian', $periode->id)
            ->where('flag_aktif', 1)
            ->orderBy('id', 'desc')
            ->first();

        $khusus = $instrument
            ? DB::table('pembagian_instrumen_khusus')
                ->leftJoin('instrumen', 'instrumen.id', '=', 'pembagian_instrumen_khusus.id_instrumen')
                ->where('pembagian_instrumen_khusus.id_pembagian_instrumen', $instrument->id)
                ->where('pembagian_instrumen_khusus.flag_aktif', 1)
                ->select(
                    'pembagian_instrumen_khusus.id',
                    'pembagian_instrumen_khusus.uuid',
                    'pembagian_instrumen_khusus.id_instrumen',
                    'instrumen.id_laboratorium',
                    'pembagian_instrumen_khusus.persentase_pembagian'
                )
                ->get()
            : collect();

        $penerima = DB::table('penerima_pembagian_fee_periode')
            ->leftJoin('laboratorium', 'laboratorium.id', '=', 'penerima_pembagian_fee_periode.id_laboratorium')
            ->leftJoin('role', 'role.id', '=', 'penerima_pembagian_fee_periode.id_role')
            ->leftJoin('status_pembayaran', 'status_pembayaran.id', '=', 'penerima_pembagian_fee_periode.id_status_pembayaran')
            ->leftJoin('user', 'user.id', '=', 'penerima_pembagian_fee_periode.id_user')
            ->where('penerima_pembagian_fee_periode.id_pembagian_periode', $periode->id)
            ->where('penerima_pembagian_fee_periode.flag_aktif', 1)
            ->select(
                'penerima_pembagian_fee_periode.*',
                'laboratorium.nama_laboratorium',
                'role.nama_role',
                'status_pembayaran.id as status_pembayaran_id',
                'status_pembayaran.status_pembayaran as status_pembayaran',
                'user.nama',
                'user.no_induk'
            )
            ->selectRaw('(
                SELECT COUNT(*)
                FROM penelitian
                INNER JOIN status_pengajuan_penelitian
                    ON status_pengajuan_penelitian.id = penelitian.id_status_pengajuan
                WHERE penelitian.id_laboratorium = penerima_pembagian_fee_periode.id_laboratorium
                  AND status_pengajuan_penelitian.kd_status_pengajuan NOT IN (8, 9)
            ) as jlh_masih_berlangsung')
            ->orderBy('laboratorium.nama_laboratorium')
            ->orderBy('role.nama_role')
            ->get();

        $periode->periode_pembayaran = $periode->nama_periode.' ('
            .Carbon::parse($periode->tgl_mulai_periode)->locale('id')->isoFormat('D MMMM YYYY').' - '
            .Carbon::parse($periode->tgl_selesai_periode)->locale('id')->isoFormat('D MMMM YYYY').')';

        return response()->json([
            'status' => 200,
            'data' => [
                'periode' => $periode,
                'pembagian_instrumen' => $instrument,
                'khusus' => $khusus,
                'pembagian_sewa_lab' => $sewaLab,
                'penerima' => $penerima,
            ],
            'info' => 'Berhasil get detail pembagian periode',
        ], 200);
    }

    public function markTransferred(Request $request)
    {
        $error = $this->validation($request->all(), [
            'uuid_penerima' => 'required|array|min:1',
            'uuid_penerima.*' => 'required|string',
        ]);
        if ($error) {
            return response()->json(['status' => 400, 'info' => $error], 400);
        }

        $uuids = array_values(array_unique($request->input('uuid_penerima')));
        DB::beginTransaction();

        try {
            $recipients = DB::table('penerima_pembagian_fee_periode')
                ->whereIn('uuid', $uuids)
                ->where('flag_aktif', 1)
                ->get(['id', 'uuid']);

            if ($recipients->count() !== count($uuids)) {
                DB::rollBack();
                return response()->json([
                    'status' => 404,
                    'info' => 'Satu atau lebih penerima pembagian fee tidak ditemukan',
                ], 404);
            }

            DB::table('penerima_pembagian_fee_periode')
                ->whereIn('uuid', $uuids)
                ->update(['id_status_pembayaran' => 3]);

            DB::commit();

            return response()->json([
                'status' => 200,
                'data' => [
                    'uuid_penerima' => $uuids,
                    'id_status_pembayaran' => 3,
                ],
                'info' => 'Status transfer penerima pembagian fee berhasil diperbarui',
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 500, 'info' => $e->getMessage()], 500);
        }
    }

    public function index(Request $request)
    {
        $query = DB::table('pembagian_periode')
            ->where('flag_aktif', 1)
            ->select(
                'id',
                'uuid',
                'nama_periode',
                'tgl_mulai_periode',
                'tgl_selesai_periode',
                DB::raw('(SELECT pi.uuid FROM pembagian_instrumen pi WHERE pi.id_periode_pembagian = pembagian_periode.id AND pi.flag_aktif = 1 ORDER BY pi.id DESC LIMIT 1) as uuid_pembagian_instrumen'),
                DB::raw('(SELECT pi.persentase_pembagian FROM pembagian_instrumen pi WHERE pi.id_periode_pembagian = pembagian_periode.id AND pi.flag_aktif = 1 ORDER BY pi.id DESC LIMIT 1) as persentase_pembagian_instrumen'),
                DB::raw('(SELECT COUNT(*) FROM pembagian_instrumen_khusus pik WHERE pik.flag_aktif = 1 AND pik.id_pembagian_instrumen = (SELECT pi.id FROM pembagian_instrumen pi WHERE pi.id_periode_pembagian = pembagian_periode.id AND pi.flag_aktif = 1 ORDER BY pi.id DESC LIMIT 1)) as jumlah_instrumen_khusus'),
                DB::raw('(SELECT psl.uuid FROM pembagian_sewa_lab psl WHERE psl.id_periode_pembagian = pembagian_periode.id AND psl.flag_aktif = 1 ORDER BY psl.id DESC LIMIT 1) as uuid_pembagian_sewa_lab'),
                DB::raw('(SELECT psl.jenis_pembagian FROM pembagian_sewa_lab psl WHERE psl.id_periode_pembagian = pembagian_periode.id AND psl.flag_aktif = 1 ORDER BY psl.id DESC LIMIT 1) as jenis_pembagian_sewa_lab'),
                DB::raw('(SELECT psl.persentase_pembagian_total FROM pembagian_sewa_lab psl WHERE psl.id_periode_pembagian = pembagian_periode.id AND psl.flag_aktif = 1 ORDER BY psl.id DESC LIMIT 1) as persentase_pembagian_total'),
                DB::raw('(SELECT psl.persentase_pembagian_laboran FROM pembagian_sewa_lab psl WHERE psl.id_periode_pembagian = pembagian_periode.id AND psl.flag_aktif = 1 ORDER BY psl.id DESC LIMIT 1) as persentase_pembagian_laboran'),
                DB::raw('(SELECT psl.persentase_pembagian_kalab FROM pembagian_sewa_lab psl WHERE psl.id_periode_pembagian = pembagian_periode.id AND psl.flag_aktif = 1 ORDER BY psl.id DESC LIMIT 1) as persentase_pembagian_kalab')
            );

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('nama_periode', 'like', '%'.$search.'%');
        }
        if ($request->filled('uuid')) {
            $query->where('uuid', $request->uuid);
        }

        $data = $query->orderBy('tgl_mulai_periode', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        foreach ($data as $periode) {
            $mulai = Carbon::parse($periode->tgl_mulai_periode)->locale('id')->isoFormat('D MMMM');
            $selesai = Carbon::parse($periode->tgl_selesai_periode)->locale('id')->isoFormat('D MMMM');
            $periode->periode_pembayaran = $periode->nama_periode.' ('.$mulai.' - '.$selesai.')';
            $periode->persentase_pembagian_sewa_lab = $periode->jenis_pembagian_sewa_lab === 'rata'
                ? $periode->persentase_pembagian_total.'%'
                : ($periode->jenis_pembagian_sewa_lab === 'masing'
                    ? $periode->persentase_pembagian_laboran.'% laboran, '.$periode->persentase_pembagian_kalab.'% kalab'
                    : null);
            $periode->keterangan_pembagian_sewa_lab = $periode->jenis_pembagian_sewa_lab === 'rata'
                ? 'Persentase dibagi rata antara laboran dan kepala laboratorium.'
                : ($periode->jenis_pembagian_sewa_lab === 'masing'
                    ? 'Persentase laboran dan kepala laboratorium ditentukan secara terpisah.'
                    : null);

            $instrument = DB::table('pembagian_instrumen')
                ->where('uuid', $periode->uuid_pembagian_instrumen)
                ->first();
            $periode->khusus = $instrument
                ? DB::table('pembagian_instrumen_khusus')
                    ->leftJoin('instrumen', 'instrumen.id', '=', 'pembagian_instrumen_khusus.id_instrumen')
                    ->where('pembagian_instrumen_khusus.id_pembagian_instrumen', $instrument->id)
                    ->where('pembagian_instrumen_khusus.flag_aktif', 1)
                    ->select(
                        'pembagian_instrumen_khusus.id',
                        'pembagian_instrumen_khusus.uuid',
                        'pembagian_instrumen_khusus.id_pembagian_instrumen',
                        'pembagian_instrumen_khusus.id_instrumen',
                        'instrumen.id_laboratorium',
                        'pembagian_instrumen_khusus.persentase_pembagian'
                    )
                    ->get()
                : [];
        }

        return response()->json([
            'status' => 200,
            'data' => $data,
            'info' => 'Berhasil get data periode pembagian',
        ], 200);
    }

    public function save(Request $request)
    {
        $rules = [
            'uuid' => 'sometimes|required|string',
            'nama_periode' => 'required|string|max:255',
            'tgl_mulai_periode' => 'required|date',
            'tgl_selesai_periode' => 'required|date',
            'pembagian_instrumen.persentase_pembagian' => 'required|integer|min:0|max:100',
            'pembagian_instrumen.khusus' => 'sometimes|nullable|array',
            'pembagian_instrumen.khusus.*.id_instrumen' => 'required|integer',
            'pembagian_instrumen.khusus.*.persentase_pembagian' => 'required|integer|min:0|max:100',
            'pembagian_sewa_lab.jenis_pembagian' => 'required|string|in:rata,masing',
            'pembagian_sewa_lab.persentase_pembagian_total' => 'required_if:pembagian_sewa_lab.jenis_pembagian,rata|prohibited_unless:pembagian_sewa_lab.jenis_pembagian,rata|integer|min:0|max:100',
            'pembagian_sewa_lab.persentase_pembagian_laboran' => 'required_if:pembagian_sewa_lab.jenis_pembagian,masing|prohibited_unless:pembagian_sewa_lab.jenis_pembagian,masing|integer|min:0|max:100',
            'pembagian_sewa_lab.persentase_pembagian_kalab' => 'required_if:pembagian_sewa_lab.jenis_pembagian,masing|prohibited_unless:pembagian_sewa_lab.jenis_pembagian,masing|integer|min:0|max:100',
        ];

        $error = $this->validation($request->all(), $rules);
        if ($error) {
            return response()->json(['status' => 400, 'info' => $error], 400);
        }

        $response = Http::withHeaders([
            'Authorization' => $request->header('Authorization'),
        ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
        $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();

        $now = Carbon::now();
        DB::beginTransaction();

        try {
            $periodUuid = $request->input('uuid');
            if ($periodUuid) {
                $periodQuery = DB::table('pembagian_periode')->where('uuid', $periodUuid);
                $period = $periodQuery->first();
                if (!$period) {
                    DB::rollBack();
                    return response()->json(['status' => 404, 'info' => 'Periode pembagian tidak ditemukan'], 404);
                }
                $periodId = $period->id;
                $periodQuery->update([
                    'nama_periode' => $request->nama_periode,
                    'tgl_mulai_periode' => $request->tgl_mulai_periode,
                    'tgl_selesai_periode' => $request->tgl_selesai_periode,
                    'updated_at' => $now,
                    'user_updated' => $user ? $user->nama : null,
                ]);
            } else {
                $periodUuid = Str::uuid()->toString();
                $periodId = DB::table('pembagian_periode')->insertGetId([
                    'nama_periode' => $request->nama_periode,
                    'tgl_mulai_periode' => $request->tgl_mulai_periode,
                    'tgl_selesai_periode' => $request->tgl_selesai_periode,
                    'created_at' => $now,
                    'user_created' => $user ? $user->nama : null,
                    'uuid' => $periodUuid,
                ]);

                // Snapshot all active fee recipients when a new period is created.
                // Keep nullable values exactly as configured on the base recipients.
                $rentalActivityCounts = DB::table('penelitian_penggunaan')
                    ->join('penelitian', 'penelitian.id', '=', 'penelitian_penggunaan.id_penelitian')
                    ->join('riwayat_pengajuan', 'riwayat_pengajuan.id_penelitian', '=', 'penelitian.id')
                    ->where('penelitian.id_status_pengajuan', 8)
                    ->where('riwayat_pengajuan.id_status_pengajuan', 8)
                    ->whereDate('riwayat_pengajuan.updated_at', '>=', $request->tgl_mulai_periode)
                    ->whereDate('riwayat_pengajuan.updated_at', '<=', $request->tgl_selesai_periode)
                    ->where('penelitian_penggunaan.id_jenis_barang', 4)
                    ->select('penelitian_penggunaan.id_laboratorium')
                    ->selectRaw('COUNT(DISTINCT penelitian.id) as jlh_kegiatan')
                    ->groupBy('penelitian_penggunaan.id_laboratorium')
                    ->pluck('jlh_kegiatan', 'id_laboratorium');

                $instrumentActivityCounts = DB::table('penelitian_penggunaan')
                    ->join('penelitian', 'penelitian.id', '=', 'penelitian_penggunaan.id_penelitian')
                    ->join('riwayat_pengajuan', 'riwayat_pengajuan.id_penelitian', '=', 'penelitian.id')
                    ->where('penelitian.id_status_pengajuan', 8)
                    ->where('riwayat_pengajuan.id_status_pengajuan', 8)
                    ->whereDate('riwayat_pengajuan.updated_at', '>=', $request->tgl_mulai_periode)
                    ->whereDate('riwayat_pengajuan.updated_at', '<=', $request->tgl_selesai_periode)
                    ->where('penelitian_penggunaan.id_jenis_barang', 3)
                    ->select('penelitian_penggunaan.id_laboratorium')
                    ->selectRaw('COUNT(DISTINCT penelitian.id) as jlh_kegiatan')
                    ->groupBy('penelitian_penggunaan.id_laboratorium')
                    ->pluck('jlh_kegiatan', 'id_laboratorium');

                $rentalTotals = DB::table('penelitian_penggunaan')
                    ->join('penelitian', 'penelitian.id', '=', 'penelitian_penggunaan.id_penelitian')
                    ->where('penelitian.id_status_pengajuan', 8)
                    ->where('penelitian_penggunaan.id_jenis_barang', 4)
                    ->whereExists(function ($query) use ($request) {
                        $query->select(DB::raw(1))
                            ->from('riwayat_pengajuan')
                            ->whereColumn('riwayat_pengajuan.id_penelitian', 'penelitian.id')
                            ->where('riwayat_pengajuan.id_status_pengajuan', 8)
                            ->whereDate('riwayat_pengajuan.updated_at', '>=', $request->tgl_mulai_periode)
                            ->whereDate('riwayat_pengajuan.updated_at', '<=', $request->tgl_selesai_periode);
                    })
                    ->select('penelitian_penggunaan.id_laboratorium')
                    ->selectRaw('SUM(penelitian_penggunaan.harga_total) as total_sewa_lab')
                    ->groupBy('penelitian_penggunaan.id_laboratorium')
                    ->pluck('total_sewa_lab', 'id_laboratorium');

                $instrumentTotals = DB::table('penelitian_penggunaan')
                    ->join('penelitian', 'penelitian.id', '=', 'penelitian_penggunaan.id_penelitian')
                    ->where('penelitian.id_status_pengajuan', 8)
                    ->where('penelitian_penggunaan.id_jenis_barang', 3)
                    ->whereExists(function ($query) use ($request) {
                        $query->select(DB::raw(1))
                            ->from('riwayat_pengajuan')
                            ->whereColumn('riwayat_pengajuan.id_penelitian', 'penelitian.id')
                            ->where('riwayat_pengajuan.id_status_pengajuan', 8)
                            ->whereDate('riwayat_pengajuan.updated_at', '>=', $request->tgl_mulai_periode)
                            ->whereDate('riwayat_pengajuan.updated_at', '<=', $request->tgl_selesai_periode);
                    })
                    ->select('penelitian_penggunaan.id_laboratorium')
                    ->selectRaw('SUM(penelitian_penggunaan.harga_total) as total_instrumen')
                    ->groupBy('penelitian_penggunaan.id_laboratorium')
                    ->pluck('total_instrumen', 'id_laboratorium');

                $recipients = DB::table('penerima_pembagian_fee')
                    ->where('flag_aktif', 1)
                    ->get();
                $roles = DB::table('role')->get()->keyBy('id');
                $sewaData = $request->input('pembagian_sewa_lab');
                $recipientRows = [];
                foreach ($recipients as $recipient) {
                    $recipientData = (array) $recipient;
                    unset($recipientData['id']);
                    $recipientData['id_pembagian_periode'] = $periodId;
                    $recipientData['jlh_kegiatan'] = $rentalActivityCounts->get($recipient->id_laboratorium, 0)
                        + $instrumentActivityCounts->get($recipient->id_laboratorium, 0);
                    $recipientData['pembagian_instrumen'] = $request->input('pembagian_instrumen.persentase_pembagian');
                    $recipientData['total_sewa_lab'] = $rentalTotals->get($recipient->id_laboratorium, 0);
                    $recipientData['total_instrumen'] = $instrumentTotals->get($recipient->id_laboratorium, 0);

                    if ($sewaData['jenis_pembagian'] === 'rata') {
                        $recipientData['pembagian_sewa_lab'] = $sewaData['persentase_pembagian_total'];
                    } else {
                        $role = $roles->get($recipient->id_role);
                        $roleName = strtolower(implode(' ', array_map('strval', (array) $role)));
                        $recipientData['pembagian_sewa_lab'] = strpos($roleName, 'laboran') !== false
                            ? $sewaData['persentase_pembagian_laboran']
                            : (strpos($roleName, 'kalab') !== false
                                ? $sewaData['persentase_pembagian_kalab']
                                : null);
                    }

                    $recipientData['uuid'] = Str::uuid()->toString();
                    $recipientData['created_at'] = $now;
                    $recipientData['updated_at'] = null;
                    $recipientData['user_created'] = $user ? $user->nama : null;
                    $recipientData['user_updated'] = null;

                    $recipientRows[] = $recipientData;
                }
            }

            $instrumentData = $request->input('pembagian_instrumen');
            $instrument = DB::table('pembagian_instrumen')
                ->where('id_periode_pembagian', $periodId)
                ->where('flag_aktif', 1)
                ->orderBy('id', 'desc')
                ->first();
            if ($instrument) {
                DB::table('pembagian_instrumen')->where('id', $instrument->id)->update([
                    'persentase_pembagian' => $instrumentData['persentase_pembagian'],
                    'updated_at' => $now,
                    'user_updated' => $user ? $user->nama : null,
                ]);
                $instrumentId = $instrument->id;
            } else {
                $instrumentId = DB::table('pembagian_instrumen')->insertGetId([
                    'id_periode_pembagian' => $periodId,
                    'persentase_pembagian' => $instrumentData['persentase_pembagian'],
                    'created_at' => $now,
                    'user_created' => $user ? $user->nama : null,
                    'uuid' => Str::uuid()->toString(),
                ]);
            }

            DB::table('pembagian_instrumen_khusus')->where('id_pembagian_instrumen', $instrumentId)->delete();
            foreach ($instrumentData['khusus'] ?? [] as $detail) {
                DB::table('pembagian_instrumen_khusus')->insert([
                    'id_pembagian_instrumen' => $instrumentId,
                    'id_instrumen' => $detail['id_instrumen'],
                    'persentase_pembagian' => $detail['persentase_pembagian'],
                    'created_at' => $now,
                    'user_created' => $user ? $user->nama : null,
                    'uuid' => Str::uuid()->toString(),
                ]);
            }

            $sewaData = $request->input('pembagian_sewa_lab');
            $sewaValues = [
                'jenis_pembagian' => $sewaData['jenis_pembagian'],
                'persentase_pembagian_total' => $sewaData['jenis_pembagian'] === 'rata'
                    ? $sewaData['persentase_pembagian_total']
                    : null,
                'persentase_pembagian_laboran' => $sewaData['jenis_pembagian'] === 'masing'
                    ? $sewaData['persentase_pembagian_laboran']
                    : null,
                'persentase_pembagian_kalab' => $sewaData['jenis_pembagian'] === 'masing'
                    ? $sewaData['persentase_pembagian_kalab']
                    : null,
            ];

            $sewa = DB::table('pembagian_sewa_lab')
                ->where('id_periode_pembagian', $periodId)
                ->where('flag_aktif', 1)
                ->orderBy('id', 'desc')
                ->first();
            if ($sewa) {
                DB::table('pembagian_sewa_lab')->where('id', $sewa->id)->update(array_merge($sewaValues, [
                    'updated_at' => $now,
                    'user_updated' => $user ? $user->nama : null,
                ]));
                $sewaId = $sewa->id;
            } else {
                $sewaId = DB::table('pembagian_sewa_lab')->insertGetId(array_merge($sewaValues, [
                    'id_periode_pembagian' => $periodId,
                    'created_at' => $now,
                    'user_created' => $user ? $user->nama : null,
                    'uuid' => Str::uuid()->toString(),
                ]));
            }

            if (isset($recipientRows)) {
                $instrumentServiceTotals = DB::table('penelitian_penggunaan as pp')
                    ->join('penelitian as p', 'p.id', '=', 'pp.id_penelitian')
                    ->join('instrumen as i', 'i.kd_instrumen', '=', 'pp.kd_barang')
                    ->join('pembagian_instrumen as pi', function ($join) use ($instrumentId) {
                        $join->where('pi.id', $instrumentId);
                    })
                    ->leftJoin('pembagian_instrumen_khusus as pik', function ($join) use ($instrumentId) {
                        $join->on('pik.id_instrumen', '=', 'i.id')
                            ->where('pik.id_pembagian_instrumen', '=', $instrumentId);
                    })
                    ->where('p.id_status_pengajuan', 8)
                    ->where('pp.id_jenis_barang', 3)
                    ->whereExists(function ($query) use ($request) {
                        $query->select(DB::raw(1))
                            ->from('riwayat_pengajuan')
                            ->whereColumn('riwayat_pengajuan.id_penelitian', 'p.id')
                            ->where('riwayat_pengajuan.id_status_pengajuan', 8)
                            ->whereDate('riwayat_pengajuan.updated_at', '>=', $request->tgl_mulai_periode)
                            ->whereDate('riwayat_pengajuan.updated_at', '<=', $request->tgl_selesai_periode);
                    })
                    ->select('pp.id_laboratorium')
                    ->selectRaw('SUM(pp.harga_total * (COALESCE(pik.persentase_pembagian, pi.persentase_pembagian) / 100.0)) as total_jasa_instrumen')
                    ->groupBy('pp.id_laboratorium')
                    ->pluck('total_jasa_instrumen', 'id_laboratorium');

                foreach ($recipientRows as $recipientData) {
                    $instrumentServiceTotal = $instrumentServiceTotals->get($recipientData['id_laboratorium'], 0);
                    $rentalServiceTotal = (float) $recipientData['total_sewa_lab']
                        * (float) $recipientData['pembagian_sewa_lab'] / 100;
                    $recipientData['total_jasa'] = $rentalServiceTotal + (float) $instrumentServiceTotal;

                    DB::table('penerima_pembagian_fee_periode')->insert($recipientData);
                }
            }

            DB::commit();
            $isUpdate = !empty($request->input('uuid'));

            return response()->json([
                'status' => $isUpdate ? 200 : 201,
                'data' => [
                    'periode' => DB::table('pembagian_periode')->where('id', $periodId)->first(),
                    'pembagian_instrumen' => DB::table('pembagian_instrumen')->where('id', $instrumentId)->first(),
                    'khusus' => DB::table('pembagian_instrumen_khusus')
                        ->where('id_pembagian_instrumen', $instrumentId)->get(),
                    'pembagian_sewa_lab' => DB::table('pembagian_sewa_lab')->where('id', $sewaId)->first(),
                ],
                'info' => $isUpdate
                    ? 'Data pembagian fee lab berhasil diupdate'
                    : 'Data pembagian fee lab berhasil disimpan',
            ], $isUpdate ? 200 : 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 500, 'info' => $e->getMessage()], 500);
        }
    }
}
