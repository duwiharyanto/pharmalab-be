<?php

namespace App\Http\Controllers;

use App\Models\Research;
use App\Models\ResearchUsage;
use Illuminate\Http\Request;

class ResearchRecapController extends Controller
{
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
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->id_status_pengajuan) && $request->id_status_pengajuan != 'all') {
            $where[] = ['id_status_pengajuan', $request->id_status_pengajuan];
        }
        if (isset($request->tgl_penggunaan_awal) && $request->tgl_penggunaan_awal != 'all') {
            $where[] = ['penggunaan_awal', '>=', $request->tgl_penggunaan_awal];
        }
        if (isset($request->tgl_penggunaan_akhir) && $request->tgl_penggunaan_akhir != 'all') {
            $where[] = ['penggunaan_akhir', '<=', $request->tgl_penggunaan_akhir];
        }
        if (isset($request->id_user) && $request->id_user != 'all') {
            $where[] = ['id_user', $request->id_user];
        }

        $tanggalAkhir = "STR_TO_DATE(
            REPLACE(
                REPLACE(
                    REPLACE(
                        REPLACE(
                            REPLACE(
                                REPLACE(
                                    REPLACE(
                                        REPLACE(
                                            REPLACE(TRIM(SUBSTRING_INDEX(pen.nama_barang, ' - ', -1)), 'Januari', 'January'),
                                        'Februari', 'February'),
                                    'Maret', 'March'),
                                'Mei', 'May'),
                            'Juni', 'June'),
                        'Juli', 'July'),
                    'Agustus', 'August'),
                'Oktober', 'October'),
            'Desember', 'December'),
            '%d %M %Y'
        )";

        $recapQuery = Research::query()
            ->select([
                'jp.jenis_penggunaan',
                'jpl.jenis_penelitian',
                'penelitian.judul',
                'usr.nama',
                'tp.tujuan_penelitian',
                'lab.nama_laboratorium',
                'penelitian.tgl_mulai as penggunaan_awal',
                'spp.status_pengajuan',
                'penelitian.uuid',
                // Kolom ini dipakai untuk filter pada query luar (alias z).
                'pen.id_laboratorium',
                'penelitian.id_status_pengajuan',
                'penelitian.id_user',
            ])
            ->selectRaw("CASE WHEN usr.kd_institusi = 1
                THEN CONCAT_WS('', usr.nama_program_studi, ' (', usr.nama_fakultas, ') ', usr.nama_perguruan_tinggi)
                ELSE usr.nama_perguruan_tinggi
                END AS instansi")
            ->selectRaw("COALESCE(MAX({$tanggalAkhir}), penelitian.tgl_mulai) AS penggunaan_akhir")
            ->join('jenis_penggunaan as jp', 'jp.id', '=', 'penelitian.id_jenis_penggunaan')
            ->join('jenis_penelitian as jpl', 'jpl.id', '=', 'penelitian.id_jenis_penelitian')
            ->join('user as usr', 'usr.id', '=', 'penelitian.id_user')
            ->join('penelitian_tujuan_penelitian as tp', 'tp.kd_tujuan_penelitian', '=', 'penelitian.kd_tujuan_penelitian')
            ->leftJoin('penelitian_penggunaan as pen', function ($join) {
                $join->on('pen.id_penelitian', '=', 'penelitian.id')
                    ->where('pen.id_jenis_barang', '=', 4);
            })
            ->join('laboratorium as lab', 'lab.id', '=', 'penelitian.id_laboratorium')
            ->join('status_pengajuan_penelitian as spp', 'spp.id', '=', 'penelitian.id_status_pengajuan')
            ->groupBy([
                'jp.jenis_penggunaan',
                'jpl.jenis_penelitian',
                'penelitian.judul',
                'usr.nama',
                'usr.kd_institusi',
                'usr.nama_program_studi',
                'usr.nama_fakultas',
                'usr.nama_perguruan_tinggi',
                'tp.tujuan_penelitian',
                'lab.nama_laboratorium',
                'penelitian.tgl_mulai',
                'spp.status_pengajuan',
                'penelitian.uuid',
                'pen.id_laboratorium',
                'penelitian.id_status_pengajuan',
                'penelitian.id_user',
            ]);

        // Merepresentasikan: SELECT z.* FROM (<query di atas>) AS z
        // Filter tanggal akhir dapat digunakan di sini karena penggunaan_akhir
        // sudah menjadi kolom hasil agregasi dari subquery.
        $recap = Research::query()
            ->fromSub($recapQuery, 'z')
            ->select('z.*')
            ->where($where)
            ->get();

        return response()->json([
            'status' => 200,
            'data' => $recap,
            'info' => 'Berhasil get data rekap penelitian',
        ], 200);
    }

    public function item(Request $request) 
    {
        $where = [];
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['penelitian_penggunaan.id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->kd_bahan) && $request->kd_bahan != 'all') {
            $where[] = ['bhn.kd_bahan', $request->kd_bahan];
        }
        if (isset($request->tgl_penggunaan_awal) && $request->tgl_penggunaan_awal != 'all') {
            $where[] = ['penelitian_penggunaan.tgl_penggunaan', '>=', $request->tgl_penggunaan_awal];
        }
        if (isset($request->tgl_penggunaan_akhir) && $request->tgl_penggunaan_akhir != 'all') {
            $where[] = ['penelitian_penggunaan.tgl_penggunaan', '<=', $request->tgl_penggunaan_akhir];
        }

        $recap = ResearchUsage::select(['bhn.kd_bahan as kode', 'bhn.nama_bahan', 'bhn.jml_stok as stok', 'penelitian_penggunaan.tgl_penggunaan', 'ptp.tujuan_penelitian as kegiatan',
        'penelitian_penggunaan.jlh_penggunaan', 'penelitian_penggunaan.satuan', 'bhn.tgl_expired', 'bhn.tarif_internal', 'bhn.tarif_eksternal'])
        ->join('laboratorium as lab', 'lab.id', 'penelitian_penggunaan.id_laboratorium')
        ->join('bahan as bhn', 'bhn.kd_bahan', 'penelitian_penggunaan.kd_barang')
        ->join('penelitian as pen', 'pen.id', 'penelitian_penggunaan.id_penelitian')
        ->join('penelitian_tujuan_penelitian as ptp','ptp.kd_tujuan_penelitian','pen.kd_tujuan_penelitian')
        ->where('penelitian_penggunaan.id_jenis_barang', 2)->where($where);

        if (isset($request->search)) {
            $recap = $recap->where(function ($query) use ($request) {
                $query->where('bhn.kd_bahan', 'like', '%'.$request->search.'%');
                $query->orWhere('bhn.nama_bahan', 'like', '%'.$request->search.'%');
                $query->orWhere('penelitian_penggunaan.tgl_penggunaan', 'like', '%'.$request->search.'%');
                $query->orWhere('ptp.tujuan_penelitian', 'like', '%'.$request->search.'%');
                $query->orWhere('penelitian_penggunaan.jlh_penggunaan', 'like', '%'.$request->search.'%');
                $query->orWhere('penelitian_penggunaan.satuan', 'like', '%'.$request->search.'%');
                $query->orWhere('bhn.tgl_expired', 'like', '%'.$request->search.'%');
                $query->orWhere('bhn.tarif_internal', 'like', '%'.$request->search.'%');
                $query->orWhere('bhn.tarif_eksternal', 'like', '%'.$request->search.'%');
            });
        }

        $recap = $recap->get();

        return response()->json([
            'status' => 200,
            'data' => $recap,
            'info' => 'Berhasil get data rekap bahan'
        ], 200);
    }

    public function instrument(Request $request) 
    {
        $where = [];
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['penelitian_penggunaan.id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->kd_instrumen) && $request->kd_instrumen != 'all') {
            $where[] = ['ins.kd_instrumen', $request->kd_instrumen];
        }
        if (isset($request->tgl_penggunaan_awal) && $request->tgl_penggunaan_awal != 'all') {
            $where[] = ['penelitian_penggunaan.tgl_penggunaan', '>=', $request->tgl_penggunaan_awal];
        }
        if (isset($request->tgl_penggunaan_akhir) && $request->tgl_penggunaan_akhir != 'all') {
            $where[] = ['penelitian_penggunaan.tgl_penggunaan', '<=', $request->tgl_penggunaan_akhir];
        }

        $recap = ResearchUsage::select(['ins.kd_instrumen as kode', 'ins.nama_instrumen', 'penelitian_penggunaan.tgl_penggunaan', 'ptp.tujuan_penelitian as kegiatan',
        'penelitian_penggunaan.jlh_penggunaan', 'penelitian_penggunaan.satuan', 'ins.tarif_internal', 'ins.tarif_eksternal'])
        ->join('laboratorium as lab', 'lab.id', 'penelitian_penggunaan.id_laboratorium')
        ->join('instrumen as ins', 'ins.kd_instrumen', 'penelitian_penggunaan.kd_barang')
        ->join('penelitian as pen', 'pen.id', 'penelitian_penggunaan.id_penelitian')
        ->join('penelitian_tujuan_penelitian as ptp','ptp.kd_tujuan_penelitian','pen.kd_tujuan_penelitian')
        ->where('penelitian_penggunaan.id_jenis_barang', 3)->where($where);

        if (isset($request->search)) {
            $recap = $recap->where(function ($query) use ($request) {
                $query->where('ins.kd_instrumen', 'like', '%'.$request->search.'%');
                $query->orWhere('ins.nama_instrumen', 'like', '%'.$request->search.'%');
                $query->orWhere('penelitian_penggunaan.tgl_penggunaan', 'like', '%'.$request->search.'%');
                $query->orWhere('ptp.tujuan_penelitian', 'like', '%'.$request->search.'%');
                $query->orWhere('penelitian_penggunaan.jlh_penggunaan', 'like', '%'.$request->search.'%');
                $query->orWhere('penelitian_penggunaan.satuan', 'like', '%'.$request->search.'%');
                $query->orWhere('ins.tarif_internal', 'like', '%'.$request->search.'%');
                $query->orWhere('ins.tarif_eksternal', 'like', '%'.$request->search.'%');
            });
        }

        $recap = $recap->get();

        return response()->json([
            'status' => 200,
            'data' => $recap,
            'info' => 'Berhasil get data rekap instrumen'
        ], 200);
    }

    public function service(Request $request)
    {
        
    }
}
