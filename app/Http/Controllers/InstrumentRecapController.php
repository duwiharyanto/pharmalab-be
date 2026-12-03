<?php

namespace App\Http\Controllers;

use App\Models\InstrumentRecap;
use App\Utils\FuncValidation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InstrumentRecapController extends Controller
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
         try {
            //? Filter berdasarkan tanggal/jadwal, lab dan nama instrumen
            $instrumentRecap = InstrumentRecap::getPenggunaanInstrumen(
                idJenisBarang: 3,
                idStatusPengajuan: 11,
                namaBarang: $request->nama_instrumen ?? null,
                tglPenggunaan: $request->jadwal ?? null,
                kdLaboratorium: ($request->laboratorium && $request->laboratorium !== 'all')
                    ? $request->laboratorium
                    : null
            );

            return response()->json([
                'status' => 200,
                'data' => $instrumentRecap,
                'info' => 'Berhasil get data rekap instrumen'
            ], 200);
        } catch (\Throwable $e) {
            //? catat detail exception ke log (storage/logs/lumen.log)
            Log::error('Gagal get data rekap instrumen: ' . $e->getMessage(), [
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
            ]);
            return response()->json([
                'status' => 400,
                'data' => null,
                'info' => 'Input tidak valid'
            ], 400);
        }
    }
}
