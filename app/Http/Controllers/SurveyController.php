<?php

namespace App\Http\Controllers;

use App\Models\Research;
use App\Models\ResearchSurvey;
use App\Models\SurveyQuestion;
use App\Models\SurveyRangeAnswer;
use App\Models\Test;
use App\Utils\FuncValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use stdClass;

class SurveyController extends Controller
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

    public function question()
    {
        $surveyQuestion = SurveyQuestion::with(['answer_option' => [ 'answer_range' ]])->where('flag_aktif', 1)->orderBy('no_urut', 'asc')->get();
        return response()->json([
            'status' => 200,
            'data' => $surveyQuestion,
            'info' => 'Berhasil get data pertanyaan survey'
        ], 200);
    }

    public function create(Request $request)
    {
        $requestData = $request->all();
        $rules = [
            'jawaban.*.uuid_penelitian' => 'required_without:jawaban.*.uuid_pengujian',
            'jawaban.*.uuid_pengujian' => 'required_without:jawaban.*.uuid_penelitian',
            'jawaban.*.uuid_pertanyaan' => 'required',
            'jawaban.*.uuid_jawaban' => '',
            'jawaban.*.isian' => '',
            'jawaban.*.komentar' => '',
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

            foreach ($requestData['jawaban'] as $key => $value) {
                if (isset($value['uuid_penelitian'])) {
                    $research = Research::where('uuid', $value['uuid_penelitian'])->first();
                } else {
                    $testing = Test::where('uuid', $value['uuid_pengujian'])->first();
                }
                $surveyQuestion = SurveyQuestion::with('answer_option')->where('uuid', $value['uuid_pertanyaan'])->first();
                if ($surveyQuestion->answer_option->kd_jawaban == 'PG') {
                    $surveyAnswer = SurveyRangeAnswer::where('uuid', $value['uuid_jawaban'])->first();
                    $surveyAnswer->isian = null;
                } else {
                    $surveyAnswer = (object)[];
                    $surveyAnswer->id = null;
                    $surveyAnswer->nilai = null;
                    $surveyAnswer->isian = isset($value['isian']) ? $value['isian'] : null;
                }

                $surveyAnswerInsert = [];
                if (isset($research)) {
                    $surveyAnswerInsert['id_penelitian'] = $research->id;
                    $surveyAnswerInsert['id_laboratorium'] = $research->id_laboratorium;
                } else {
                    $surveyAnswerInsert['id_pengujian'] = $testing->id;
                    $surveyAnswerInsert['id_laboratorium'] = 7;
                }
                $surveyAnswerInsert['id_survey_pertanyaan'] = $surveyQuestion->id;
                $surveyAnswerInsert['id_survey_rentang_opsi_jawaban'] = $surveyAnswer->id;
                $surveyAnswerInsert['nilai'] = $surveyAnswer->nilai;
                $surveyAnswerInsert['isian'] = $surveyAnswer->isian;
                $surveyAnswerInsert['komentar'] = isset($value['komentar']) ? $value['komentar'] : null;

                ResearchSurvey::insert($surveyAnswerInsert);
            }

            DB::commit();
            return response()->json([
                'status' => 201,
                'data' => $request->all(),
                'info' => 'Data survey berhasil disimpan'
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
