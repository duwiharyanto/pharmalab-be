<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyOptionAnswer extends Model
{
    protected $table = 'survey_opsi_jawaban';

    public function answer_range()
    {
        return $this->hasMany(SurveyRangeAnswer::class, 'id_survey_opsi_jawaban', 'id')->orderBy('no_urut', 'asc');
    }
}
