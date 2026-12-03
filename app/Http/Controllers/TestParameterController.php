<?php

namespace App\Http\Controllers;

use App\Models\TestDistribution;
use App\Models\TestParameter;
use App\Models\User;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TestParameterController extends Controller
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
        $where = [];
        if (isset($request->uuid)) {
            $where[] = ['uuid', $request->uuid];
        }
        if (isset($request->id_laboratorium) && $request->id_laboratorium != 'all') {
            $where[] = ['id_laboratorium', $request->id_laboratorium];
        }
        if (isset($request->search)) {
            $where[] = ['nama_parameter_uji', 'like', '%'.$request->search.'%'];
        }
        $testParameter = TestParameter::with(['lab', 'unit', 'distribution' => ['role']])->where($where)->where('flag_aktif', 1)->orderBy('nama_parameter_uji', 'desc')->get();
        return response()->json([
            'status' => 200,
            'data' => $testParameter,
            'info' => 'Berhasil get data pengujian parameter'
        ], 200);
    }

    public function create(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'id_laboratorium' => 'required',
            'kd_parameter_uji' => 'required',
            'nama_parameter_uji' => 'required',
            'metode_uji' => 'required',
            'harga_internal' => 'required',
            'harga_eksternal' => 'required',
            'id_satuan' => 'required',
            'flag_replikasi' => 'required',
            'harga_replikasi_internal' => '',
            'harga_replikasi_eksternal' => '',
            'pembagian.*.id_peran' => 'required',
            'pembagian.*.persen_pembagian' => 'required'
        ];

        $error = $this->validation($request->all(), $rules);

        if($error != null) {
            return response()->json([
                'status' => 400,
                'info' => $error,
            ], 400);
        }

        try {
            $checkDuplicate = TestParameter::where('kd_parameter_uji', $request->kd_parameter_uji)->count();
            if ($checkDuplicate > 0 ) {
                return response()->json([
                    'status' => 500,
                    'info' => 'Kode parameter uji sudah ada'
                ],500);
            }
            DB::beginTransaction();

            $parameterInsert = [];
            $parameterUuid = Str::uuid()->toString();
            $parameterInsert['uuid'] = $parameterUuid;
            $parameterInsert['id_laboratorium'] = $request->id_laboratorium;
            $parameterInsert['kd_parameter_uji'] = $request->kd_parameter_uji;
            $parameterInsert['nama_parameter_uji'] = $request->nama_parameter_uji;
            $parameterInsert['metode_uji'] = $request->metode_uji;
            $parameterInsert['harga_internal'] = $request->harga_internal;
            $parameterInsert['harga_eksternal'] = $request->harga_eksternal;
            $parameterInsert['id_satuan'] = $request->id_satuan;
            $parameterInsert['flag_replikasi'] = $request->flag_replikasi;
            $parameterInsert['harga_replikasi_internal'] = isset($request->harga_replikasi_internal) && $request->harga_replikasi_internal != ''  ? $request->harga_replikasi_internal : NULL;
            $parameterInsert['harga_replikasi_eksternal'] = isset($request->harga_replikasi_eksternal) && $request->harga_replikasi_eksternal != ''  ? $request->harga_replikasi_eksternal : NULL;

            TestParameter::insert($parameterInsert);

            $findParameter = TestParameter::where('uuid', $parameterUuid)->first();

            foreach ($request->pembagian as $key => $value) {
                $parameterDistributionInsert = [];
                $parameterDistributionInsert['id_pengajuan_parameter_uji'] = $findParameter->id;
                $parameterDistributionInsert['id_pengajuan_peran'] = $value['id_peran'];
                $parameterDistributionInsert['persen_pembagian'] = $value['persen_pembagian'];

                TestDistribution::insert($parameterDistributionInsert);
            }

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data parameter berhasil disimpan'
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
            'kd_parameter_uji' => 'required',
            'nama_parameter_uji' => 'required',
            'metode_uji' => 'required',
            'harga_internal' => 'required',
            'harga_eksternal' => 'required',
            'id_satuan' => 'required',
            'flag_replikasi' => 'required',
            'harga_replikasi_internal' => '',
            'harga_replikasi_eksternal' => '',
            'pembagian.*.id_peran' => 'required',
            'pembagian.*.persen_pembagian' => 'required',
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

            $parameterUpdate = [];
            $parameterUpdate['id_laboratorium'] = $request->id_laboratorium;
            $parameterUpdate['kd_parameter_uji'] = $request->kd_parameter_uji;
            $parameterUpdate['nama_parameter_uji'] = $request->nama_parameter_uji;
            $parameterUpdate['metode_uji'] = $request->metode_uji;
            $parameterUpdate['harga_internal'] = $request->harga_internal;
            $parameterUpdate['harga_eksternal'] = $request->harga_eksternal;
            $parameterUpdate['id_satuan'] = $request->id_satuan;
            $parameterUpdate['flag_replikasi'] = $request->flag_replikasi;
            $parameterUpdate['harga_replikasi_internal'] = isset($request->harga_replikasi_internal) && $request->harga_replikasi_internal != ''  ? $request->harga_replikasi_internal : NULL;
            $parameterUpdate['harga_replikasi_eksternal'] = isset($request->harga_replikasi_eksternal) && $request->harga_replikasi_eksternal != ''  ? $request->harga_replikasi_eksternal : NULL;

            TestParameter::where('uuid', $request->uuid)->update($parameterUpdate);

            $findParameter = TestParameter::where('uuid', $request->uuid)->first();

            foreach ($request->pembagian as $key => $value) {
                $parameterDistributionUpdate = [];
                $parameterDistributionUpdate['id_pengajuan_parameter_uji'] = $findParameter->id;
                $parameterDistributionUpdate['id_pengajuan_peran'] = $value['id_peran'];
                $parameterDistributionUpdate['persen_pembagian'] = $value['persen_pembagian'];

                TestDistribution::where('id_pengajuan_parameter_uji', $parameterDistributionUpdate['id_pengajuan_parameter_uji'])
                ->where('id_pengajuan_peran', $parameterDistributionUpdate['id_pengajuan_peran'])->update($parameterDistributionUpdate);
            }

            DB::commit();
            return response()->json([
                'status' => 200,
                'data' => $request->all(),
                'info' => 'Data parameter berhasil diupdate'
            ], 200);

        }catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'info' => $e->getMessage()
            ],500);
        }
    }
}
