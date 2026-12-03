<?php

namespace App\Http\Controllers;

use App\Models\Instrument;
use App\Models\ResearchLabInstrument;
use App\Models\ResearchUsage;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InstrumentController extends Controller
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

    public function indexMaster(Request $request)
    {
        $where = [];
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->uuid) && $request->uuid != '') {
            $where[] = ['uuid', $request->uuid];
        }
        $instrument = Instrument::with(['lab', 'research_lab_instrument', 'research_usage' => function($query) {
            $query->where('id_jenis_barang', 3)->get();
        }])->where($where)->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('kd_instrumen', 'like', '%'.$request->search.'%')
                ->orWhere('nama_instrumen', 'like', '%'.$request->search.'%')
                ->orWhere('keterangan', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        })->get();
        foreach ($instrument as $key => $value) {
            $value['flag_dapat_hapus'] = !($value->research_lab_instrument->count() > 0 || $value->research_usage->count() > 0);
            unset($value->research_lab_instrument);
            unset($value->research_usage);
        }
        return response()->json([
            'status' => 200,
            'data' => $instrument,
            'info' => 'Berhasil get data instrumen'
        ], 200);
    }

    public function index(Request $request)
    {
        $where = [];
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->uuid) && $request->uuid != '') {
            $where[] = ['uuid', $request->uuid];
        }
        $instrument = Instrument::with('lab')->where('flag_aktif', 1)->where($where)->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('kd_instrumen', 'like', '%'.$request->search.'%')
                ->orWhere('nama_instrumen', 'like', '%'.$request->search.'%')
                ->orWhere('keterangan', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        })->get();
        return response()->json([
            'status' => 200,
            'data' => $instrument,
            'info' => 'Berhasil get data instrumen'
        ], 200);
    }

    public function create(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'id_laboratorium' => 'required',
            'kd_instrumen' => 'required',
            'nama_instrumen' => 'required',
            'tarif_internal' => 'required',
            'tarif_eksternal' => 'required',
            'durasi' => 'required',
            'satuan' => 'required',
            'tgl_kalibrasi' => 'required',
            'tgl_kalibrasi_selanjutnya' => 'required',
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

            $instrumentInsert = [];
            $instrumentInsert['id_laboratorium'] = $request->id_laboratorium;
            $instrumentInsert['kd_instrumen'] = $request->kd_instrumen;
            $instrumentInsert['nama_instrumen'] = $request->nama_instrumen;
            $instrumentInsert['tarif_internal'] = $request->tarif_internal;
            $instrumentInsert['tarif_eksternal'] = $request->tarif_eksternal;
            $instrumentInsert['durasi'] = $request->durasi;
            $instrumentInsert['satuan'] = $request->satuan;
            $instrumentInsert['tgl_kalibrasi'] = $request->tgl_kalibrasi;
            $instrumentInsert['tgl_kalibrasi_selanjutnya'] = $request->tgl_kalibrasi_selanjutnya;
            $instrumentInsert['keterangan'] = $request->keterangan;

            Instrument::insert($instrumentInsert);

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data instrumen berhasil disimpan'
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
            'id_laboratorium' => 'required',
            'kd_instrumen' => 'required',
            'nama_instrumen' => 'required',
            'tarif_internal' => 'required',
            'tarif_eksternal' => 'required',
            'durasi' => 'required',
            'satuan' => 'required',
            'tgl_kalibrasi' => 'required',
            'tgl_kalibrasi_selanjutnya' => 'required',
            'keterangan' => '',
            'flag_aktif' => 'required',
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

            $instrumentUpdate = [];
            $instrumentUpdate['id_laboratorium'] = $request->id_laboratorium;
            $instrumentUpdate['kd_instrumen'] = $request->kd_instrumen;
            $instrumentUpdate['nama_instrumen'] = $request->nama_instrumen;
            $instrumentUpdate['tarif_internal'] = $request->tarif_internal;
            $instrumentUpdate['tarif_eksternal'] = $request->tarif_eksternal;
            $instrumentUpdate['durasi'] = $request->durasi;
            $instrumentUpdate['satuan'] = $request->satuan;
            $instrumentUpdate['tgl_kalibrasi'] = $request->tgl_kalibrasi;
            $instrumentUpdate['tgl_kalibrasi_selanjutnya'] = $request->tgl_kalibrasi_selanjutnya;
            $instrumentUpdate['keterangan'] = $request->keterangan;
            $instrumentUpdate['flag_aktif'] = $request->flag_aktif;

            Instrument::where('uuid', $request->uuid)->update($instrumentUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data instrumen berhasil diupdate'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function activate(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'flag_aktif' => 'required',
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

            $instrumentUpdate = [];
            $instrumentUpdate['flag_aktif'] = $request->flag_aktif;
            Instrument::where('uuid', $request->uuid)->update($instrumentUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data instrumen berhasil diupdate'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }

    public function delete(Request $request)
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

            $instrument = Instrument::where('uuid', $request->uuid)->first();

            if (ResearchLabInstrument::where('id_instrumen', $instrument->id)->first() || ResearchUsage::where('id_jenis_barang', 3)->where('kd_barang', $instrument->kd_instrumen)->first()) {
                return response()->json([
                    'status' => 500,
                    'info' => 'Data instrumen tidak dapat dihapus'
                ],500);
            } else {

                Instrument::where('uuid', $request->uuid)->delete();

                DB::commit();
                return response()->json([
                    'status' => 200,
                    'data' => $request->all(),
                    'info' => 'Data instrumen berhasil dihapus'
                ], 200);
            }

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }
}
