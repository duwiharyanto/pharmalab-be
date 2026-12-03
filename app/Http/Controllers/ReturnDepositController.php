<?php

namespace App\Http\Controllers;

use App\Models\Research;
use App\Models\ReturnDeposit;
use App\Models\User;
use App\Models\VwReturnDeposit;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ReturnDepositController extends Controller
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
        if (isset($request->uuid)) {
            $where[] = ['uuid', $request->uuid];
        }
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->id_jenis_penggunaan) && $request->id_jenis_penggunaan != 'all') {
            $where[] = ['id_jenis_penggunaan', $request->id_jenis_penggunaan];
        }
        if (isset($request->id_status_pengembalian_deposit) && $request->id_status_pengembalian_deposit != 'all') {
            $where[] = ['id_status_pengembalian_deposit', $request->id_status_pengembalian_deposit];
        }
        if (isset($request->uuid_penelitian)) {
            $where[] = ['uuid_penelitian', $request->uuid_penelitian];
        }
        if (isset($request->uuid_pengujian)) {
            $where[] = ['uuid_pengujian', $request->uuid_pengujian];
        }

        $returnDeposit = VwReturnDeposit::where(function ($query) use ($request) {
            if (isset($request->search)) {
                return $query->where('nama', 'like', '%'.$request->search.'%')
                ->orWhere('judul', 'like', '%'.$request->search.'%')
                ->orWhere('no_invoice', 'like', '%'.$request->search.'%');
            } else {
                return $query;
            }
        })->where($where);
        if (!isset($request->flag_officer) || $request->flag_officer != '1') {
            $returnDeposit = $returnDeposit->where('id_user', $user->id);
        }
        $returnDeposit = $returnDeposit->get();
        return response()->json([
            'status' => 200,
            'data' => $returnDeposit,
            'info' => 'Berhasil get data pengembalian deposit'
        ], 200);
    }

    public function returnDeposit(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'uuid' => 'required',
            'tgl_pengembalian' => 'required',
            'no_rekening_tujuan' => 'required',
            'nama_bank_tujuan' => 'required',
            'nama_pemilik_rekening_tujuan' => 'required',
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
                $path = $request->file('file_bukti_pembayaran')->storeAs('document/return_deposit', $fileStore, []); 
                $requestData['file_bukti_pembayaran'] = $file . '_' . time() . '.' . $extension;
            }

            $returnDepositUpdate = [];
            $returnDepositUpdate['id_status_pengembalian_deposit'] = 2;
            $returnDepositUpdate['tgl_pengembalian'] = \Carbon\Carbon::parse($requestData['tgl_pengembalian']);
            $returnDepositUpdate['no_rekening_tujuan'] = $requestData['no_rekening_tujuan'];
            $returnDepositUpdate['nama_bank_tujuan'] = $requestData['nama_bank_tujuan'];
            $returnDepositUpdate['nama_pemilik_rekening_tujuan'] = $requestData['nama_pemilik_rekening_tujuan'];
            $returnDepositUpdate['file_bukti_pembayaran'] = $requestData['file_bukti_pembayaran'];
            $returnDepositUpdate['catatan'] = $requestData['keterangan'] ? $requestData['keterangan'] : NULL;
            $returnDepositUpdate['user_updated'] = $user->nama;

            ReturnDeposit::where('uuid', $requestData['uuid'])->update($returnDepositUpdate);

            $findVwReturnDeposit = VwReturnDeposit::where('uuid', $requestData['uuid'])->first();

            if (isset($findVwReturnDeposit->id_penelitian)) {
                Research::where('id', $findVwReturnDeposit->id_penelitian)->update(['sisa_deposit' => 0]);
            }

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data pengembalian deposit berhasil disimpan'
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
