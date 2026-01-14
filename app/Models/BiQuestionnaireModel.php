<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BiQuestionnaireModel extends Model
{
    use HasFactory;

    //表名
    protected $table = 'bi_questionnaire';
    //放开白名单
    protected $guarded = [];

}
