<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyQuestion extends Model
{
    protected $table = 'survey_pertanyaan';

    public function answer_option()
    {
        return $this->belongsTo(SurveyOptionAnswer::class, 'id_survey_opsi_jawaban', 'id');
    }
}
