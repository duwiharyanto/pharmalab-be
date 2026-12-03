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

class PembagianInstrumenController extends Controller
{
    use FuncValidation;

    public function index(Request $request)
    {
        $query = DB::table('pembagian_instrumen')
            ->join('pembagian_periode', 'pembagian_periode.id', '=', 'pembagian_instrumen.id_periode_pembagian')
            ->where('pembagian_instrumen.flag_aktif', 1)
            ->where('pembagian_periode.flag_aktif', 1)
            ->select(
                'pembagian_instrumen.id',
                'pembagian_instrumen.uuid',
                'pembagian_instrumen.id_periode_pembagian',
                'pembagian_instrumen.persentase_pembagian',
                'pembagian_periode.nama_periode',
                'pembagian_periode.tgl_mulai_periode',
                'pembagian_periode.tgl_selesai_periode',
                DB::raw('(SELECT COUNT(*) FROM pembagian_instrumen_khusus WHERE pembagian_instrumen_khusus.id_pembagian_instrumen = pembagian_instrumen.id AND pembagian_instrumen_khusus.flag_aktif = 1) as jumlah_instrumen_khusus')
            );

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('pembagian_periode.nama_periode', 'like', '%'.$search.'%')
                    ->orWhere('pembagian_instrumen.persentase_pembagian', 'like', '%'.$search.'%');
            });
        }

        $data = $query->orderBy('pembagian_periode.tgl_mulai_periode', 'desc')
            ->orderBy('pembagian_instrumen.id', 'desc')
            ->get();

        return response()->json([
            'status' => 200,
            'data' => $data,
            'info' => 'Berhasil get data pembagian instrumen',
        ], 200);
    }

    /** Create or update a periode, pembagian instrumen, and its special instruments. */
    public function save(Request $request)
    {
        $rules = [
            'id_periode_pembagian' => 'sometimes|integer',
            'periode.tgl_mulai_periode' => 'required_without:id_periode_pembagian|date',
            'periode.tgl_selesai_periode' => 'required_without:id_periode_pembagian|date',
            'periode.nama_periode' => 'required_without:id_periode_pembagian|string|max:255',
            'uuid' => 'sometimes|required|string',
            'persentase_pembagian' => 'required|integer|min:0|max:100',
            'khusus' => 'sometimes|nullable|array',
            'khusus.*.id_instrumen' => 'required|integer',
            'khusus.*.persentase_pembagian' => 'required|integer|min:0|max:100',
        ];

        $error = $this->validation($request->all(), $rules);
        if ($error) {
            return response()->json(['status' => 400, 'info' => $error], 400);
        }

        $response = Http::withHeaders([
                'Authorization' => $request->header('Authorization')
            ])->get('https://www.googleapis.com/oauth2/v1/userinfo?alt=json')->json();
        $user = User::where('google_id', $response['id'])->where('flag_delete', 0)->first();
        
        $now = Carbon::now();
        $khusus = $request->input('khusus') ?: [];

        DB::beginTransaction();
        try {
            $periodeId = $request->input('id_periode_pembagian');
            if ($periodeId) {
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

            $parentUuid = $request->input('uuid');
            if ($parentUuid) {
                $parentQuery = DB::table('pembagian_instrumen')->where('uuid', $parentUuid);
                $parent = $parentQuery->first();
                if (!$parent) {
                    DB::rollBack();
                    return response()->json(['status' => 404, 'info' => 'Data pembagian instrumen tidak ditemukan'], 404);
                }
                $parentQuery->update([
                    'id_periode_pembagian' => $periodeId,
                    'persentase_pembagian' => $request->persentase_pembagian,
                    'updated_at' => $now,
                    'user_updated' => $user ? $user->nama : null,
                ]);
                $parentId = $parent->id;
            } else {
                $parentId = DB::table('pembagian_instrumen')->insertGetId([
                    'id_periode_pembagian' => $periodeId,
                    'persentase_pembagian' => $request->persentase_pembagian,
                    'created_at' => $now,
                    'user_created' => $user ? $user->nama : null,
                    'uuid' => Str::uuid()->toString(),
                ]);
            }

            DB::table('pembagian_instrumen_khusus')
                ->where('id_pembagian_instrumen', $parentId)
                ->delete();

            foreach ($khusus as $detail) {
                DB::table('pembagian_instrumen_khusus')->insert([
                    'id_pembagian_instrumen' => $parentId,
                    'id_instrumen' => $detail['id_instrumen'],
                    'persentase_pembagian' => $detail['persentase_pembagian'],
                    'created_at' => $now,
                    'user_created' => $user ? $user->nama : null,
                    'uuid' => Str::uuid()->toString(),
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => $parentUuid ? 200 : 201,
                'data' => [
                    'periode' => DB::table('pembagian_periode')->where('id', $periodeId)->first(),
                    'pembagian_instrumen' => DB::table('pembagian_instrumen')->where('id', $parentId)->first(),
                    'khusus' => DB::table('pembagian_instrumen_khusus')
                        ->where('id_pembagian_instrumen', $parentId)->get(),
                ],
                'info' => $parentUuid
                    ? 'Data pembagian instrumen berhasil diupdate'
                    : 'Data pembagian instrumen berhasil disimpan',
            ], $parentUuid ? 200 : 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 500, 'info' => $e->getMessage()], 500);
        }
    }
}
