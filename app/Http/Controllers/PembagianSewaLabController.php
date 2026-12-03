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

class PembagianSewaLabController extends Controller
{
    use FuncValidation;

    public function index(Request $request)
    {
        $query = DB::table('pembagian_sewa_lab')
            ->join('pembagian_periode', 'pembagian_periode.id', '=', 'pembagian_sewa_lab.id_periode_pembagian')
            ->where('pembagian_sewa_lab.flag_aktif', 1)
            ->where('pembagian_periode.flag_aktif', 1)
            ->select(
                'pembagian_sewa_lab.id',
                'pembagian_sewa_lab.uuid',
                'pembagian_sewa_lab.id_periode_pembagian',
                'pembagian_sewa_lab.jenis_pembagian',
                'pembagian_sewa_lab.persentase_pembagian_total',
                'pembagian_sewa_lab.persentase_pembagian_laboran',
                'pembagian_sewa_lab.persentase_pembagian_kalab',
                'pembagian_periode.nama_periode',
                'pembagian_periode.tgl_mulai_periode',
                'pembagian_periode.tgl_selesai_periode'
            );

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('pembagian_periode.nama_periode', 'like', '%'.$search.'%')
                    ->orWhere('pembagian_sewa_lab.jenis_pembagian', 'like', '%'.$search.'%')
                    ->orWhere('pembagian_sewa_lab.persentase_pembagian_total', 'like', '%'.$search.'%')
                    ->orWhere('pembagian_sewa_lab.persentase_pembagian_laboran', 'like', '%'.$search.'%')
                    ->orWhere('pembagian_sewa_lab.persentase_pembagian_kalab', 'like', '%'.$search.'%');
            });
        }

        $data = $query->orderBy('pembagian_periode.tgl_mulai_periode', 'desc')
            ->orderBy('pembagian_sewa_lab.id', 'desc')
            ->get();

        foreach ($data as $item) {
            $item->persentase_pembagian = $item->jenis_pembagian === 'rata'
                ? $item->persentase_pembagian_total.'%'
                : $item->persentase_pembagian_laboran.'% laboran, '.$item->persentase_pembagian_kalab.'% kalab';
            $item->keterangan = $item->jenis_pembagian === 'rata'
                ? 'Persentase dibagi rata antara laboran dan kepala laboratorium.'
                : 'Persentase laboran dan kepala laboratorium ditentukan secara terpisah.';
        }

        return response()->json([
            'status' => 200,
            'data' => $data,
            'info' => 'Berhasil get data pembagian sewa lab',
        ], 200);
    }

    public function save(Request $request)
    {
        $error = $this->validation($request->all(), [
            'id_periode_pembagian' => 'sometimes|integer|min:1',
            'periode.tgl_mulai_periode' => 'required_without:id_periode_pembagian|date',
            'periode.tgl_selesai_periode' => 'required_without:id_periode_pembagian|date',
            'periode.nama_periode' => 'required_without:id_periode_pembagian|string|max:255',
            'uuid' => 'sometimes|required|string',
            'jenis_pembagian' => 'required|string|in:rata,masing',
            'persentase_pembagian_total' => 'required_if:jenis_pembagian,rata|prohibited_unless:jenis_pembagian,rata|integer|min:0|max:100',
            'persentase_pembagian_laboran' => 'required_if:jenis_pembagian,masing|prohibited_unless:jenis_pembagian,masing|integer|min:0|max:100',
            'persentase_pembagian_kalab' => 'required_if:jenis_pembagian,masing|prohibited_unless:jenis_pembagian,masing|integer|min:0|max:100',
        ]);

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
            $periodeId = $request->input('id_periode_pembagian');
            if ($periodeId !== null) {
                $periode = DB::table('pembagian_periode')->where('id', $periodeId)->first();
                if (!$periode) {
                    DB::rollBack();
                    return response()->json(['status' => 404, 'info' => 'Periode pembagian tidak ditemukan'], 404);
                }
            } else {
                $periodeData = $request->input('periode');
                $periodeId = DB::table('pembagian_periode')->insertGetId([
                    'tgl_mulai_periode' => $periodeData['tgl_mulai_periode'],
                    'tgl_selesai_periode' => $periodeData['tgl_selesai_periode'],
                    'nama_periode' => $periodeData['nama_periode'],
                    'created_at' => $now,
                    'user_created' => $user ? $user->nama : null,
                    'uuid' => Str::uuid()->toString(),
                ]);
            }

            $uuid = $request->input('uuid');
            $attributes = [
                'id_periode_pembagian' => $periodeId,
                'jenis_pembagian' => $request->jenis_pembagian,
                'persentase_pembagian_total' => $request->jenis_pembagian === 'rata'
                    ? $request->persentase_pembagian_total
                    : null,
                'persentase_pembagian_laboran' => $request->jenis_pembagian === 'masing'
                    ? $request->persentase_pembagian_laboran
                    : null,
                'persentase_pembagian_kalab' => $request->jenis_pembagian === 'masing'
                    ? $request->persentase_pembagian_kalab
                    : null,
            ];

            if ($uuid) {
                $query = DB::table('pembagian_sewa_lab')->where('uuid', $uuid);
                $existing = $query->first();
                if (!$existing) {
                    DB::rollBack();
                    return response()->json(['status' => 404, 'info' => 'Data pembagian sewa lab tidak ditemukan'], 404);
                }

                $query->update(array_merge($attributes, [
                    'updated_at' => $now,
                    'user_updated' => $user ? $user->nama : null,
                ]));
                $id = $existing->id;
            } else {
                $uuid = Str::uuid()->toString();
                $id = DB::table('pembagian_sewa_lab')->insertGetId(array_merge($attributes, [
                    'created_at' => $now,
                    'user_created' => $user ? $user->nama : null,
                    'uuid' => $uuid,
                ]));
            }

            DB::commit();
            $isUpdate = $request->filled('uuid');

            return response()->json([
                'status' => $isUpdate ? 200 : 201,
                'data' => [
                    'periode' => DB::table('pembagian_periode')->where('id', $periodeId)->first(),
                    'pembagian_sewa_lab' => DB::table('pembagian_sewa_lab')->where('id', $id)->first(),
                ],
                'info' => $isUpdate
                    ? 'Data pembagian sewa lab berhasil diupdate'
                    : 'Data pembagian sewa lab berhasil disimpan',
            ], $isUpdate ? 200 : 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 500, 'info' => $e->getMessage()], 500);
        }
    }
}
