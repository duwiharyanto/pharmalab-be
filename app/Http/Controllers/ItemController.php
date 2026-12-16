<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ResearchLabItem;
use App\Models\ResearchUsage;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItemController extends Controller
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
        //? Filter berdasarkan flag_stok (1 = ada stok, 0 = habis stok)
        if ($request->filled('flag_stok') && $request->flag_stok != 'all') {
            if ($request->flag_stok == 1) {
                $where[] = ['jml_stok', '>', 0];
            } else if ($request->flag_stok == 0) {
                $where[] = ['jml_stok', '<=', 0];
            }
        }
        $item = Item::with(['lab', 'research_lab_item', 'research_usage' => function ($query) {
            $query->where('id_jenis_barang', 2)->get();
        }])->where($where)->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('kd_bahan', 'like', '%' . $request->search . '%')
                    ->orWhere('nama_bahan', 'like', '%' . $request->search . '%')
                    ->orWhere('keterangan', 'like', '%' . $request->search . '%');
            } else {
                return $query;
            }
        })->orderBy('created_at', 'DESC')->get();
        foreach ($item as $key => $value) {
            $value['flag_dapat_hapus'] = !($value->research_lab_item->count() > 0 || $value->research_usage->count() > 0);
            unset($value->research_lab_item);
            unset($value->research_usage);
        }
        return response()->json([
            'status' => 200,
            'data' => $item,
            'info' => 'Berhasil get data bahan'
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
        $item = Item::with('lab')->where('flag_aktif', 1)->where($where)->where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('kd_bahan', 'like', '%' . $request->search . '%')
                    ->orWhere('nama_bahan', 'like', '%' . $request->search . '%')
                    ->orWhere('keterangan', 'like', '%' . $request->search . '%');
            } else {
                return $query;
            }
        })->get();
        return response()->json([
            'status' => 200,
            'data' => $item,
            'info' => 'Berhasil get data bahan'
        ], 200);
    }

    public function create(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'id_laboratorium' => 'required',
            'kd_bahan' => 'required',
            'nama_bahan' => 'required',
            'cas_number' => '',
            'min_stok' => 'required',
            'jml_stok' => '',
            'satuan' => 'required',
            'tarif_internal' => 'required',
            'tarif_eksternal' => 'required',
            'tgl_expired' => '',
            'link_msds' => '',
            'spesifikasi' => '',
            'keterangan' => '',
        ];

        $error = $this->validation($request->all(), $rules);

        if ($error != null) {
            return response()->json([
                'status' => 400,
                'info' => $error,
            ], 400);
        }

        try {
            DB::beginTransaction();

            $itemInsert = [];
            $itemInsert['id_laboratorium'] = $request->id_laboratorium;
            $itemInsert['kd_bahan'] = $request->kd_bahan;
            $itemInsert['nama_bahan'] = $request->nama_bahan;
            $itemInsert['cas_number'] = $request->cas_number;
            $itemInsert['min_stok'] = $request->min_stok;
            $itemInsert['jml_stok'] = $request->jml_stok;
            $itemInsert['satuan'] = $request->satuan;
            $itemInsert['tarif_internal'] = $request->tarif_internal;
            $itemInsert['tarif_eksternal'] = $request->tarif_eksternal;
            $itemInsert['tgl_expired'] = $request->tgl_expired;
            $itemInsert['link_msds'] = $request->link_msds;
            $itemInsert['spesifikasi'] = $request->spesifikasi;
            $itemInsert['keterangan'] = $request->keterangan;

            Item::insert($itemInsert);

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data bahan berhasil disimpan'
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'id_laboratorium' => 'required',
            'kd_bahan' => 'required',
            'nama_bahan' => 'required',
            'cas_number' => '',
            'min_stok' => 'required',
            'jml_stok' => '',
            'satuan' => 'required',
            'tarif_internal' => 'required',
            'tarif_eksternal' => 'required',
            'tgl_expired' => '',
            'link_msds' => '',
            'spesifikasi' => '',
            'keterangan' => '',
            'flag_aktif' => 'required',
        ];

        $error = $this->validation($request->all(), $rules);

        if ($error != null) {
            return response()->json([
                'status' => 400,
                'info' => $error,
            ], 400);
        }

        try {
            DB::beginTransaction();

            $itemUpdate = [];
            $itemUpdate['id_laboratorium'] = $request->id_laboratorium;
            $itemUpdate['kd_bahan'] = $request->kd_bahan;
            $itemUpdate['nama_bahan'] = $request->nama_bahan;
            $itemUpdate['cas_number'] = $request->cas_number;
            $itemUpdate['min_stok'] = $request->min_stok;
            $itemUpdate['jml_stok'] = $request->jml_stok;
            $itemUpdate['satuan'] = $request->satuan;
            $itemUpdate['tarif_internal'] = $request->tarif_internal;
            $itemUpdate['tarif_eksternal'] = $request->tarif_eksternal;
            $itemUpdate['tgl_expired'] = $request->tgl_expired;
            $itemUpdate['link_msds'] = $request->link_msds;
            $itemUpdate['spesifikasi'] = $request->spesifikasi;
            $itemUpdate['keterangan'] = $request->keterangan;
            $itemUpdate['flag_aktif'] = $request->flag_aktif;

            Item::where('uuid', $request->uuid)->update($itemUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data bahan berhasil diupdate'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ], 500);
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

        if ($error != null) {
            return response()->json([
                'status' => 400,
                'info' => $error,
            ], 400);
        }

        try {
            DB::beginTransaction();

            $itemUpdate = [];
            $itemUpdate['flag_aktif'] = $request->flag_aktif;
            Item::where('uuid', $request->uuid)->update($itemUpdate);

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data bahan berhasil diupdate'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ], 500);
        }
    }

    public function delete(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
        ];

        $error = $this->validation($request->all(), $rules);

        if ($error != null) {
            return response()->json([
                'status' => 400,
                'info' => $error,
            ], 400);
        }

        try {
            DB::beginTransaction();

            $item = Item::where('uuid', $request->uuid)->first();

            if (ResearchLabItem::where('id_bahan', $item->id)->first() || ResearchUsage::where('id_jenis_barang', 2)->where('kd_barang', $item->kd_bahan)->first()) {
                return response()->json([
                    'status' => 500,
                    'info' => 'Data bahan tidak dapat dihapus'
                ], 500);
            } else {

                Item::where('uuid', $request->uuid)->delete();

                DB::commit();
                return response()->json([
                    'status' => 200,
                    'data' => $request->all(),
                    'info' => 'Data bahan berhasil dihapus'
                ], 200);
            }
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ], 500);
        }
    }
}
